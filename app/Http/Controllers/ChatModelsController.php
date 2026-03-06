<?php

namespace App\Http\Controllers;

use App\Services\openAIService;

class ChatModelsController extends Controller
{
    public function index(openAIService $service)
    {
        $models = $service->availableGPTModels();

        return view('chat-models', compact('models'));
    }
}
