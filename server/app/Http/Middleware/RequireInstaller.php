<?php

namespace App\Http\Middleware;

use App\Services\InstallerAuth;
use Closure;
use Illuminate\Http\Request;

/**
 * A route of the installers of the platform: it needs the session of an installer (Authorization: Bearer). The token of a hotel does not open it.
 */
class RequireInstaller
{
    public function handle(Request $request, Closure $next)
    {
        $session = app(InstallerAuth::class)->session($request->bearerToken());
        if ($session === null) {
          return response()->json(['result' => 'failed', 'error' => 'a valid session is required'], 401);
        }
        $request->attributes->set('installer', $session->installer);
        $request->attributes->set('installer_session', $session);
        return $next($request);
    }
}
