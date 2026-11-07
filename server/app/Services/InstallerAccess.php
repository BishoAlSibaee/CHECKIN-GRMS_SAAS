<?php

namespace App\Services;

use App\Models\Hotel;
use App\Models\Installer;
use App\Models\InstallerAudit;
use App\Models\InstallerHotel;
use App\Models\Serviceemployee;
use App\Support\Tenant;
use Illuminate\Support\Str;

/**
 * What an installer of the platform may enter. Entering a hotel gives him a shadow employee of the department Installer in that hotel (the name carries the
 * words "GRMS installer", so the hotel sees who it is) and a normal token of the hotel: the routes and the rules of the database of the hotel work for him
 * with no change. Taking the access away deletes the shadow employee and ends its tokens at once.
 */
class InstallerAccess
{
    private const JOB_BASE = 900000;

    /** @return array ['token' => string, 'employee' => Serviceemployee] */
    public function enter(Installer $installer, Hotel $hotel, string $device = 'installer app'): array
    {
        return Tenant::runAs($hotel, function () use ($installer, $hotel, $device) {
          $employee = Serviceemployee::where('installer_id', $installer->id)->first();
          if ($employee === null) {
            $employee = new Serviceemployee();
            $employee->projectId = 1;
            $employee->jobNumber = self::JOB_BASE + $installer->id;
            $employee->password = password_hash(Str::random(40), PASSWORD_DEFAULT);
            $employee->department = 'Installer';
            $employee->mobile = 0;
            $employee->token = '0';
            $employee->control = 'all';
            $employee->logedin = 1;
          }
          $employee->name = $installer->name.' (GRMS installer)';
          $employee->installer_id = $installer->id;
          $employee->logedin = 1;
          $employee->save();
          $token = app(TokenService::class)->issue($employee, $device, ['staff', 'department:Installer'], (int) config('installer.hotel_token_hours'));
          return ['token' => $token, 'employee' => $employee];
        });
    }

    // the hotels of an installer are exactly these: the others are taken away (their shadow employees go with them)
    public function setHotels(Installer $installer, array $hotelIds, ?int $operatorId): void
    {
        $hotelIds = array_values(array_unique(array_map('intval', $hotelIds)));
        foreach ($installer->grants()->whereNull('revoked_at')->get() as $grant) {
          if (!in_array((int) $grant->hotel_id, $hotelIds, true)) {
            $this->revoke($installer, (int) $grant->hotel_id);
          }
        }
        foreach (Hotel::whereIn('id', $hotelIds)->get() as $hotel) {
          $grant = InstallerHotel::firstOrNew(['installer_id' => $installer->id, 'hotel_id' => $hotel->id]);
          if (!$grant->exists || $grant->revoked_at !== null) {
            $grant->granted_by = $operatorId;
            $grant->granted_at = now();
            $grant->revoked_at = null;
            $grant->save();
          }
        }
    }

    public function revoke(Installer $installer, int $hotelId): void
    {
        InstallerHotel::where('installer_id', $installer->id)->where('hotel_id', $hotelId)->update(['revoked_at' => now()]);
        $hotel = Hotel::find($hotelId);
        if ($hotel === null) {
          return;
        }
        Tenant::runAs($hotel, function () use ($installer) {
          foreach (Serviceemployee::where('installer_id', $installer->id)->get() as $employee) {
            app(TokenService::class)->revokeAll($employee);
            $employee->delete();
          }
        });
    }

    // an installer that is turned off loses every hotel and every session
    public function disable(Installer $installer): void
    {
        $installer->forceFill(['active' => false])->save();
        $installer->sessions()->delete();
        foreach ($installer->grants()->whereNull('revoked_at')->get() as $grant) {
          $this->revoke($installer, (int) $grant->hotel_id);
        }
    }

    public function audit(Installer $installer, ?int $hotelId, string $action, ?string $target = null, $detail = null, string $source = 'server', ?string $ip = null): void
    {
        InstallerAudit::record([
          'actor_type' => 'installer', 'installer_id' => $installer->id, 'actor_name' => $installer->name, 'hotel_id' => $hotelId,
          'action' => $action, 'target' => $target === null ? null : substr($target, 0, 160), 'detail' => $detail, 'source' => $source, 'ip' => $ip,
        ]);
    }
}
