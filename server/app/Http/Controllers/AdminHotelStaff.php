<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ConfirmsOperator;
use App\Models\Hotel;
use App\Models\Serviceemployee;
use App\Services\TokenService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * The administrators of a hotel (the people who log in to the reception with the department Admin and add the other employees), made from the
 * administration dashboard. The same as the command hotel:admin, so that nothing has to be run on the server. Every change asks for the password
 * of the operator and is written in admin_audit.
 */
class AdminHotelStaff extends Controller
{
    use ConfirmsOperator;

    public function index($id)
    {
        $hotel = Hotel::find($id);
        if ($hotel === null) {
          return response(['result' => 'failed', 'error' => 'no such hotel'], 404);
        }
        $admins = Tenant::runAs($hotel, function () {
          return Serviceemployee::where('department', 'Admin')->orderBy('jobNumber')->get(['id', 'name', 'jobNumber', 'mobile', 'logedin']);
        });
        return ['result' => 'success', 'admins' => $admins->map(function ($a) {
          return ['id' => $a->id, 'name' => $a->name, 'job_number' => (string) $a->jobNumber, 'mobile' => $a->mobile, 'logged_in' => (bool) $a->logedin];
        })->values(), 'error' => ''];
    }

    // the password is typed here or made here (shown once)
    public function store(Request $request, $id)
    {
        $hotel = Hotel::find($id);
        $validator = Validator::make($request->all(), [
          'name' => 'required|string|max:100',
          'job_number' => 'required|numeric|digits_between:3,10',
          'mobile' => 'required|string|max:20',
          'password' => 'nullable|string|min:8|max:100',
        ]);
        if ($hotel === null || $validator->fails()) {
          return response(['result' => 'failed', 'error' => $hotel === null ? 'no such hotel' : $validator->errors()], $hotel === null ? 404 : 422);
        }
        if (($refused = $this->confirmOperator($request)) !== null) {
          return $refused;
        }
        $password = (string) $request->input('password', '');
        $generated = $password === '';
        if ($generated) {
          $password = $this->newPassword();
        }
        $error = Tenant::runAs($hotel, function () use ($request, $password) {
          if (Serviceemployee::where('jobNumber', $request->job_number)->exists()) {
            return 'this job number is already used in the hotel';
          }
          $admin = new Serviceemployee();
          $admin->projectId = Tenant::id();
          $admin->name = $request->name;
          $admin->jobNumber = $request->job_number;
          $admin->password = password_hash($password, PASSWORD_DEFAULT);
          $admin->department = 'Admin';
          $admin->mobile = $request->mobile;
          $admin->token = '';
          $admin->control = 'all';
          $admin->logedin = 0;
          $admin->save();
          return null;
        });
        if ($error !== null) {
          return response(['result' => 'failed', 'error' => $error], 422);
        }
        $this->audit($request, 'hotel.admin_created', $hotel->id, $request->job_number);
        return ['result' => 'success', 'job_number' => (string) $request->job_number, 'password' => $generated ? $password : null, 'error' => ''];
    }

    // a new password (typed or made here, shown once); the tokens of the person end
    public function resetPassword(Request $request, $id, $employeeId)
    {
        $hotel = Hotel::find($id);
        $validator = Validator::make($request->all(), ['password' => 'nullable|string|min:8|max:100']);
        if ($hotel === null || $validator->fails()) {
          return response(['result' => 'failed', 'error' => $hotel === null ? 'no such hotel' : $validator->errors()], $hotel === null ? 404 : 422);
        }
        if (($refused = $this->confirmOperator($request)) !== null) {
          return $refused;
        }
        $password = (string) $request->input('password', '');
        $generated = $password === '';
        if ($generated) {
          $password = $this->newPassword();
        }
        $found = Tenant::runAs($hotel, function () use ($employeeId, $password) {
          $admin = Serviceemployee::where('id', $employeeId)->where('department', 'Admin')->first();
          if ($admin === null) {
            return null;
          }
          $admin->password = password_hash($password, PASSWORD_DEFAULT);
          $admin->logedin = 0;
          $admin->save();
          app(TokenService::class)->revokeAll($admin);
          return $admin->jobNumber;
        });
        if ($found === null) {
          return response(['result' => 'failed', 'error' => 'no such administrator in this hotel'], 404);
        }
        $this->audit($request, 'hotel.admin_password', $hotel->id, (string) $found);
        return ['result' => 'success', 'job_number' => (string) $found, 'password' => $generated ? $password : null, 'error' => ''];
    }

    public function destroy(Request $request, $id, $employeeId)
    {
        $hotel = Hotel::find($id);
        if ($hotel === null) {
          return response(['result' => 'failed', 'error' => 'no such hotel'], 404);
        }
        if (($refused = $this->confirmOperator($request)) !== null) {
          return $refused;
        }
        $removed = Tenant::runAs($hotel, function () use ($employeeId) {
          $admin = Serviceemployee::where('id', $employeeId)->where('department', 'Admin')->first();
          if ($admin === null) {
            return null;
          }
          app(TokenService::class)->revokeAll($admin);
          $job = $admin->jobNumber;
          $admin->delete();
          return $job;
        });
        if ($removed === null) {
          return response(['result' => 'failed', 'error' => 'no such administrator in this hotel'], 404);
        }
        $this->audit($request, 'hotel.admin_removed', $hotel->id, (string) $removed);
        return ['result' => 'success', 'error' => ''];
    }

    // letters and digits only (the reception and the apps accept them all), 12 of them, at least one of each
    private function newPassword(): string
    {
        return substr(str_shuffle(Str::random(10).'7Kd'), 0, 12);
    }

    private function audit(Request $request, string $action, ?int $hotelId, ?string $detail): void
    {
        $operator = $request->attributes->get('operator');
        DB::table('admin_audit')->insert([
          'operator_id' => $operator ? $operator->id : null, 'hotel_id' => $hotelId, 'action' => $action, 'detail' => $detail,
          'ip' => $request->ip(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
