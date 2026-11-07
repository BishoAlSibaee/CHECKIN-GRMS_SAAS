<?php

namespace App\Http\Controllers;

use App\Models\PmsSetting;
use App\Services\Pms\PmsInbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * POST /api/pms/v1/events: the events a PMS sends (docs/pms-contract.md, sections 4 and 5).
 */
class PmsEvents extends Controller
{
    public function receive(Request $request, PmsInbox $inbox)
    {
        $setting = PmsSetting::current();
        // only one protocol is active for a hotel: the first link keeps its own routes
        if ($setting->protocol !== 'v1') {
          return response()->json(['status' => 'rejected', 'reason' => 'other_protocol'], 409);
        }

        $validator = Validator::make($request->json()->all(), [
          'events' => 'required|array|min:1|max:'.config('pms.max_events'),
        ]);
        if ($validator->fails()) {
          return response()->json(['status' => 'rejected', 'reason' => 'invalid_value', 'errors' => $validator->errors()], 422);
        }

        // an exception here is a failure of the server (5xx): the PMS sends the request again, the events that were applied are repeats
        $results = $inbox->receive($request->json()->all()['events'], $setting);
        return response()->json(['results' => $results], 202);
    }
}
