<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">{{ $project->code }}</p>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $project->name }}</h2>
            </div>
            <div class="flex gap-2">
                @can('update', $project)
                    <a href="{{ route('projects.edit', $project) }}" class="px-4 py-2 border border-gray-300 rounded-md text-sm text-gray-600 hover:bg-gray-50">編輯專案</a>
                @endcan
                <a href="{{ route('tickets.create', ['project_id' => $project->id]) }}" class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm hover:bg-gray-700">+ 開單</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-700">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm rounded-lg p-6 grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <p class="text-xs text-gray-500">狀態</p>
                    <x-status-badge :color="$project->status->badgeColor()" :label="$project->status->label()" class="mt-1" />
                </div>
                <div>
                    <p class="text-xs text-gray-500">負責人</p>
                    <p class="text-sm text-gray-900">{{ $project->owner->name }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">建立者</p>
                    <p class="text-sm text-gray-900">{{ $project->creator->name }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">期間</p>
                    <p class="text-sm text-gray-900">{{ $project->start_date?->format('Y-m-d') }} ~ {{ $project->end_date?->format('Y-m-d') }}</p>
                </div>
                @if ($project->description)
                    <div class="sm:col-span-4">
                        <p class="text-xs text-gray-500">描述</p>
                        <p class="text-sm text-gray-900 whitespace-pre-line">{{ $project->description }}</p>
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white shadow-sm rounded-lg overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 font-medium text-sm text-gray-700">工單列表</div>
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">單號</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">標題</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">狀態</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">維護人</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($tickets as $ticket)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-2 text-sm text-gray-500">
                                        <a href="{{ route('tickets.show', $ticket) }}" class="hover:underline">{{ $ticket->ticket_no }}</a>
                                    </td>
                                    <td class="px-4 py-2 text-sm text-gray-900">{{ $ticket->title }}</td>
                                    <td class="px-4 py-2 text-sm">
                                        <x-status-badge :color="$ticket->status->badgeColor()" :label="$ticket->status->label()" />
                                    </td>
                                    <td class="px-4 py-2 text-sm text-gray-500">{{ $ticket->maintainer?->name ?? '未指派' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-sm text-gray-400">尚無工單</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="px-4 py-3">{{ $tickets->links() }}</div>
                </div>

                <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 font-medium text-sm text-gray-700">專案成員</div>
                    <ul class="divide-y divide-gray-100">
                        @foreach ($project->members as $member)
                            <li class="px-4 py-3 flex items-center justify-between text-sm">
                                <div>
                                    <p class="text-gray-900">{{ $member->name }}</p>
                                    @if ($member->pivot->is_maintainer)
                                        <x-status-badge color="blue" label="維護人" class="mt-1" />
                                    @endif
                                </div>
                                @if ($canManageMembers)
                                    <form method="POST" action="{{ route('projects.members.remove', [$project, $member]) }}" onsubmit="return confirm('確定要移除此成員？')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-red-500 hover:underline">移除</button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @if ($canManageMembers)
                        <form method="POST" action="{{ route('projects.members.update', $project) }}" class="p-4 border-t border-gray-100 space-y-3">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="block text-xs font-medium text-gray-700">新增成員</label>
                                <select name="user_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                    @foreach ($availableUsers as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <label class="flex items-center gap-2 text-xs text-gray-700">
                                <input type="checkbox" name="is_maintainer" value="1" class="rounded border-gray-300">
                                設為維護人（可被指派或隨機分配工單）
                            </label>
                            <button type="submit" class="w-full px-3 py-2 bg-gray-800 text-white rounded-md text-sm hover:bg-gray-700">加入成員</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
