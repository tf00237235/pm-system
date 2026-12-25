<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">開單</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm rounded-lg p-6">
                <form method="GET" action="{{ route('tickets.create') }}">
                    <label class="block text-sm font-medium text-gray-700">1. 選擇專案</label>
                    <select name="project_id" onchange="this.form.submit()" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="">-- 請選擇專案 --</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" @selected($selectedProject?->id === $project->id)>{{ $project->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            @if ($selectedProject)
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <form method="POST" action="{{ route('tickets.store') }}" class="space-y-5" x-data="{ assignmentType: '{{ old('assignment_type', 'manual') }}' }">
                        @csrf
                        <input type="hidden" name="project_id" value="{{ $selectedProject->id }}">

                        <div>
                            <label class="block text-sm font-medium text-gray-700">標題</label>
                            <input type="text" name="title" value="{{ old('title') }}" required
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">問題描述</label>
                            <textarea name="description" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('description') }}</textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">優先度</label>
                                <select name="priority" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                    @foreach ($priorities as $priority)
                                        <option value="{{ $priority->value }}" @selected(old('priority', 'normal') === $priority->value)>{{ $priority->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">預計完成日</label>
                                <input type="date" name="due_date" value="{{ old('due_date') }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">維護人指派方式</label>
                            <div class="flex gap-6">
                                @foreach ($assignmentTypes as $type)
                                    <label class="flex items-center gap-2 text-sm text-gray-700">
                                        <input type="radio" name="assignment_type" value="{{ $type->value }}"
                                               x-model="assignmentType"
                                               @checked(old('assignment_type', 'manual') === $type->value)>
                                        {{ $type->label() }}
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div x-show="assignmentType === 'manual'">
                            <label class="block text-sm font-medium text-gray-700">指定維護人</label>
                            <select name="assigned_to" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option value="">-- 請選擇 --</option>
                                @foreach ($maintainers as $maintainer)
                                    <option value="{{ $maintainer->id }}" @selected((string) old('assigned_to') === (string) $maintainer->id)>{{ $maintainer->name }}</option>
                                @endforeach
                            </select>
                            @if ($maintainers->isEmpty())
                                <p class="mt-1 text-xs text-red-500">此專案尚未設定任何維護人，請先於專案頁面新增維護人成員。</p>
                            @endif
                        </div>

                        <div x-show="assignmentType === 'random'" class="text-sm text-gray-500">
                            系統將從此專案的 {{ $maintainers->count() }} 位維護人中隨機選擇一位分配。
                        </div>

                        <div class="flex justify-end gap-2">
                            <a href="{{ route('tickets.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-sm text-gray-600 hover:bg-gray-50">取消</a>
                            <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm hover:bg-gray-700">送出工單</button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
