<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Admin Settings') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 bg-green-100 border border-green-200 text-green-800 rounded-lg">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                    New User Registration
                </h3>

                <div class="mb-4">
                    <div class="flex items-center gap-2 flex-wrap">
                        <a
                            href="{{ route('admin.prompts.index') }}"
                            class="btn-secondary btn-sm"
                        >
                            Manage Prompts
                        </a>
                        <a
                            href="{{ route('admin.openai.diagnostics') }}"
                            class="btn-muted btn-sm"
                        >
                            OpenAI Diagnostics
                        </a>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <input type="hidden" name="registration_enabled" value="0">

                    <label class="inline-flex items-center gap-3">
                        <input
                            type="checkbox"
                            name="registration_enabled"
                            value="1"
                            {{ $registrationEnabled ? 'checked' : '' }}
                            class="rounded border-gray-300 text-gunmetal-500 shadow-sm focus:ring-gunmetal-500"
                        >
                        <span class="text-sm text-gray-800 dark:text-gray-200">
                            Enable account registration through the public form
                        </span>
                    </label>

                    <div>
                        <button type="submit" class="btn-primary btn-sm">{{ __('Save') }}</button>
                    </div>
                </form>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                    Pending Accounts for Approval
                </h3>

                @if ($pendingUsers->isEmpty())
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        No pending accounts.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm text-left">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300">
                                    <th class="py-2 pr-4">Name</th>
                                    <th class="py-2 pr-4">Email</th>
                                    <th class="py-2 pr-4">Created</th>
                                    <th class="py-2">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pendingUsers as $user)
                                    <tr class="border-b border-gray-100 dark:border-gray-700 text-gray-800 dark:text-gray-100">
                                        <td class="py-2 pr-4">{{ $user->name }}</td>
                                        <td class="py-2 pr-4">{{ $user->email }}</td>
                                        <td class="py-2 pr-4">{{ $user->created_at }}</td>
                                        <td class="py-2">
                                            <form method="POST" action="{{ route('admin.settings.users.approve', $user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-primary-button>
                                                    {{ __('Approve') }}
                                                </x-primary-button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $pendingUsers->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
