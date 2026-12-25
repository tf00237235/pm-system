<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">專案清單</h2>
            @can('create', App\Models\Project::class)
                <a href="{{ route('projects.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 text-white rounded-md text-sm hover:bg-gray-700">
                    + 新增專案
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
                <form method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">關鍵字</label>
                        <input type="text" name="keyword" value="{{ $filters['keyword'] ?? '' }}" placeholder="專案名稱 / 代號"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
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
                        <label class="block text-sm font-medium text-gray-700">負責人</label>
                        <select name="owner_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="">全部</option>
                            @foreach ($owners as $owner)
                                <option value="{{ $owner->id }}" @selected((string) ($filters['owner_id'] ?? '') === (string) $owner->id)>{{ $owner->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm hover:bg-gray-700">篩選</button>
                        <a href="{{ route('projects.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-sm text-gray-600 hover:bg-gray-50">重置</a>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">代號</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">專案名稱</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">狀態</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">負責人</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">工單數</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">期間</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($projects as $project)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-500">{{ $project->code }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <a href="{{ route('projects.show', $project) }}" class="text-gray-900 font-medium hover:underline">{{ $project->name }}</a>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <x-status-badge :color="$project->status->badgeColor()" :label="$project->status->label()" />
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500">{{ $project->owner->name }}</td>
                                <td class="px-4 py-3 text-sm text-gray-500">{{ $project->tickets_count }}</td>
                                <td class="px-4 py-3 text-sm text-gray-500">
                                    {{ $project->start_date?->format('Y-m-d') }} ~ {{ $project->end_date?->format('Y-m-d') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-sm text-gray-400">沒有符合條件的專案</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $projects->links() }}
        </div>
    </div>
</x-app-layout>
