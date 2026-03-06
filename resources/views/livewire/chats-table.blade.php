<div>
    <div>
        <section class="mt-10">
            <div class="mx-auto max-w-screen-xl px-4 lg:px-12">
                <!-- Start coding here -->
                <div class="bg-white dark:bg-gray-800 relative shadow-md sm:rounded-lg overflow-hidden">
                    <div class="flex items-center justify-between p-4">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 dark:text-white">Saved Chats</h3>
                        </div>
                        <div class="flex space-x-4 items-center">
                            <div class="relative w-64">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                    <svg aria-hidden="true" class="w-5 h-5 text-gray-500 dark:text-gray-400" fill="currentColor" viewbox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                                        <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z"
                                            clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <input wire:model.live.debounce.300ms="search" type="text"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-primary-500 focus:border-primary-500 block w-full pl-10 py-1 px-2"
                                    placeholder="Search" required="">
                            </div>
                            {{-- button with a link to the chatbox --}}
                            <a href="{{ route('chatbox') }}"
                                class="btn-primary btn-sm">
                                New Chat
                            </a>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-4 py-3">#</th>
                                    <th scope="col" class="px-4 py-3">Chat Topic</th>
                                    <th scope="col" class="px-4 py-3" wire:click="setSortBy('total_tokens')">Total Tokens</th>
                                    <th scope="col" class="px-4 py-3" wire:click="setSortBy('created_at')">Created</th>
                                    <th scope="col" class="px-4 py-3" wire:click="setSortBy('updated_at')">Updated</th>
                                    <th scope="col" class="px-4 py-3">Delete</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($chats as $chat)
                                    <tr class="border-b dark:border-gray-700 text-gray-900 ">
                                        <th scope="row" class="px-4 py-3 font-medium whitespace-nowrap dark:text-white">
                                            {{ $loop->iteration }}</th>
                                        <td class="felx items-center px-4 py-3">
                                            <a href="{{ route('chatbox', $chat->id) }}"
                                                class="w-full btn-secondary btn-sm justify-start text-left">
                                                {{ $topics[$loop->index] }}
                                            </a>
                                        </td>
                                        <td class="px-4 py-3">{{ $chat->total_tokens }}</td>
                                        <td class="px-4 py-3">{{ $chat->created_at }}</td>
                                        <td class="px-4 py-3">{{ $chat->updated_at }}</td>
                                        <td class="px-4 py-3 flex items-center justify-end">
                                            <form action="{{ route('chatbox.destroy', $chat->id) }}" method="POST" onsubmit="return confirmDelete();">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="btn-danger btn-xs px-4 text-sm">
                                                    Delete
                                                </button>
                                            </form>
                                        </td>



                                    </tr>
                                @endforeach

                            </tbody>
                        </table>
                    </div>

                    <div class="py-4 px-3">
                        <div class="flex ">
                            <div class="flex space-x-4 items-center mb-3">
                                <label class="w-32 text-sm font-medium text-gray-900">Per Page</label>
                                <select wire:model.live='perPage'
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 ">
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="20">20</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                            </div>
                        </div>
                        {{ $chats->links() }}
                    </div>
                </div>
            </div>
        </section>

    </div>
    {{-- 8 divs with different colors  --}}
    {{-- <div class="bg-slate-gray h-10">slate-gray</div> --}}
    {{-- <div class="bg-outer-space h-10">outer-space</div> --}}
    {{-- <div class="bg-rich-black h-10">rich-black</div> --}}
    {{-- <div class="bg-reseda-green h-10">reseda-green</div> --}}
    {{-- <div class="bg-dun h-10">dun</div> --}}
    {{-- <div class="bg-slatish-gray h-10">slatish-gray</div> --}}
    {{-- <div class="bg-gunmetal h-10">gunmetaly</div> --}}
    {{-- <div class="bg-silver h-10">silver</div> --}}
</div>
