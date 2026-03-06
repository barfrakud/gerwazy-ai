<?php

namespace App\Livewire;

use App\Models\ChatBox as ChatBoxModel;
use App\Services\openAIService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use OpenAI\Exceptions\ErrorException;

class ChatBox extends Component
{
    use LivewireAlert;

    public $chatbox;

    public $message;

    public $transactions = [];

    public $messages = [];

    public $chatBoxRole;

    public $chatBoxModel = '';

    public $totalTokens;

    public $showSystemInstruction = false;

    public $chatBoxSystemInstruction = 'You are a helpful assistant.';

    public $lastUsedModel;

    public $lastUsedTokens;

    protected $openAIService;

    public $editingLastPrompt = false;

    public $editedLastPrompt = '';

    public $promptSearch = '';

    public $availablePromptRoles = [];

    public $isPromptDropdownOpen = false;

    public function boot(openAIService $openAIService)
    {
        $this->openAIService = $openAIService;
    }

    public function mount(ChatBoxModel $chatbox)
    {
        $this->availablePromptRoles = $this->openAIService->availableGPTRoles();
        $availableModels = $this->openAIService->availableGPTModels();
        $this->chatBoxModel = array_key_first($availableModels) ?? '';

        if ($chatbox->exists) {
            $this->messages = json_decode($chatbox->messages, true);
            // Preparing saved messages to be loaded in transactions array
            $saved_messages = array_values(json_decode($chatbox->messages, true));
            foreach ($saved_messages as $saved_message) {
                $this->transactions[] = ['role' => $saved_message['role'], 'content' => $saved_message['content']];
            }
        }
    }

    public function ask()
    {
        if (empty($this->chatBoxModel)) {
            $this->alert('error', 'Please select a model before sending the chat.', [
                'position' => 'top-end',
                'timer' => 3000,
                'toast' => true,
            ]);

            return;
        }

        // If transactions array is empty, add a system role transaction
        if (empty($this->transactions)) {
            $this->transactions[] = ['role' => 'system', 'content' => $this->chatBoxSystemInstruction];
        }

        // If the user has typed something, then asking the ChatGPT API
        if (! empty($this->message)) {
            if (! $this->ensureRateLimit()) {
                return;
            }

            $this->transactions[] = ['role' => 'user', 'content' => $this->message];
            try {
                $response = $this->openAIService->ask(
                    $this->chatBoxModel,
                    null,
                    null,
                    $this->transactions
                );

                $this->editedLastPrompt = $this->message;

                $this->totalTokens = $response->usage->totalTokens;
                $this->transactions[] = ['role' => 'assistant', 'content' => $response->choices[0]->message->content];
                $this->messages = collect($this->transactions);
                $this->message = '';

                $this->lastUsedModel = $response->model;
                $this->lastUsedTokens = $response->usage->totalTokens;

                $this->saveChat();
            } catch (\InvalidArgumentException $e) {
                $this->alert('error', 'The selected model is unavailable. Please choose another model from the list.', [
                    'position' => 'top-end',
                    'timer' => 3000,
                    'toast' => true,
                ]);

                return;
            } catch (ErrorException $e) {
                Log::warning('OpenAI chat request failed', [
                    'status' => $e->getStatusCode(),
                    'type' => $e->getErrorType(),
                    'code' => $e->getErrorCode(),
                    'message' => $e->getErrorMessage(),
                    'model' => $this->chatBoxModel,
                ]);

                $this->alert('error', $this->resolveOpenAiErrorMessage($e), [
                    'position' => 'top-end',
                    'timer' => 3000,
                    'toast' => true,
                ]);

                return;
            }
        }
    }

    public function sendChatToEmail()
    {
        if ($this->messages === []) {
            $this->alert('error', 'You have not started a conversation yet!', [
                'position' => 'top-end',
                'timer' => 3000,
                'toast' => true,
            ]);
        } else {
            $details = [
                'email' => Auth::user()->email,
                'messages' => $this->messages,
            ];
            dispatch(new \App\Jobs\SendEmailJob($details));
            $this->alert('success', 'Your email was sent successfully!', [
                'position' => 'top-end',
                'timer' => 3000,
                'toast' => true,
            ]);
        }
    }

    public function updatedChatBoxRole($value)
    {
        if (empty($value)) {
            return;
        }

        $this->message = $this->availablePromptRoles[$value] ?? $this->message;
    }

    public function selectPromptRole(string $encodedRoleKey): void
    {
        $decodedRoleKey = base64_decode($encodedRoleKey, true);

        if ($decodedRoleKey === false || ! array_key_exists($decodedRoleKey, $this->availablePromptRoles)) {
            return;
        }

        $this->chatBoxRole = $decodedRoleKey;
        $this->promptSearch = $decodedRoleKey;
        $this->message = $this->availablePromptRoles[$decodedRoleKey];
        $this->isPromptDropdownOpen = false;
    }

    public function openPromptDropdown(): void
    {
        $this->isPromptDropdownOpen = true;
    }

    public function closePromptDropdown(): void
    {
        $this->isPromptDropdownOpen = false;
    }

    public function resetChatBox()
    {
        return redirect()->route('chatbox');
    }

    public function saveChat()
    {
        if ($this->messages === []) {
            $this->alert('error', 'You have not started a conversation yet!', [
                'position' => 'top-end',
                'timer' => 3000,
                'toast' => true,
            ]);
        } else {
            if ($this->chatbox->exists) {
                $this->chatbox->update([
                    'messages' => json_encode($this->messages),
                    'total_tokens' => $this->totalTokens ?? $this->chatbox->total_tokens,
                ]);
                $this->message = '';
                $this->alert('success', 'Your chat was updated successfully!', [
                    'position' => 'top-end',
                    'timer' => 3000,
                    'toast' => true,
                    'onShown' => 'setTimeout(function(){ window.location.href = "'.route('dashboard').'"; }, 3000)',
                ]);
                // return redirect()->route('dashboard');
            } else {
                $chatBox = new ChatBoxModel;
                $chatBox->user_id = Auth::user()->id;
                $chatBox->messages = json_encode($this->messages);
                $chatBox->total_tokens = $this->totalTokens;
                $chatBox->save();
                $this->chatbox = $chatBox;
                $this->message = '';
                $this->alert('success', 'Your chat was saved successfully!', [
                    'position' => 'top-end',
                    'timer' => 3000,
                    'toast' => true,
                ]);
                // return redirect()->route('dashboard');
            }
        }
    }

    public function backToDashboard()
    {
        return redirect()->route('dashboard');
    }

    public function regenerateAnswer()
    {
        // Remove the last two transactions (user's last prompt and AI's last response)
        array_pop($this->transactions);
        array_pop($this->transactions);

        // Set the message to the edited prompt
        $this->message = $this->editedLastPrompt;

        // Call the ask() method to get a new response
        $this->ask();

        // Reset editing state
        $this->editingLastPrompt = false;
    }

    public function render()
    {
        $availableModels = $this->openAIService->availableGPTModels();

        $filteredRoles = $this->filterPromptRoles();

        return view('livewire.chat-box.chat-box', [
            'availableGPTModels' => $availableModels,
            'filteredGPTRoles' => $filteredRoles,
            'promptsTotal' => count($this->availablePromptRoles),
        ]);
    }

    private function filterPromptRoles(): array
    {
        $search = trim((string) $this->promptSearch);
        $roles = $this->availablePromptRoles;

        if ($search !== '') {
            $roles = array_filter(
                $roles,
                static function (string $promptText, string $promptName) use ($search): bool {
                    return Str::contains($promptName, $search, true)
                        || Str::contains($promptText, $search, true);
                },
                ARRAY_FILTER_USE_BOTH
            );
        }

        return array_slice($roles, 0, 80, true);
    }

    private function ensureRateLimit(): bool
    {
        $identifier = Auth::id() ?: request()->ip();
        $minuteKey = "ai:chat:minute:{$identifier}";
        $dailyKey = "ai:chat:day:{$identifier}";

        if (RateLimiter::tooManyAttempts($minuteKey, 20)) {
            $seconds = RateLimiter::availableIn($minuteKey);
            $this->alert('error', "Minute request limit exceeded. Try again in {$seconds}s.", [
                'position' => 'top-end',
                'timer' => 4000,
                'toast' => true,
            ]);

            return false;
        }

        if (RateLimiter::tooManyAttempts($dailyKey, 200)) {
            $seconds = RateLimiter::availableIn($dailyKey);
            $minutes = max(1, (int) ceil($seconds / 60));
            $this->alert('error', "Daily AI request limit reached. Try again in about {$minutes} min.", [
                'position' => 'top-end',
                'timer' => 5000,
                'toast' => true,
            ]);

            return false;
        }

        RateLimiter::hit($minuteKey, 60);
        RateLimiter::hit($dailyKey, 86400);

        return true;
    }

    private function resolveOpenAiErrorMessage(ErrorException $exception): string
    {
        if ($this->isQuotaExceededError($exception)) {
            return 'You have exceeded your current quota. Please check your plan and billing details.';
        }

        $statusCode = $exception->getStatusCode();
        $errorCode = Str::lower((string) $exception->getErrorCode());

        if ($statusCode === 429) {
            return 'API request limit reached. Wait a moment and try again.';
        }

        if ($statusCode === 401) {
            return 'OpenAI API key is invalid or expired. Contact the administrator.';
        }

        if ($statusCode === 404 && str_contains($errorCode, 'model')) {
            return 'The selected model is not available in the API. Refresh the model list and try again.';
        }

        if ($statusCode === 400 && str_contains($errorCode, 'unsupported_value') && str_contains(Str::lower($exception->getErrorMessage()), 'temperature')) {
            return 'The selected model does not support this temperature value. Use default model settings.';
        }

        if ($statusCode === 400) {
            return 'OpenAI rejected the request. Check model settings or try again later.';
        }

        return 'An error occurred while communicating with the OpenAI API. Please try again later.';
    }

    private function isQuotaExceededError(ErrorException $exception): bool
    {
        $errorCode = Str::lower((string) $exception->getErrorCode());
        $errorType = Str::lower((string) $exception->getErrorType());
        $message = Str::lower($exception->getErrorMessage());

        if ($errorCode === 'insufficient_quota') {
            return true;
        }

        return $errorType === 'insufficient_quota'
            || str_contains($message, 'insufficient_quota')
            || str_contains($message, 'check your plan and billing details');
    }
}
