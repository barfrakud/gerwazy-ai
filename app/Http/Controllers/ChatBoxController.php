<?php

namespace App\Http\Controllers;

use App\Models\ChatBox;

class ChatBoxController extends Controller
{
    public function index(?ChatBox $chatbox = null)
    {
        $chatbox ??= new ChatBox;

        if ($chatbox->exists) {
            $this->authorize('view', $chatbox);
        }

        return view('chatbox.index', [
            'chatbox' => $chatbox,
        ]);
    }

    public function destroy(ChatBox $chatbox)
    {
        $this->authorize('delete', $chatbox);

        $chatbox->delete();

        return redirect()->route('dashboard');
    }
}
