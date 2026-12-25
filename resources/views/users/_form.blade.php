@php $user = $user ?? null; @endphp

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
    <label class="block text-sm font-medium text-gray-700">姓名</label>
    <input type="text" name="name" value="{{ old('name', $user?->name) }}" required
           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
</div>

<div>
    <label class="block text-sm font-medium text-gray-700">Email</label>
    <input type="email" name="email" value="{{ old('email', $user?->email) }}" required
           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
</div>

<div>
    <label class="block text-sm font-medium text-gray-700">密碼{{ $user ? '（留空則不變更）' : '' }}</label>
    <input type="password" name="password" {{ $user ? '' : 'required' }}
           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
</div>

<div>
    <label class="block text-sm font-medium text-gray-700">角色</label>
    <select name="role" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
        @foreach ($roles as $role)
            <option value="{{ $role->name }}" @selected(old('role', $currentRole ?? null) === $role->name)>{{ $role->name }}</option>
        @endforeach
    </select>
</div>
