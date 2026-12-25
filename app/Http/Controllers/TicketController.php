<?php

namespace App\Http\Controllers;

use App\Enums\AssignmentType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Ticket::class);

        $user = $request->user();

        $query = Ticket::query()->with(['project', 'creator', 'maintainer']);

        if (! $user->can('tickets.assign')) {
            $query->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhere('assigned_to', $user->id)
                    ->orWhereHas('project.members', fn ($m) => $m->where('users.id', $user->id));
            });
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->integer('project_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority'));
        }

        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->integer('assigned_to'));
        }

        if ($request->filled('created_by')) {
            $query->where('created_by', $request->integer('created_by'));
        }

        if ($request->filled('keyword')) {
            $keyword = $request->string('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('ticket_no', 'like', "%{$keyword}%");
            });
        }

        $tickets = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'projects' => Project::orderBy('name')->get(),
            'statuses' => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
            'users' => User::orderBy('name')->get(),
            'filters' => $request->only(['project_id', 'status', 'priority', 'assigned_to', 'created_by', 'keyword']),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Ticket::class);

        $user = $request->user();

        $projects = $user->can('tickets.assign')
            ? Project::orderBy('name')->get()
            : $user->projects()->orderBy('name')->get();

        $selectedProject = null;
        if ($request->filled('project_id')) {
            $selectedProject = $projects->firstWhere('id', $request->integer('project_id'));
        }

        return view('tickets.create', [
            'projects' => $projects,
            'selectedProject' => $selectedProject,
            'maintainers' => $selectedProject?->maintainers()->orderBy('name')->get() ?? collect(),
            'priorities' => TicketPriority::cases(),
            'assignmentTypes' => AssignmentType::cases(),
        ]);
    }

    public function store(Request $request, TicketAssignmentService $assignmentService): RedirectResponse
    {
        $this->authorize('create', Ticket::class);

        $data = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'assignment_type' => ['required', Rule::enum(AssignmentType::class)],
            'assigned_to' => ['required_if:assignment_type,manual', 'nullable', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
        ]);

        $project = Project::findOrFail($data['project_id']);
        $user = $request->user();

        if (! $user->can('tickets.assign') && ! $project->members()->where('users.id', $user->id)->exists()) {
            abort(403, '您不是此專案的成員，無法開單。');
        }

        $assignmentType = AssignmentType::from($data['assignment_type']);

        try {
            $maintainer = $assignmentService->resolve($project, $assignmentType, $data['assigned_to'] ?? null);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['assigned_to' => $e->getMessage()]);
        }

        $ticket = Ticket::create([
            'project_id' => $project->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'],
            'status' => TicketStatus::Open,
            'assignment_type' => $assignmentType,
            'created_by' => $user->id,
            'assigned_to' => $maintainer?->id,
            'due_date' => $data['due_date'] ?? null,
        ]);

        $ticket->statusLogs()->create([
            'from_status' => null,
            'to_status' => TicketStatus::Open->value,
            'comment' => $maintainer
                ? "工單已建立，{$assignmentType->label()}給維護人：{$maintainer->name}。"
                : '工單已建立，目前尚無可指派的維護人。',
            'created_by' => $user->id,
        ]);

        return redirect()->route('tickets.show', $ticket)->with('status', '工單已送出。');
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->load(['project', 'creator', 'maintainer', 'maintainerSignedBy', 'creatorSignedBy', 'statusLogs.creator']);

        $user = $request->user();

        return view('tickets.show', [
            'ticket' => $ticket,
            'canUpdateStatus' => $user->can('updateStatus', $ticket),
            'canSignAsMaintainer' => $user->can('signAsMaintainer', $ticket),
            'canSignAsCreator' => $user->can('signAsCreator', $ticket),
            'canAssign' => $user->can('assign', $ticket),
            'maintainers' => $ticket->project->maintainers()->orderBy('name')->get(),
        ]);
    }

    public function updateStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('updateStatus', $ticket);

        $data = $request->validate([
            'comment' => ['nullable', 'string'],
        ]);

        if (! in_array($ticket->status, [TicketStatus::Open, TicketStatus::Reopened], true)) {
            abort(422, '目前狀態無法開始處理。');
        }

        $from = $ticket->status;
        $ticket->update(['status' => TicketStatus::InProgress]);

        $ticket->statusLogs()->create([
            'from_status' => $from->value,
            'to_status' => TicketStatus::InProgress->value,
            'comment' => $data['comment'] ?? '維護人開始處理此工單。',
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', '已更新工單狀態。');
    }

    public function signAsMaintainer(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('signAsMaintainer', $ticket);

        $data = $request->validate([
            'comment' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $from = $ticket->status;

        $ticket->update([
            'status' => TicketStatus::PendingConfirmation,
            'maintainer_signed_at' => now(),
            'maintainer_signed_by' => $user->id,
        ]);

        $ticket->statusLogs()->create([
            'from_status' => $from->value,
            'to_status' => TicketStatus::PendingConfirmation->value,
            'comment' => $data['comment'] ?? '維護人已簽署完成，待開單人確認結案。',
            'created_by' => $user->id,
        ]);

        return back()->with('status', '已簽署，等待開單人確認結案。');
    }

    public function signAsCreator(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('signAsCreator', $ticket);

        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'comment' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $from = $ticket->status;

        if ($data['decision'] === 'approve') {
            $ticket->update([
                'status' => TicketStatus::Closed,
                'creator_signed_at' => now(),
                'creator_signed_by' => $user->id,
            ]);

            $ticket->statusLogs()->create([
                'from_status' => $from->value,
                'to_status' => TicketStatus::Closed->value,
                'comment' => $data['comment'] ?? '開單人已簽署確認，工單結案。',
                'created_by' => $user->id,
            ]);

            return back()->with('status', '工單已結案。');
        }

        $ticket->update([
            'status' => TicketStatus::Reopened,
            'maintainer_signed_at' => null,
            'maintainer_signed_by' => null,
        ]);

        $ticket->statusLogs()->create([
            'from_status' => $from->value,
            'to_status' => TicketStatus::Reopened->value,
            'comment' => $data['comment'] ?? '開單人退回，工單重新開啟。',
            'created_by' => $user->id,
        ]);

        return back()->with('status', '已退回工單，請維護人重新處理。');
    }

    public function reassign(Request $request, Ticket $ticket, TicketAssignmentService $assignmentService): RedirectResponse
    {
        $this->authorize('assign', $ticket);

        $data = $request->validate([
            'assignment_type' => ['required', Rule::enum(AssignmentType::class)],
            'assigned_to' => ['required_if:assignment_type,manual', 'nullable', 'exists:users,id'],
        ]);

        $assignmentType = AssignmentType::from($data['assignment_type']);

        try {
            $maintainer = $assignmentService->resolve($ticket->project, $assignmentType, $data['assigned_to'] ?? null);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['assigned_to' => $e->getMessage()]);
        }

        $previous = $ticket->maintainer;

        $ticket->update([
            'assignment_type' => $assignmentType,
            'assigned_to' => $maintainer?->id,
        ]);

        $ticket->statusLogs()->create([
            'from_status' => $ticket->status->value,
            'to_status' => $ticket->status->value,
            'comment' => sprintf(
                '維護人由「%s」改為「%s」（%s）。',
                $previous?->name ?? '未指派',
                $maintainer?->name ?? '未指派',
                $assignmentType->label()
            ),
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', '已重新指派維護人。');
    }
}
