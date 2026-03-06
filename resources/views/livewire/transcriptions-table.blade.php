<div>
    <div>
        <section class="mt-10">
            <div class="mx-auto max-w-screen-xl px-4 lg:px-12">
                <div class="bg-white dark:bg-gray-800 relative shadow-md sm:rounded-lg overflow-hidden">
                    <div class="flex items-center justify-between p-4">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 dark:text-white">Saved Transcriptions</h3>
                        </div>
                        <div class="flex space-x-3">
                            <div class="flex space-x-3 items-center">
                                <a href="{{ route('transcription') }}"
                                    class="btn-primary btn-sm ml-3">
                                    New Transcription
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    @if($transcriptions->isEmpty())
                        <div class="p-6 text-gray-500 dark:text-gray-400">No saved transcriptions.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                                <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                                    <tr>
                                        <th scope="col" class="px-4 py-3">#</th>
                                        <th scope="col" class="px-4 py-3">Transcription Topic</th>
                                        <th scope="col" class="px-4 py-3">Date</th>
                                        <th scope="col" class="px-4 py-3">Language</th>
                                        <th scope="col" class="px-4 py-3">Model</th>
                                        <th scope="col" class="px-4 py-3">Duration</th>
                                        <th scope="col" class="px-4 py-3">Cost</th>
                                        <th scope="col" class="px-4 py-3">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($transcriptions as $transcription)
                                        <tr class="border-b dark:border-gray-700 text-gray-900 dark:text-white">
                                            <th scope="row" class="px-4 py-3 font-medium whitespace-nowrap">
                                                {{ $loop->iteration }}</th>
                                            <td class="px-4 py-3 flex items-center">
                                                <a href="{{ route('transcription.show', $transcription->id) }}" class="w-full btn-secondary btn-sm justify-start text-left">
                                                    {{ $transcription->text ? Str::words($transcription->text, 5, '...') : 'No text' }}
                                                </a>
                                            </td>
                                            <td class="px-4 py-3">
                                                {{ $transcription->created_at->format('Y-m-d H:i') }}
                                            </td>
                                            <td class="px-4 py-3">
                                                {{ strtoupper($transcription->language) }}
                                            </td>
                                            <td class="px-4 py-3">
                                                {{ $transcription->model }}
                                            </td>
                                            <td class="px-4 py-3">
                                                {{ round($transcription->duration / 60, 1) }} min
                                            </td>
                                            <td class="px-4 py-3">
                                                ${{ number_format($transcription->cost, 4) }}
                                            </td>
                                            <td class="px-4 py-3 flex items-center justify-end">
                                                <form action="{{ route('transcription.destroy', $transcription->id) }}" method="POST" onsubmit="return confirmDelete();">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-danger btn-xs px-4 text-sm">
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
                            <div class="flex">
                                <div class="flex space-x-4 items-center mb-3">
                                    <label class="w-32 text-sm font-medium text-gray-900 dark:text-white">Per Page</label>
                                    <select wire:model.live='perPage'
                                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="20">20</option>
                                        <option value="50">50</option>
                                    </select>
                                </div>
                            </div>
                            {{ $transcriptions->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>
</div>
