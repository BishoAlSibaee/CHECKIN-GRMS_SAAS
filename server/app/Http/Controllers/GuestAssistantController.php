<?php

namespace App\Http\Controllers;

use App\Models\AssistantMessage;
use App\Models\Projectsvariable;
use App\Services\Assistant\GuestAssistant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * The assistant of the guest app (docs/guest-assistant.md): the chat of the guest, and the settings and the use of the hotel.
 */
class GuestAssistantController extends Controller
{
    // The guest writes to the assistant. The booking comes from his token, never from the request.
    public function chat(Request $request, GuestAssistant $assistant)
    {
        $validator = Validator::make($request->all(), [
          'message' => 'required|string|max:'.(int) config('assistant.max_message_length'),
          'devices' => 'sometimes|array|max:30',
          'new_conversation' => 'sometimes|boolean',
        ]);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $booking = $request->attributes->get('booking');
        if ($booking === null) {
          return response(['result' => 'failed', 'error' => 'a valid token is required'], 401);
        }
        if (!$assistant->enabled()) {
          return response(['result' => 'failed', 'code' => 'disabled', 'error' => 'the assistant is not active in this hotel'], 403);
        }
        if (!$assistant->configured()) {
          return response(['result' => 'failed', 'code' => 'unavailable', 'error' => 'the assistant is not set up on the server'], 503);
        }
        if ($assistant->remainingToday($booking) <= 0) {
          return response(['result' => 'failed', 'code' => 'limit', 'error' => 'the messages of today are used'], 429);
        }
        $answer = $assistant->chat($booking, trim((string) $request->input('message')), (array) $request->input('devices', []), $request->boolean('new_conversation'));
        return response($answer, $answer['result'] === 'success' ? 200 : 503);
    }

    // The settings, for the screen of the hotel.
    public function getSettings()
    {
        $variables = Projectsvariable::first();
        if ($variables === null) {
          return ['result' => 'failed', 'error' => 'your project variables not registered'];
        }
        return [
          'result' => 'success', 'active' => (int) $variables->AssistantActive, 'info' => (string) $variables->AssistantInfo,
          'daily_limit' => (int) $variables->AssistantDailyLimit, 'configured' => app(GuestAssistant::class)->configured(), 'error' => '',
        ];
    }

    public function setSettings(Request $request)
    {
        $validator = Validator::make($request->all(), [
          'active' => 'sometimes|boolean',
          'info' => 'sometimes|nullable|string|max:8000',
          'daily_limit' => 'sometimes|integer|min:1|max:500',
        ]);
        if ($validator->fails()) {
          return ['result' => 'failed', 'error' => $validator->errors()];
        }
        $variables = Projectsvariable::first();
        if ($variables === null) {
          return ['result' => 'failed', 'error' => 'your project variables not registered'];
        }
        if ($request->has('active')) {
          $variables->AssistantActive = $request->boolean('active');
        }
        if ($request->has('info')) {
          $variables->AssistantInfo = (string) $request->input('info');
        }
        if ($request->has('daily_limit')) {
          $variables->AssistantDailyLimit = (int) $request->input('daily_limit');
        }
        $variables->save();
        return $this->getSettings();
    }

    // What the hotel used: the messages and the tokens of the last days, so the cost can be followed.
    public function usage(Request $request)
    {
        $days = max(1, min(90, (int) $request->input('days', 30)));
        $rows = AssistantMessage::where('created_at', '>=', now()->subDays($days)->startOfDay())->get(['role', 'kind', 'input_tokens', 'output_tokens', 'cached_tokens', 'created_at']);
        $perDay = [];
        foreach ($rows as $row) {
          $day = $row->created_at->format('Y-m-d');
          $perDay[$day] = $perDay[$day] ?? ['date' => $day, 'messages' => 0, 'input_tokens' => 0, 'output_tokens' => 0, 'cached_tokens' => 0];
          $perDay[$day]['messages'] += ($row->role === 'user' && $row->kind === 'text') ? 1 : 0;
          $perDay[$day]['input_tokens'] += $row->input_tokens;
          $perDay[$day]['output_tokens'] += $row->output_tokens;
          $perDay[$day]['cached_tokens'] += $row->cached_tokens;
        }
        ksort($perDay);
        return ['result' => 'success', 'days' => array_values($perDay), 'error' => ''];
    }
}
