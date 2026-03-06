<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-2">
        {{-- Saved chat list --}}
        <livewire:chats-table />
    </div>
    
    <div class="py-2">
        {{-- Saved transcriptions list --}}
        <livewire:transcriptions-table />
    </div>

    <div class="py-2 px-4 fixed bottom-0 left-0 w-full">
        {{-- Component version --}}
        <x-version />
    </div>
    @push('scripts')
        <script>
            function confirmDelete() {
                const deleteType = event.target.closest('form').action.includes('transcription') ? 'transcription' : 'chat';
                return confirm(`Are you sure you want to delete this ${deleteType}?`);
            }
        </script>
    @endpush
</x-app-layout>
