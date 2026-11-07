<?php

namespace App\Http\Middleware;

use App\Models\PmsCredential;
use App\Services\PmsSignature;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * A message from a PMS (docs/pms-contract.md, section 2). It names its credential (X-Key-Id); the hotel is the one of that credential, whatever
 * else the request says, and the message must be signed with its secret and be recent.
 */
class VerifyPmsSignature
{
    public function handle(Request $request, Closure $next)
    {
        $keyId = (string) $request->header('X-Key-Id');
        $credential = $keyId === '' ? null : PmsCredential::where('key_id', $keyId)->where('direction', 'in')->where('active', true)->first();
        $valid = $credential != null && PmsSignature::valid(
          (string) $credential->secret, (string) $request->header('X-Timestamp'), $request->getContent(), (string) $request->header('X-Signature')
        );
        if (!$valid) {
          // the same answer for a key that does not exist, a wrong signature and an old message
          Log::channel('token_audit')->warning('pms signature refused', ['key_id' => $keyId, 'ip' => $request->ip(), 'route' => $request->path()]);
          return response()->json(['status' => 'rejected', 'reason' => 'invalid_signature'], 401);
        }
        $hotel = $credential->hotel;
        if ($hotel == null || !$hotel->active) {
          return response()->json(['status' => 'rejected', 'reason' => 'hotel_not_active'], 403);
        }
        $credential->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('pms_credential', $credential);

        Tenant::set($hotel);
        try {
          return $next($request);
        } finally {
          Tenant::clear();
        }
    }
}
