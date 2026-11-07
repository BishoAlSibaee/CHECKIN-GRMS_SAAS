<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Services\InstallerAccess;
use App\Services\InstallerAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * What an installer of the platform does for himself: logs in (user name, password, code of the authenticator app), sees the hotels he may enter, enters one.
 */
class InstallerPortal extends Controller
{
    public function login(Request $request, InstallerAuth $auth)
    {
        $validator = Validator::make($request->all(), ['username' => 'required|string|max:120', 'password' => 'required|string|max:200', 'code' => 'nullable|string|max:30']);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $result = $auth->login($request->username, $request->password, $request->code, (string) $request->ip(), (string) $request->userAgent());
        if (!$result['ok']) {
          return response(['result' => 'failed', 'error' => $result['error'], 'second_step' => $result['second_step'], 'setup' => $result['setup']], $result['status']);
        }
        $installer = $result['installer'];
        return ['result' => 'success', 'token' => $result['token'], 'installer' => $this->data($installer), 'recovery_codes' => $result['recovery_codes'], 'error' => ''];
    }

    public function me(Request $request)
    {
        return ['result' => 'success', 'installer' => $this->data($request->attributes->get('installer')), 'error' => ''];
    }

    public function logout(Request $request)
    {
        $request->attributes->get('installer_session')->delete();
        return ['result' => 'success', 'error' => ''];
    }

    public function hotels(Request $request)
    {
        $list = $request->attributes->get('installer')->hotels()->map(function (Hotel $hotel) {
          return ['id' => $hotel->id, 'name' => $hotel->name, 'slug' => $hotel->slug];
        })->values();
        return ['result' => 'success', 'hotels' => $list, 'error' => ''];
    }

    // entering a hotel: a token of that hotel (the hotel is in the request from now on, as X-Hotel)
    public function enter(Request $request, InstallerAccess $access)
    {
        $validator = Validator::make($request->all(), ['hotel_id' => 'required_without:slug|integer', 'slug' => 'required_without:hotel_id|string|max:80']);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $installer = $request->attributes->get('installer');
        $hotel = $request->filled('hotel_id') ? Hotel::find($request->hotel_id) : Hotel::where('slug', $request->slug)->first();
        if ($hotel === null || !$installer->mayEnter((int) $hotel->id)) {
          return response(['result' => 'failed', 'error' => 'you can not enter this hotel'], 403);
        }
        $entered = $access->enter($installer, $hotel, (string) $request->input('device_name', 'installer app'));
        $access->audit($installer, (int) $hotel->id, 'hotel.enter', $hotel->slug, null, 'server', (string) $request->ip());
        return ['result' => 'success', 'my_token' => $entered['token'], 'hotel' => ['id' => $hotel->id, 'name' => $hotel->name, 'slug' => $hotel->slug],
                'user' => $entered['employee'], 'error' => ''];
    }

    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), ['current' => 'required|string', 'password' => 'required|string|min:10|max:200']);
        $installer = $request->attributes->get('installer');
        if ($validator->fails() || !Hash::check($request->current, $installer->password)) {
          return response(['result' => 'failed', 'error' => 'the current password is wrong or the new one is too short (10 characters at least)'], 422);
        }
        $installer->forceFill(['password' => Hash::make($request->password)])->save();
        $installer->sessions()->where('id', '!=', $request->attributes->get('installer_session')->id)->delete();
        return ['result' => 'success', 'error' => ''];
    }

    private function data($installer): array
    {
        return ['id' => $installer->id, 'name' => $installer->name, 'username' => $installer->username];
    }
}
