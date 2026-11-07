<?php

namespace App\Http\Controllers;

use App\Services\OperatorAuth;
use App\Services\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * The login of an operator of the administration dashboard and its second step (optional).
 */
class AdminAuth extends Controller
{
    public function login(Request $request, OperatorAuth $auth)
    {
        $validator = Validator::make($request->all(), ['email' => 'required|string|max:190', 'password' => 'required|string|max:200', 'code' => 'nullable|string|max:30']);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $result = $auth->login($request->email, $request->password, $request->code, (string) $request->ip(), (string) $request->userAgent());
        if (!$result['ok']) {
          return response(['result' => 'failed', 'error' => $result['error'], 'second_step' => $result['second_step']], $result['status']);
        }
        return ['result' => 'success', 'token' => $result['token'], 'operator' => $this->operatorData($result['operator']), 'error' => ''];
    }

    public function me(Request $request)
    {
        return ['result' => 'success', 'operator' => $this->operatorData($request->attributes->get('operator')), 'error' => ''];
    }

    public function logout(Request $request)
    {
        $request->attributes->get('operator_session')->delete();
        return ['result' => 'success', 'error' => ''];
    }

    // turning the second step on: a secret (and the text of its QR code) to put in the app, then the first code of the app confirms it
    public function twoFactorSetup(Request $request)
    {
        $operator = $request->attributes->get('operator');
        if ($operator->totp_enabled) {
          return response(['result' => 'failed', 'error' => 'the second step is on already'], 409);
        }
        $secret = Totp::newSecret();
        $operator->forceFill(['totp_secret' => $secret])->save();
        return ['result' => 'success', 'secret' => $secret, 'uri' => Totp::uri($secret, $operator->email, config('admin.issuer')), 'error' => ''];
    }

    public function twoFactorEnable(Request $request, OperatorAuth $auth)
    {
        $operator = $request->attributes->get('operator');
        $validator = Validator::make($request->all(), ['code' => 'required|string|max:30']);
        if ($validator->fails() || $operator->totp_enabled || !$operator->totp_secret) {
          return response(['result' => 'failed', 'error' => 'start with the setup and give the code of the app'], 422);
        }
        $step = Totp::verify((string) $operator->totp_secret, $request->code);
        if ($step === null) {
          return response(['result' => 'failed', 'error' => 'the code is wrong'], 422);
        }
        $operator->forceFill(['totp_enabled' => true, 'totp_last_step' => $step])->save();
        return ['result' => 'success', 'recovery_codes' => $auth->newRecoveryCodes($operator), 'error' => ''];
    }

    // turning it off needs the password and a code (or a recovery code): somebody at an open screen can not remove it
    public function twoFactorDisable(Request $request, OperatorAuth $auth)
    {
        $operator = $request->attributes->get('operator');
        $validator = Validator::make($request->all(), ['password' => 'required|string', 'code' => 'required|string|max:30']);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        if (!$operator->totp_enabled) {
          return ['result' => 'success', 'error' => ''];
        }
        if (!Hash::check($request->password, $operator->password) || !$auth->secondStep($operator, $request->code)) {
          return response(['result' => 'failed', 'error' => 'the password or the code is wrong'], 422);
        }
        $operator->forceFill(['totp_enabled' => false, 'totp_secret' => null, 'recovery_codes' => null, 'totp_last_step' => 0])->save();
        return ['result' => 'success', 'error' => ''];
    }

    public function changePassword(Request $request)
    {
        $operator = $request->attributes->get('operator');
        $validator = Validator::make($request->all(), ['old_password' => 'required|string', 'new_password' => 'required|string|min:12|max:200']);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        if (!Hash::check($request->old_password, $operator->password)) {
          return response(['result' => 'failed', 'error' => 'the old password is wrong'], 422);
        }
        $operator->forceFill(['password' => Hash::make($request->new_password)])->save();
        // the other sessions end; this one stays
        $operator->sessions()->where('id', '!=', $request->attributes->get('operator_session')->id)->delete();
        return ['result' => 'success', 'error' => ''];
    }

    private function operatorData($operator): array
    {
        return ['id' => $operator->id, 'name' => $operator->name, 'email' => $operator->email, 'two_factor' => (bool) $operator->totp_enabled];
    }
}
