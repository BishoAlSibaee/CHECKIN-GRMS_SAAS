<?php

namespace App\Http\Middleware;

use App\Models\PmsSetting;
use Closure;
use Illuminate\Http\Request;

/**
 * Who is in charge of the reservations of a hotel (docs/pms-contract.md, sections 1 and 9). Used as  pms:legacy  or  pms:owned.
 *
 *   pms:legacy  a route of the first link with the PMS (setReservationApi...): it answers only while the hotel is on the protocol "legacy";
 *               a hotel on "v1" talks to /api/pms/v1 and gets 409 other_protocol here, so a reservation never arrives twice.
 *   pms:owned   an action of the reception on what the PMS owns (a reservation, a stay, a room move): refused while the hotel is linked
 *               (protocol v1, reservations live) with 409 managed_by_pms; the reception of GRMS works as always for a hotel without a PMS.
 */
class PmsProtocol
{
    public function handle(Request $request, Closure $next, string $kind)
    {
        $setting = PmsSetting::current();
        if ($kind === 'legacy' && $setting->protocol === 'v1') {
          return response()->json(['result' => 'failed', 'status' => 'rejected', 'reason' => 'other_protocol', 'error' => 'this hotel uses the protocol v1 of the PMS link'], 409);
        }
        if ($kind === 'owned' && $setting->isLinked()) {
          return response()->json(['result' => 'failed', 'status' => 'rejected', 'reason' => 'managed_by_pms', 'error' => 'the reservations of this hotel are managed in the PMS'], 409);
        }
        return $next($request);
    }
}
