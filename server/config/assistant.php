<?php

// The assistant of the guest app. The key is one for the platform; the use of each hotel is counted in assistant_messages.
return [
    'key' => env('ANTHROPIC_API_KEY'),
    'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),
    'model' => env('ASSISTANT_MODEL', 'claude-haiku-5-5'),
    'max_tokens' => 600,
    'timeout' => 40,
    // the last messages of the conversation that are sent again with a new one
    'history' => 20,
    // a conversation that was not used for this long is closed: the next message opens a new one
    'idle_minutes' => 120,
    // the model asks for tools, we answer, it goes on: this many rounds at most
    'max_rounds' => 4,
    'max_message_length' => 500,
];
