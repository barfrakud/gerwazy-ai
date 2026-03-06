<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('About') }}
        </h2>
    </x-slot>
    <div class="py-12 px-4">
        <div class="max-w-7xl mx-auto sm:px-8 lg:px-8 text-sm lg:text-base space-y-8">
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Gerwazy</h3>
                <div class="mt-1">
                    <x-version />
                </div>
                <p class="mt-4 text-gray-700 dark:text-gray-300">
                    Gerwazy is a production-focused AI workspace for anyone who needs reliable chat and transcription workflows with strong administrative control.
                </p>
                <p class="mt-3 text-gray-700 dark:text-gray-300">
                    The platform is designed to be practical: approved-model access only, persistent conversation history, transcription archiving, and clear operational visibility for administrators.
                </p>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h4 class="text-base font-semibold text-gray-900 dark:text-gray-100">Private Chat</h4>
                <ul class="mt-4 list-disc list-inside space-y-2 text-gray-700 dark:text-gray-300">
                    <li>Chat Arena with approved OpenAI chat models only (model allowlisting).</li>
                    <li>Adjustable initial system instruction to control assistant behavior.</li>
                    <li>Edit latest user message and regenerate assistant response.</li>
                    <li>Persistent conversation history per user.</li>
                    <li>Saved chats table with search, sorting, pagination, and deletion.</li>
                    <li>Per-user access control so users can only access their own chats.</li>
                    <li>Built-in rate limiting and compatibility retries for stable chat execution.</li>
                </ul>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h4 class="text-base font-semibold text-gray-900 dark:text-gray-100">Audio Transcription</h4>
                <ul class="mt-4 list-disc list-inside space-y-2 text-gray-700 dark:text-gray-300">
                    <li>Transcribe supported audio/video uploads up to 25 MB.</li>
                    <li>Choose language and approved transcription model.</li>
                    <li>Automatic fallback normalization for problematic audio formats when needed.</li>
                    <li>Stored transcription metadata: duration, words, characters, model, and cost.</li>
                    <li>Detailed transcript view with audio playback and file download.</li>
                    <li>Saved transcriptions table with quick access and deletion.</li>
                    <li>Per-user access control for transcription records.</li>
                </ul>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h4 class="text-base font-semibold text-gray-900 dark:text-gray-100">Prompt Library (prompts.chat)</h4>
                <ul class="mt-4 list-disc list-inside space-y-2 text-gray-700 dark:text-gray-300">
                    <li>Prompt templates are imported from the popular `f/prompts.chat` repository on GitHub.</li>
                    <li>Default source: `https://raw.githubusercontent.com/f/prompts.chat/main/prompts.csv`.</li>
                    <li>If the remote source is unavailable, the app uses a local fallback prompt library.</li>
                    <li>Chat UI includes prompt search/autocomplete and applies enabled templates directly.</li>
                </ul>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h4 class="text-base font-semibold text-gray-900 dark:text-gray-100">Admin Management</h4>
                <ul class="mt-4 list-disc list-inside space-y-2 text-gray-700 dark:text-gray-300">
                    <li>Enable/disable public registration and approve pending user accounts.</li>
                    <li>Manage OpenAI model catalog: sync, create, edit, enable/disable, delete.</li>
                    <li>Enforce explicit model approval before user access.</li>
                    <li>Track model API availability and auto-disable models removed from API.</li>
                    <li>Manage prompt templates: import, search/filter, edit, enable/disable.</li>
                    <li>OpenAI diagnostics dashboard (costs/usage for 1, 7, 30 days).</li>
                    <li>Application log viewer with filtering by level and search query.</li>
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
