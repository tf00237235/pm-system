<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Project::class);

        $user = $request->user();

        $query = Project::query()->with(['owner', 'creator'])->withCount('tickets');

        if (! $user->can('projects.manage')) {
            $query->where(function ($q) use ($user) {
                $q->where('owner_id', $user->id)
                    ->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('owner_id')) {
            $query->where('owner_id', $request->integer('owner_id'));
        }

        if ($request->filled('keyword')) {
            $keyword = $request->string('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('code', 'like', "%{$keyword}%");
            });
        }

        $projects = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('projects.index', [
            'projects' => $projects,
            'statuses' => ProjectStatus::cases(),
            'owners' => User::orderBy('name')->get(),
            'filters' => $request->only(['status', 'owner_id', 'keyword']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Project::class);

        return view('projects.create', [
            'statuses' => ProjectStatus::cases(),
            'users' => User::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Project::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'owner_id' => ['required', 'exists:users,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $project = Project::create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);

        $project->members()->syncWithoutDetaching([$data['owner_id'] => ['is_maintainer' => false]]);

        return redirect()->route('projects.show', $project)->with('status', '專案已建立。');
    }

    public function show(Request $request, Project $project): View
    {
        $this->authorize('view', $project);

        $project->load(['owner', 'creator', 'members']);

        $tickets = $project->tickets()
            ->with(['creator', 'maintainer'])
            ->orderByDesc('created_at')
            ->paginate(10, ['*'], 'tickets_page');

        return view('projects.show', [
            'project' => $project,
            'tickets' => $tickets,
            'canManageMembers' => $request->user()->can('manageMembers', $project),
            'availableUsers' => User::orderBy('name')->get(),
        ]);
    }

    public function edit(Project $project): View
    {
        $this->authorize('update', $project);

        return view('projects.edit', [
            'project' => $project,
            'statuses' => ProjectStatus::cases(),
            'users' => User::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'owner_id' => ['required', 'exists:users,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $project->update($data);

        return redirect()->route('projects.show', $project)->with('status', '專案已更新。');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);

        $project->delete();

        return redirect()->route('projects.index')->with('status', '專案已刪除。');
    }

    public function updateMembers(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('manageMembers', $project);

        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'is_maintainer' => ['boolean'],
        ]);

        $project->members()->syncWithoutDetaching([
            $data['user_id'] => ['is_maintainer' => $request->boolean('is_maintainer')],
        ]);

        return back()->with('status', '成員設定已更新。');
    }

    public function removeMember(Project $project, User $user): RedirectResponse
    {
        $this->authorize('manageMembers', $project);

        $project->members()->detach($user->id);

        return back()->with('status', '已移除成員。');
    }
}
