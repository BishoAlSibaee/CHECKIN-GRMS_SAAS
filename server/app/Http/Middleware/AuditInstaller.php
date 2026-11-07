<?php

namespace App\Http\Middleware;

use App\Http\Controllers\InstallerAuditController;
use App\Models\InstallerAudit;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

/**
 * Writes down what a member of the department Installer changed through the server: every request that changes something and went well. The installer of the
 * platform and the employee of the hotel are both audited. What the app does without the server (the smart home SDK, the database) is told by the app itself
 * (InstallerAuditController).
 */
class AuditInstaller
{
    // the routes that only read (or only log in) are not changes
    private const READ_LIKE = '#(^|/)(get[A-Za-z]*|check[A-Za-z]*|login|logout|firebaseToken|modifyUserFirebaseToken|installerAudit|tuyaProxy)$#';

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        try {
          $this->record($request, $response);
        }
        catch (\Throwable $e) {
          // the audit never breaks the request
          report($e);
        }
        return $response;
    }

    private function record(Request $request, $response): void
    {
        $staff = $request->attributes->get('staff');
        if ($staff === null || $staff->department !== 'Installer' || !in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
          return;
        }
        $path = trim(preg_replace('#^api/#', '', $request->path()), '/');
        $action = 'api.'.$path;
        $detail = $request->except(['my_token', 'api_token']);
        if (substr($path, -9) === 'tuyaProxy') {
          // only what changes something in the cloud (a lock opened, a remote added)
          if (strtoupper((string) $request->input('method')) === 'GET') {
            return;
          }
          $action = 'tuya.'.strtolower((string) $request->input('method'));
          $detail = ['path' => $request->input('path')];
        }
        elseif (preg_match(self::READ_LIKE, $path)) {
          return;
        }
        if ($response->getStatusCode() >= 400) {
          return;
        }
        $body = json_decode((string) $response->getContent(), true);
        if (is_array($body) && ($body['result'] ?? 'success') === 'failed') {
          return;
        }
        InstallerAudit::record(InstallerAuditController::actor($staff) + [
          'hotel_id' => Tenant::id(), 'action' => substr($action, 0, 80), 'target' => null, 'detail' => $detail, 'source' => 'server', 'ip' => $request->ip(),
        ]);
    }
}
