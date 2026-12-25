<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm text-gray-500">{{ $ticket->ticket_no }} · {{ $ticket->project->name }}</p>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $ticket->title }}</h2>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-700">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                        <div class="flex gap-2">
                            <x-status-badge :color="$ticket->status->badgeColor()" :label="$ticket->status->label()" />
                            <x-status-badge :color="$ticket->priority->badgeColor()" :label="'優先度：'.$ticket->priority->label()" />
                        </div>
                        <p class="text-sm text-gray-900 whitespace-pre-line">{{ $ticket->description ?: '（無描述）' }}</p>
                        <dl class="grid grid-cols-2 gap-4 text-sm pt-2 border-t border-gray-100">
                            <div>
                                <dt class="text-xs text-gray-500">開單人</dt>
                                <dd class="text-gray-900">{{ $ticket->creator->name }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">維護人</dt>
                                <dd class="text-gray-900">{{ $ticket->maintainer?->name ?? '未指派' }}（{{ $ticket->assignment_type->label() }}）</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">預計完成日</dt>
                                <dd class="text-gray-900">{{ $ticket->due_date?->format('Y-m-d') ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">建立時間</dt>
                                <dd class="text-gray-900">{{ $ticket->created_at->format('Y-m-d H:i') }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="bg-white shadow-sm rounded-lg p-6">
                        <h3 class="text-sm font-medium text-gray-700 mb-4">簽署紀錄</h3>
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                            <div>
                                <dt class="text-xs text-gray-500">維護人簽署</dt>
                                <dd class="text-gray-900">
                                    @if ($ticket->maintainer_signed_at)
                                        {{ $ticket->maintainerSignedBy->name }} · {{ $ticket->maintainer_signed_at->format('Y-m-d H:i') }}
                                    @else
                                        尚未簽署
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">開單人簽署</dt>
                                <dd class="text-gray-900">
                                    @if ($ticket->creator_signed_at)
                                        {{ $ticket->creatorSignedBy->name }} · {{ $ticket->creator_signed_at->format('Y-m-d H:i') }}
                                    @else
                                        尚未簽署
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="bg-white shadow-sm rounded-lg p-6">
                        <h3 class="text-sm font-medium text-gray-700 mb-4">狀態歷程 / 反饋紀錄</h3>
                        <ol class="space-y-4">
                            @forelse ($ticket->statusLogs as $log)
                                <li class="border-l-2 border-gray-200 pl-4">
                                    <p class="text-sm text-gray-900">
                                        <span class="font-medium">{{ $log->creator->name }}</span>
                                        @if ($log->from_status && $log->from_status !== $log->to_status)
                                            將狀態從「{{ \App\Enums\TicketStatus::from($log->from_status)->label() }}」改為「{{ \App\Enums\TicketStatus::from($log->to_status)->label() }}」
                                        @else
                                            更新了工單
                                        @endif
                                    </p>
                                    @if ($log->comment)
                                        <p class="text-sm text-gray-500 mt-1">{{ $log->comment }}</p>
                                    @endif
                                    <p class="text-xs text-gray-400 mt-1">{{ $log->created_at->format('Y-m-d H:i') }}</p>
                                </li>
                            @empty
                                <li class="text-sm text-gray-400">尚無紀錄</li>
                            @endforelse
                        </ol>
                    </div>
                </div>

                <div class="space-y-6">
                    @if ($canUpdateStatus && in_array($ticket->status->value, ['open', 'reopened']))
                        <div class="bg-white shadow-sm rounded-lg p-6">
                            <h3 class="text-sm font-medium text-gray-700 mb-3">開始處理</h3>
                            <form method="POST" action="{{ route('tickets.start', $ticket) }}" class="space-y-3">
                                @csrf
                                <textarea name="comment" rows="2" placeholder="處理備註（選填）" class="block w-full rounded-md border-gray-300 shadow-sm text-sm"></textarea>
                                <button type="submit" class="w-full px-3 py-2 bg-blue-600 text-white rounded-md text-sm hover:bg-blue-500">開始處理此工單</button>
                            </form>
                        </div>
                    @endif

                    @if ($canSignAsMaintainer)
                        <div class="bg-white shadow-sm rounded-lg p-6">
                            <h3 class="text-sm font-medium text-gray-700 mb-3">維護人簽署完成</h3>
                            <form method="POST" action="{{ route('tickets.sign-maintainer', $ticket) }}" class="space-y-3">
                                @csrf
                                <textarea name="comment" rows="2" placeholder="完成說明（選填）" class="block w-full rounded-md border-gray-300 shadow-sm text-sm"></textarea>
                                <button type="submit" class="w-full px-3 py-2 bg-green-600 text-white rounded-md text-sm hover:bg-green-500">簽署並送交確認</button>
                            </form>
                        </div>
                    @endif

                    @if ($canSignAsCreator)
                        <div class="bg-white shadow-sm rounded-lg p-6">
                            <h3 class="text-sm font-medium text-gray-700 mb-3">開單人確認結案</h3>
                            <form method="POST" action="{{ route('tickets.sign-creator', $ticket) }}" class="space-y-3" x-data="{ decision: 'approve' }">
                                @csrf
                                <div class="flex gap-4 text-sm">
                                    <label class="flex items-center gap-1"><input type="radio" name="decision" value="approve" x-model="decision" checked> 確認結案</label>
                                    <label class="flex items-center gap-1"><input type="radio" name="decision" value="reject" x-model="decision"> 退回重處理</label>
                                </div>
                                <textarea name="comment" rows="2" placeholder="簽署意見（選填）" class="block w-full rounded-md border-gray-300 shadow-sm text-sm"></textarea>
                                <button type="submit" class="w-full px-3 py-2 bg-gray-800 text-white rounded-md text-sm hover:bg-gray-700">送出簽署</button>
                            </form>
                        </div>
                    @endif

                    @if ($canAssign)
                        <div class="bg-white shadow-sm rounded-lg p-6">
                            <h3 class="text-sm font-medium text-gray-700 mb-3">重新指派維護人</h3>
                            <form method="POST" action="{{ route('tickets.reassign', $ticket) }}" class="space-y-3" x-data="{ assignmentType: '{{ $ticket->assignment_type->value }}' }">
                                @csrf
                                <div class="flex gap-4 text-sm">
                                    <label class="flex items-center gap-1"><input type="radio" name="assignment_type" value="manual" x-model="assignmentType"> 指定維護者</label>
                                    <label class="flex items-center gap-1"><input type="radio" name="assignment_type" value="random" x-model="assignmentType"> 隨機分配</label>
                                </div>
                                <div x-show="assignmentType === 'manual'">
                                    <select name="assigned_to" class="block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                        <option value="">-- 請選擇 --</option>
                                        @foreach ($maintainers as $maintainer)
                                            <option value="{{ $maintainer->id }}" @selected($ticket->assigned_to === $maintainer->id)>{{ $maintainer->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm text-gray-700 hover:bg-gray-50">送出指派</button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
