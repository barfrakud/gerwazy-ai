<div>
    <button wire:click="$toggle('showSystemInstruction')"
        class="btn-muted btn-sm mr-2 mb-3">
        Initial System Instruction
    </button>

    @if ($showSystemInstruction)
        <div class="mt-1">
            <textarea wire:model.blur="chatBoxSystemInstruction" rows="2"
                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500 mb-3"
                placeholder="Enter Initial System Instruction"></textarea>
        </div>
    @endif

    <div class="flex flex-col space-y-4">
        @foreach ($messages as $index => $message)
            <div class="flex rounded-lg p-3 {{ $message['role'] === 'assistant' ? 'bg-silver-700 flex-reverse' : 'bg-dun-800' }}">
                <div class="w-full">
                    <div class="flex justify-between items-start">
                        <a href="#" class="font-medium text-gray-900 text-lg">{{ $message['role'] === 'assistant' ? 'Gerwazy' : 'You' }}</a>
                        @if ($message['role'] === 'user' && $index === count($messages) - 2)
                            <button wire:click="$toggle('editingLastPrompt')" class="btn-primary btn-xs mr-2 mb-1">
                                Edit
                            </button>
                        @endif
                    </div>
                    <div class="mt-1 markdown-content">
                        {!! \Illuminate\Support\Str::markdown((string) ($message['content'] ?? ''), [
                            'html_input' => 'strip',
                            'allow_unsafe_links' => false,
                        ]) !!}
                    </div>
                    @if ($message['role'] === 'assistant' && $index === count($messages) - 1)
                        <div class="mt-1 text-xs text-gray-500">
                            Model: {{ $lastUsedModel }} | Tokens: {{ $lastUsedTokens }}
                        </div>
                    @endif
                    @if ($message['role'] === 'user' && $index === count($messages) - 2 && $editingLastPrompt)
                        <div class="mt-2">
                            <textarea wire:model="editedLastPrompt" rows="3" class="w-full p-2 border rounded">{{ $message['content'] }}</textarea>
                            <div class="mt-2 text-right">
                                <button wire:click="regenerateAnswer" class="btn-primary btn-xs mr-2 mb-1">
                                    Regenerate Answer
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>


    <div>
        <form wire:submit="ask">
            <label for="chat" class="sr-only">Your message</label>
            <div class="flex items-center mt-3 px-3 py-2 rounded-lg bg-dun-800 dark:bg-gray-700">
                <textarea wire:model="message" wire:keydown.enter="ask" wire:loading.attr="disabled" id="chat" rows="6"
                    class="block p-2.5 w-full text-sm text-gray-900 bg-white rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-800 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500"
                    placeholder="Ask Gerwazy"></textarea>

                <button type="submit" class="inline-flex justify-center p-2 text-gunmetal-500 rounded-full cursor-pointer hover:bg-outer-space-800 dark:text-gunmetal-300 dark:hover:bg-outer-space-600"
                    wire:loading.remove>
                    <svg aria-hidden="true" class="w-8 h-8 rotate-90" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                        <path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z">
                        </path>
                    </svg>
                    <span class="sr-only">Send message</span>
                </button>

                <div role="status" wire:loading wire:target="ask">
                    <svg aria-hidden="true" class="w-8 h-8 mr-2 text-gray-200 animate-spin dark:text-gray-600 fill-blue-600" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z"
                            fill="currentColor" />
                        <path
                            d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z"
                            fill="currentFill" />
                    </svg>
                    <span class="sr-only">Loading...</span>
                </div>

            </div>
        </form>
    </div>
    <div class="flex mt-2 space-x-4">
        <div>
            <label for="chatBoxModel" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                Model</label>
            <select wire:model="chatBoxModel"
                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
                <option value="">Choose an OpenAI Model</option>
                @foreach ($availableGPTModels as $chatBoxModelKey => $chatBoxModelValue)
                    <option {{ $chatBoxModelKey == $chatBoxModel ? 'selected' : '' }} value="{{ $chatBoxModelKey }}">
                        {{ $chatBoxModelValue }}</option>
                @endforeach
            </select>
            @if(empty($availableGPTModels))
                <p class="mt-1 text-xs text-red-600">No approved chat models available. Contact an administrator.</p>
            @endif
        </div>
        <div>
            <label for="promptList" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                Prompt List
            </label>
            <div x-data="{ open: $wire.entangle('isPromptDropdownOpen').live }" class="relative z-40">
                <input
                    id="promptList"
                    type="text"
                    wire:model.live.debounce.200ms="promptSearch"
                    wire:focus="openPromptDropdown"
                    @focus="open = true"
                    @click="open = true"
                    @keydown.escape.prevent.stop="open = false; $wire.closePromptDropdown()"
                    placeholder="Search prompt by role name..."
                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 pr-10 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500"
                >
                <button
                    type="button"
                    @click="open = !open"
                    class="absolute inset-y-0 right-0 px-3 text-gray-500"
                >
                    ▼
                </button>

                <div
                    x-show="open"
                    @click.outside="open = false; $wire.closePromptDropdown()"
                    class="absolute z-30 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-600 dark:bg-gray-800"
                >
                    <div class="max-h-72 overflow-y-auto py-1">
                        @forelse ($filteredGPTRoles as $availableRoleKey => $availableRoleValue)
                            <button
                                type="button"
                                wire:click="selectPromptRole('{{ base64_encode($availableRoleKey) }}')"
                                @click="open = false"
                                class="block w-full px-3 py-2 text-left hover:bg-gray-100 dark:hover:bg-gray-700"
                            >
                                <div class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                    Act as {{ $availableRoleKey }}
                                </div>
                                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ \Illuminate\Support\Str::limit($availableRoleValue, 140) }}
                                </div>
                            </button>
                        @empty
                            <div class="px-3 py-2 text-sm text-gray-500 dark:text-gray-400">
                                No prompts found.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Source: {{ config('gerwazy.prompts_library_url') }} (showing max 80 of {{ $promptsTotal }})
            </p>
        </div>

    </div>
    <div class="flex mt-6">

        <button wire:click="backToDashboard"
            class="btn-primary btn-sm mr-2 mb-1">
            Back to Dashboard
        </button>

        <button wire:click="resetChatBox"
            class="btn-danger btn-sm mr-2 mb-1">Reset
            Discussion

        </button>


    </div>
</div>
