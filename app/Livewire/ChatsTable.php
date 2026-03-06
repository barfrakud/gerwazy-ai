<?php

namespace App\Livewire;

use App\Models\ChatBox;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Class ChatsTable
 * This class represents a Livewire component for rendering the chats table.
 */
class ChatsTable extends Component
{
    use WithPagination;

    public $perPage = 5;

    public $search = '';

    public $sortBy = 'created_at';

    public $sortDir = 'DESC';

    public function setSortBy($sortByField)
    {
        if ($this->sortBy === $sortByField) {
            $this->sortDir = ($this->sortDir === 'ASC') ? 'DESC' : 'ASC';

            return;
        }
        $this->sortBy = $sortByField;
        $this->sortDir = 'DESC';
    }

    /**
     * Render the component.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function render()
    {
        $user = Auth::user();

        $chats = ChatBox::where('user_id', $user->id)
            ->search($this->search)
            ->select(['id', 'total_tokens', 'created_at', 'updated_at', 'messages'])
            ->orderBy($this->sortBy, $this->sortDir)
            ->paginate($this->perPage);

        // Use a defensive fallback for malformed or minimal message payloads.
        $topics = $chats->map(function ($chat) {
            $messages = json_decode($chat->messages, true);

            if (! is_array($messages)) {
                return 'Untitled chat';
            }

            foreach ($messages as $message) {
                if (($message['role'] ?? null) === 'user' && ! empty($message['content'])) {
                    return Str::limit((string) $message['content'], 40, '...');
                }
            }

            foreach ($messages as $message) {
                if (! empty($message['content'])) {
                    return Str::limit((string) $message['content'], 40, '...');
                }
            }

            return 'Untitled chat';
        });

        return view('livewire.chats-table', [
            'chats' => $chats,
            'topics' => $topics,
        ]);
    }
}
