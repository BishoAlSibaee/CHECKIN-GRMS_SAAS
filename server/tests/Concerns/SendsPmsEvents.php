<?php

namespace Tests\Concerns;

use App\Models\PmsCredential;
use App\Models\PmsRoomMap;
use App\Services\PmsSignature;
use App\Support\Tenant;
use Illuminate\Support\Facades\Artisan;

/**
 * Sends signed events of a PMS to a hotel of a test, as the PMS would.
 */
trait SendsPmsEvents
{
    protected $pmsKey;
    protected $pmsSecret;
    protected $pmsVersion = 0;

    // the hotel gets its credential, the link v1 with every flow live, and the codes of its rooms (0 + the number: room 101 is "0101")
    protected function linkToPms($hotel, array $rooms = []): void
    {
        [$credential, $this->pmsSecret] = PmsCredential::issue($hotel, 'in');
        $this->pmsKey = $credential->key_id;
        Artisan::call('pms:mode', ['hotel' => $hotel->slug, '--protocol' => 'v1', '--pms-id' => '17', '--reservations' => 'live', '--stays' => 'live', '--housekeeping' => 'live', '--charges' => 'live']);
        Tenant::runAs($hotel, function () use ($rooms) {
          foreach ($rooms as $number => $room) {
            PmsRoomMap::create(['code' => '0'.$number, 'room_id' => $room->id]);
          }
        });
    }

    protected function pmsEvent(string $type, array $data, ?int $version = null, ?string $id = null): array
    {
        return ['id' => $id ?? uniqid('ev', true), 'type' => $type, 'version' => $version ?? ++$this->pmsVersion, 'occurred_at' => '2026-10-21T14:05:00+03:00', 'hotel' => ['pms_id' => '17'], 'data' => $data];
    }

    protected function pmsSend(array $events)
    {
        $body = json_encode(['events' => $events]);
        $server = ['CONTENT_TYPE' => 'application/json'];
        foreach (PmsSignature::headers($this->pmsKey, $this->pmsSecret, $body) as $name => $value) {
          $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
        }
        return $this->call('POST', '/api/pms/v1/events', [], [], [], $server, $body);
    }

    protected function pmsReservation(array $override = []): array
    {
        return array_merge([
          'id' => '9001', 'confirmation_code' => 'ABC123', 'status' => 'confirmed', 'check_in_date' => '2026-10-24', 'check_out_date' => '2026-10-26',
          'primary_guest' => ['id' => '55', 'first_name' => 'Ali', 'last_name' => 'Omar', 'mobile' => '+966512345678', 'email' => 'a@example.test', 'id_type' => 'id', 'id_number' => '1234567890', 'nationality' => 'SA'],
          'rooms' => [['room' => ['code' => '0101'], 'room_type' => 'Deluxe', 'guests' => 2]],
        ], $override);
    }
}
