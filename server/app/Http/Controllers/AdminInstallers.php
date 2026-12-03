<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\Installer;
use App\Models\InstallerAudit;
use App\Services\InstallerAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * The installers of the platform, managed by the operators: who they are, which hotels each may enter, and what they did (the audit).
 */
class AdminInstallers extends Controller
{
    public function index()
    {
        $hotels = Hotel::pluck('name', 'id');
        $list = Installer::orderBy('name')->get()->map(function (Installer $i) use ($hotels) {
          return $this->row($i, $hotels);
        });
        return ['result' => 'success', 'installers' => $list, 'error' => ''];
    }

    // the password is generated here and shown once: the installer changes it
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), ['name' => 'required|string|max:100', 'username' => 'required|string|max:120|alpha_dash|unique:installers,username', 'password' => 'nullable|string|min:12|max:200']);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        // typed by the operator (12 characters at least) or made here and shown once
        $typed = (string) $request->input('password', '');
        $password = $typed !== '' ? $typed : Str::random(14);
        $installer = Installer::create([
          'name' => $request->name, 'username' => strtolower($request->username), 'password' => Hash::make($password), 'active' => true,
          'created_by' => $request->attributes->get('operator')->id,
        ]);
        return ['result' => 'success', 'installer' => $this->row($installer, Hotel::pluck('name', 'id')), 'password' => $typed !== '' ? null : $password, 'error' => ''];
    }

    public function update(Request $request, $id)
    {
        $installer = Installer::findOrFail($id);
        $validator = Validator::make($request->all(), ['name' => 'required|string|max:100']);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $installer->forceFill(['name' => $request->name])->save();
        return ['result' => 'success', 'error' => ''];
    }

    public function setActive(Request $request, $id, InstallerAccess $access)
    {
        $installer = Installer::findOrFail($id);
        $validator = Validator::make($request->all(), ['active' => 'required|boolean']);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        if ($request->boolean('active')) {
          $installer->forceFill(['active' => true])->save();
        }
        else {
          $access->disable($installer);
        }
        return ['result' => 'success', 'error' => ''];
    }

    public function resetPassword(Request $request, $id)
    {
        $installer = Installer::findOrFail($id);
        $validator = Validator::make($request->all(), ['password' => 'nullable|string|min:12|max:200']);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $typed = (string) $request->input('password', '');
        $password = $typed !== '' ? $typed : Str::random(14);
        $installer->forceFill(['password' => Hash::make($password)])->save();
        $installer->sessions()->delete();
        return ['result' => 'success', 'password' => $typed !== '' ? null : $password, 'error' => ''];
    }

    // a lost phone: the next login sets up the authenticator app again
    public function resetTwoFactor($id)
    {
        $installer = Installer::findOrFail($id);
        $installer->forceFill(['totp_secret' => null, 'totp_enabled' => false, 'recovery_codes' => null, 'totp_last_step' => 0])->save();
        $installer->sessions()->delete();
        return ['result' => 'success', 'error' => ''];
    }

    public function setHotels(Request $request, $id, InstallerAccess $access)
    {
        $installer = Installer::findOrFail($id);
        $validator = Validator::make($request->all(), ['hotel_ids' => 'present|array', 'hotel_ids.*' => 'integer|exists:hotels,id']);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $access->setHotels($installer, $request->hotel_ids, $request->attributes->get('operator')->id);
        return ['result' => 'success', 'installer' => $this->row($installer->fresh(), Hotel::pluck('name', 'id')), 'error' => ''];
    }

    public function audit(Request $request)
    {
        $query = InstallerAudit::query()->orderByDesc('id');
        foreach (['installer_id', 'hotel_id', 'actor_type', 'source'] as $field) {
          if ($request->filled($field)) {
            $query->where($field, $request->input($field));
          }
        }
        if ($request->filled('action')) {
          $query->where('action', 'like', str_replace(['%', '_'], ['\\%', '\\_'], $request->action).'%');
        }
        if ($request->filled('from')) {
          $query->where('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
          $query->where('created_at', '<=', $request->to.' 23:59:59');
        }
        $page = $query->paginate(min(200, max(1, (int) $request->input('per_page', 50))));
        return ['result' => 'success', 'entries' => $page->items(), 'total' => $page->total(), 'page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'error' => ''];
    }

    private function row(Installer $i, $hotels): array
    {
        $granted = $i->grants()->whereNull('revoked_at')->pluck('hotel_id');
        return [
          'id' => $i->id, 'name' => $i->name, 'username' => $i->username, 'active' => $i->active, 'second_step' => $i->totp_enabled,
          'last_login_at' => $i->last_login_at, 'hotel_ids' => $granted->values(),
          'hotels' => $granted->map(function ($hid) use ($hotels) { return $hotels[$hid] ?? ('#'.$hid); })->values(),
        ];
    }
}
