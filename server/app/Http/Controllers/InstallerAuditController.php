<?php

namespace App\Http\Controllers;

use App\Models\InstallerAudit;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** What the app of the installer says it did itself (the smart home SDK, the database of the rooms): the server only writes it down. */
class InstallerAuditController extends Controller
{
    public function report(Request $request)
    {
        $validator = Validator::make($request->all(), [
          'action' => ['required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*){1,3}$/'],
          'target' => 'nullable|string|max:160',
          'detail' => 'nullable|array',
        ]);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $staff = $request->attributes->get('staff');
        if ($staff === null) {
          return response(['result' => 'failed', 'error' => 'staff only'], 403);
        }
        // only the department Installer is audited (the route lets an Admin in so that he can test the app of the installer)
        if ($staff->department !== 'Installer') {
          return ['result' => 'success', 'recorded' => false, 'error' => ''];
        }
        InstallerAudit::record(self::actor($staff) + [
          'hotel_id' => Tenant::id(), 'action' => $request->action, 'target' => $request->target, 'detail' => $request->detail, 'source' => 'app', 'ip' => $request->ip(),
        ]);
        return ['result' => 'success', 'error' => ''];
    }

    // who is acting: an installer of the platform (the shadow employee) or an employee of the hotel
    public static function actor($staff): array
    {
        if ($staff->installer_id) {
          $installer = \App\Models\Installer::find($staff->installer_id);
          return ['actor_type' => 'installer', 'installer_id' => $staff->installer_id, 'employee_id' => $staff->id, 'actor_name' => $installer ? $installer->name : $staff->name];
        }
        return ['actor_type' => 'hotel_user', 'installer_id' => null, 'employee_id' => $staff->id, 'actor_name' => $staff->name];
    }
}
