<x-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <user-manager
            :initial-users='@json($users)'
            :current-user-id="{{ auth()->id() }}"
            csrf-token="{{ csrf_token() }}"
        ></user-manager>
    </div>
</x-layout>
