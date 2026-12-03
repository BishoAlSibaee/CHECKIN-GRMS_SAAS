<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConfirmsOperator;
use App\Models\Operator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * The operators of the administration dashboard, managed from the dashboard (the same as the command admin:create, so that nothing has to be run
 * on the server). Every change asks for the password of the operator who does it and is written in admin_audit.
 */
class AdminOperators extends Controller
{
    use ConfirmsOperator;

    public function index()
    {
        return ['result' => 'success', 'operators' => Operator::orderBy('name')->get()->map(function (Operator $o) { return $this->row($o); })->values(), 'error' => ''];
    }

    // the password is typed (12 characters at least) or made here and shown once
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
          'name' => 'required|string|max:100',
          'email' => 'required|email|max:190|unique:operators,email',
          'password' => 'nullable|string|min:12|max:200',
        ]);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        if (($refused = $this->confirmOperator($request)) !== null) {
          return $refused;
        }
        $password = (string) $request->input('password', '');
        $generated = $password === '';
        if ($generated) {
          $password = Str::random(20);
        }
        $operator = Operator::create(['name' => $request->name, 'email' => strtolower(trim($request->email)), 'password' => Hash::make($password)]);
        $this->audit($request, 'operator.created', $operator->email);
        return ['result' => 'success', 'operator' => $this->row($operator), 'password' => $generated ? $password : null, 'error' => ''];
    }

    // a new password: the sessions of the operator end
    public function resetPassword(Request $request, $id)
    {
        $operator = Operator::find($id);
        $validator = Validator::make($request->all(), ['password' => 'nullable|string|min:12|max:200']);
        if ($operator === null || $validator->fails()) {
          return response(['result' => 'failed', 'error' => $operator === null ? 'no such operator' : $validator->errors()], $operator === null ? 404 : 422);
        }
        if (($refused = $this->confirmOperator($request)) !== null) {
          return $refused;
        }
        $password = (string) $request->input('password', '');
        $generated = $password === '';
        if ($generated) {
          $password = Str::random(20);
        }
        $operator->forceFill(['password' => Hash::make($password)])->save();
        $operator->sessions()->delete();
        $this->audit($request, 'operator.password', $operator->email);
        return ['result' => 'success', 'password' => $generated ? $password : null, 'error' => ''];
    }

    // stopped, an operator can not log in and his sessions end. Nobody stops himself (the platform would be left without a way in).
    public function setActive(Request $request, $id)
    {
        $operator = Operator::find($id);
        $validator = Validator::make($request->all(), ['active' => 'required|boolean']);
        if ($operator === null || $validator->fails()) {
          return response(['result' => 'failed', 'error' => $operator === null ? 'no such operator' : $validator->errors()], $operator === null ? 404 : 422);
        }
        $me = $request->attributes->get('operator');
        if ($me !== null && (int) $me->id === (int) $operator->id && !$request->boolean('active')) {
          return response(['result' => 'failed', 'error' => 'you can not stop yourself'], 422);
        }
        if (($refused = $this->confirmOperator($request)) !== null) {
          return $refused;
        }
        $operator->forceFill(['active' => $request->boolean('active')])->save();
        if (!$operator->active) {
          $operator->sessions()->delete();
        }
        $this->audit($request, $operator->active ? 'operator.allowed' : 'operator.stopped', $operator->email);
        return ['result' => 'success', 'error' => ''];
    }

    // for an operator who lost the phone and the recovery codes
    public function resetTwoFactor(Request $request, $id)
    {
        $operator = Operator::find($id);
        if ($operator === null) {
          return response(['result' => 'failed', 'error' => 'no such operator'], 404);
        }
        if (($refused = $this->confirmOperator($request)) !== null) {
          return $refused;
        }
        $operator->forceFill(['totp_enabled' => false, 'totp_secret' => null, 'recovery_codes' => null, 'totp_last_step' => 0])->save();
        $operator->sessions()->delete();
        $this->audit($request, 'operator.second_step_reset', $operator->email);
        return ['result' => 'success', 'error' => ''];
    }

    private function row(Operator $o): array
    {
        return [
          'id' => $o->id, 'name' => $o->name, 'email' => $o->email, 'active' => (bool) $o->active, 'second_step' => (bool) $o->totp_enabled,
          'last_login_at' => $o->last_login_at ? $o->last_login_at->toIso8601String() : null,
        ];
    }

    private function audit(Request $request, string $action, ?string $detail): void
    {
        $operator = $request->attributes->get('operator');
        DB::table('admin_audit')->insert([
          'operator_id' => $operator ? $operator->id : null, 'hotel_id' => null, 'action' => $action, 'detail' => $detail,
          'ip' => $request->ip(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
