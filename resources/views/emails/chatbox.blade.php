@extends('layouts.mail')

@section('title', 'This is your Chatbox Conversation')

@section('content')
    <style>
        .markdown-content p {
            color: #ab0a0a;
            /* Example paragraph styling */
        }

        /* Add more styles for other elements */
    </style>
    <div class="">
        @foreach ($email['messages'] as $message)
            <div style="display: flex; padding: 1rem ;border-radius: 0.5rem; @if ($message['role'] === 'assistant') background-color: #bbf7d0; @else background-color: #bfcdfd; @endif margin-bottom: 1rem">
                <div style="font-size: 1rem; font-weight: 500; color: red; margin-right: 1rem;">
                    @if ($message['role'] === 'assistant')
                        Your Assistant
                    @else
                        You
                    @endif
                </div>
                <div style="font-size: 1rem; color: #4a5568;">
                    <p>
                        {!! \Illuminate\Support\Str::markdown((string) ($message['content'] ?? ''), [
                            'html_input' => 'strip',
                            'allow_unsafe_links' => false,
                        ]) !!}
                    </p>
                </div>
            </div>
        @endforeach
    </div>

@endsection

@section('footer')
    <p>Thanks,<br>
        {{ config('app.name') }}</p>
@endsection
