<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">編輯專案：{{ $project->name }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm rounded-lg p-6">
                <form method="POST" action="{{ route('projects.update', $project) }}" class="space-y-5">
                    @csrf
                    @method('PUT')
                    @include('projects._form', ['statuses' => $statuses, 'users' => $users, 'project' => $project])

                    <div class="flex justify-end gap-2">
                        <a href="{{ route('projects.show', $project) }}" class="px-4 py-2 border border-gray-300 rounded-md text-sm text-gray-600 hover:bg-gray-50">取消</a>
                        <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm hover:bg-gray-700">儲存變更</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
