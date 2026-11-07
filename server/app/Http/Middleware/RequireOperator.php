<?php

namespace App\Http\Middleware;

use App\Services\OperatorAuth;
use Closure;
use Illuminate\Http\Request;

/**
 * A route of the administration dashboard: it needs the session of an operator (Authorization: Bearer). The token of a hotel does not open it.
 */
class RequireOperator
{
    public function handle(Request $request, Closure $next)
    {
        $session = app(OperatorAuth::class)->session($request->bearerToken());
        if ($session === null) {
          return response()->json(['result' => 'failed', 'error' => 'a valid session is required'], 401);
        }
        $request->attributes->set('operator', $session->operator);
        $request->attributes->set('operator_session', $session);
        return $next($request);
    }
}
