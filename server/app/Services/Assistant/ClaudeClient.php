<?php

namespace App\Services\Assistant;

use Illuminate\Support\Facades\Http;

/** One call of the Messages API of Anthropic. The key never leaves the server. */
class ClaudeClient
{
    public function configured(): bool
    {
        return (string) config('assistant.key') !== '';
    }

    /** @return array|null the answer of the API, null when it could not be reached or refused */
    public function send(array $system, array $tools, array $messages): ?array
    {
        $response = Http::timeout((int) config('assistant.timeout'))
          ->withHeaders(['x-api-key' => config('assistant.key'), 'anthropic-version' => '2023-06-01'])
          ->acceptJson()
          ->post(rtrim(config('assistant.base_url'), '/').'/v1/messages', [
            'model' => config('assistant.model'),
            'max_tokens' => (int) config('assistant.max_tokens'),
            'system' => $system,
            'tools' => $tools,
            'messages' => $messages,
          ]);
        if (!$response->successful()) {
          \Log::warning('assistant: the model answered '.$response->status().' '.substr($response->body(), 0, 300));
          return null;
        }
        return $response->json();
    }
}
