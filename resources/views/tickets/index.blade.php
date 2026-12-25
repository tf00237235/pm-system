<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">工單列表</h2>
            @can('create', App\Models\Ticket::class)
                <a href="{{ route('tickets.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 text-white rounded-md text-sm hover:bg-gray-700">
                    + 開單
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-700">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm rounded-lg p-4">
                <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                    <div class="lg:col-span-2">
                        <label class="block text-sm font-medium text-gray-700">關鍵字</label>
                        <input type="text" name="keyword" value="{{ $filters['keyword'] ?? '' }}" placeholder="標題 / 單號"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">專案</label>
                        <select name="project_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="">全部</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected((string) ($filters['project_id'] ?? '') === (string) $project->id)>{{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">狀態</label>
                        <select name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="">全部</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">優先度</label>
                        <select name="priority" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="">全部</option>
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? null) === $priority->value)>{{ $priority->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">維護人</label>
                        <select name="assigned_to" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="">全部</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected((string) ($filters['assigned_to'] ?? '') === (string) $user->id)>{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">開單人</label>
                        <select name="created_by" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="">全部</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected((string) ($filters['created_by'] ?? '') === (string) $user->id)>{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm hover:bg-gray-700">篩選</button>
                        <a href="{{ route('tickets.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-sm text-gray-600 hover:bg-gray-50">重置</a>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">單號</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">專案</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">標題</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">優先度</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">狀態</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">開單人</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">維護人</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($tickets as $ticket)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-500">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="hover:underline">{{ $ticket->ticket_no }}</a>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500">{{ $ticket->project->name }}</td>
                                <td class="px-4 py-3 text-sm text-gray-900">{{ $ticket->title }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <x-status-badge :color="$ticket->priority->badgeColor()" :label="$ticket->priority->label()" />
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <x-status-badge :color="$ticket->status->badgeColor()" :label="$ticket->status->label()" />
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500">{{ $ticket->creator->name }}</td>
                                <td class="px-4 py-3 text-sm text-gray-500">{{ $ticket->maintainer?->name ?? '未指派' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-sm text-gray-400">沒有符合條件的工單</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $tickets->links() }}
        </div>
    </div>
</x-app-layout>
