<?php

namespace App\Http\Controllers;

use App\Facades\Firebase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * The door cards. The program that encodes the cards ("cards assistant") runs on a PC at the reception and watches the node
 * <hotel>/CardIssuers/<number> in Firebase: the server writes the action it should do in card/action (issue, read, cancel),
 * the program does it, sets card/action back to "none" and writes action_result (true / false) and action_error.
 */
class Cards extends Controller
{
    private const ASSISTANT_MISSING = 'please run cards assistant application on your machin';

    // the cards assistants of the hotel: [number => data]
    function getCardIssuer() {
        $response = Firebase::get($this->issuerPath());
        return array_filter($response->json() ?? []);
    }

    function issueCard(Request $request) {
        $validator = Validator::make($request->all(), [
            'number' => ['required', 'regex:/^[A-Za-z0-9_-]+$/'],
            'room_number' => 'required',
            'checkin_time' => 'required',
            'checkout_time' => 'required',
        ]);
        if ($validator->fails()) {
            return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $card = ['room_number' => $request->room_number, 'checkin_time' => $request->checkin_time, 'checkout_time' => $request->checkout_time];
        return $this->run($request->number, 'issue', $card, function ($node) {
            return response(['result' => 'card issued'], 200);
        });
    }

    function readCard(Request $request) {
        $validator = Validator::make($request->all(), ['number' => ['required', 'regex:/^[A-Za-z0-9_-]+$/']]);
        if ($validator->fails()) {
            return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        return $this->run($request->number, 'read', [], function ($node) {
            return response(['result' => 'success', 'card' => $node['card']], 200);
        });
    }

    function cancelCard(Request $request) {
        $validator = Validator::make($request->all(), ['number' => ['required', 'regex:/^[A-Za-z0-9_-]+$/']]);
        if ($validator->fails()) {
            return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        return $this->run($request->number, 'cancel', [], function ($node) {
            return response(['result' => 'card cancelled'], 200);
        });
    }

    private function issuerPath(string $number = null): string
    {
        return $this->firebaseUrl.'/'.$this->projectName.'/CardIssuers'.($number === null ? '' : '/'.$number).'.json';
    }

    /**
     * Gives the assistant the action, waits (up to about 4 seconds) until it says it is done and answers with what it did.
     * $done builds the answer when the action worked.
     */
    private function run(string $number, string $action, array $card, callable $done)
    {
        $path = $this->firebaseUrl.'/'.$this->projectName.'/CardIssuers/'.$number.'/card.json';
        if ($card !== [] && !Firebase::patch($path, $card)->successful()) {
            return response(['result' => 'failed', 'error' => 'the card could not be sent to the cards assistant'], 502);
        }
        if (!Firebase::patch($path, ['action' => $action])->successful()) {
            return response(['result' => 'failed', 'error' => 'the card could not be sent to the cards assistant'], 502);
        }

        $node = null;
        for ($i = 0; $i < 8; $i++) {
            usleep($i === 0 ? 400000 : 500000);
            $node = Firebase::get($this->issuerPath($number))->json();
            if (is_array($node) && isset($node['card']['action']) && $node['card']['action'] !== $action) {
                break;
            }
        }

        // the assistant did not answer: nothing is running, or the number is wrong
        if (!is_array($node) || !isset($node['card']['action']) || $node['card']['action'] === $action) {
            return response(['result' => 'failed', 'error' => self::ASSISTANT_MISSING], 400);
        }
        if (!empty($node['action_result'])) {
            return $done($node);
        }
        return response(['result' => 'failed', 'error' => $node['action_error'] ?? 'the cards assistant could not do it'], 400);
    }
}
