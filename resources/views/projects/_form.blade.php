@php $project = $project ?? null; @endphp

@if ($errors->any())
    <div class="rounded-md bg-red-50 p-4 text-sm text-red-700">
        <ul class="list-disc list-inside">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div>
    <label class="block text-sm font-medium text-gray-700">專案名稱</label>
    <input type="text" name="name" value="{{ old('name', $project?->name) }}" required
           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
</div>

<div>
    <label class="block text-sm font-medium text-gray-700">描述</label>
    <textarea name="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('description', $project?->description) }}</textarea>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium text-gray-700">狀態</label>
        <select name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status', $project?->status?->value) === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700">負責人</label>
        <select name="owner_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected((string) old('owner_id', $project?->owner_id) === (string) $user->id)>{{ $user->name }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium text-gray-700">開始日期</label>
        <input type="date" name="start_date" value="{{ old('start_date', $project?->start_date?->format('Y-m-d')) }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700">結束日期</label>
        <input type="date" name="end_date" value="{{ old('end_date', $project?->end_date?->format('Y-m-d')) }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
    </div>
</div>
