<?php

namespace App\Policies;

use App\Models\ChatBox;
use App\Models\User;

class ChatBoxPolicy
{
    public function view(User $user, ChatBox $chatBox): bool
    {
        return (int) $chatBox->user_id === (int) $user->id;
    }

    public function delete(User $user, ChatBox $chatBox): bool
    {
        return (int) $chatBox->user_id === (int) $user->id;
    }
}
