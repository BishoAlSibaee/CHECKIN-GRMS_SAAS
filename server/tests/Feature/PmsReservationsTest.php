<?php

namespace Tests\Feature;

use App\Jobs\SendGuestOtp;
use App\Jobs\SendGuestSms;
use App\Models\Booking;
use App\Support\PhoneNumber;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesHotels;
use Tests\Concerns\SendsPmsEvents;
use Tests\TestCase;

/**
 * The reservations of a PMS become reservations of GRMS (docs/pms-contract.md, section 5).
 */
class PmsReservationsTest extends TestCase
{
    use RefreshDatabase, MakesHotels, SendsPmsEvents;

    private $hotel;
    private $rooms = [];

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        Carbon::setTestNow(Carbon::parse('2026-10-21 09:00:00', 'UTC'));
        $this->hotel = $this->makeHotel('alpha', ['timezone' => 'Asia/Riyadh']);
        $this->hotel->createDefaultSettings();
        foreach ([101, 102, 103] as $number) {
          $this->rooms[$number] = $this->makeRoom($this->hotel, $number);
        }
        $this->linkToPms($this->hotel, $this->rooms);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function created(array $override = [], ?int $version = null)
    {
        return $this->pmsSend([$this->pmsEvent('reservation.created', ['reservation' => $this->pmsReservation($override)], $version)]);
    }

    private function booking(string $externalId = '9001')
    {
        return DB::table('bookings')->where('source', 'pms')->where('external_id', $externalId)->first();
    }

    private function room(int $number)
    {
        return DB::table('rooms')->where('RoomNumber', $number)->first();
    }

    public function test_a_reservation_of_the_pms_is_saved_as_an_upcoming_reservation_without_occupying_the_room()
    {
        $this->created()->assertStatus(202)->assertJsonPath('results.0.status', 'accepted');

        $b = $this->booking();
        $this->assertSame(Booking::UPCOMING, (int) $b->Status);
        $this->assertSame(101, (int) $b->RoomNumber);
        $this->assertSame('2026-10-24', substr($b->StartDate, 0, 10));
        $this->assertSame('2026-10-26', substr($b->EndDate, 0, 10));
        $this->assertSame(2, (int) $b->Nights);
        $this->assertSame(['Ali', 'Omar', '0512345678', 'a@example.test', 'ID', '1234567890'], [$b->ClientFirstName, $b->ClientLastName, $b->MobileNumber, $b->Email, $b->IdType, $b->IdNumber]);
        $this->assertSame(['pms', '55', 'ABC123'], [$b->source, $b->external_guest_id, $b->confirmation_code]);
        $this->assertSame(1, (int) $this->room(101)->roomStatus);
        $this->assertSame(0, (int) $this->room(101)->ReservationNumber);
        $this->assertSame('0512345678', DB::table('clients')->value('Mobile'));
    }

    public function test_the_code_goes_to_the_guest_when_the_guest_app_is_on()
    {
        Queue::fake();
        $this->created();
        Queue::assertNotPushed(SendGuestSms::class);

        DB::table('projectsvariables')->update(['GuestApp' => 1]);
        $this->created(['id' => '9002', 'rooms' => [['room' => ['code' => '0102']]]]);
        Queue::assertPushed(SendGuestSms::class, function ($job) { return $job->mobile === '0512345678' && strlen($job->password ?? $job->code ?? '123456') > 0; });
        Queue::assertPushed(SendGuestOtp::class, 1);
        $this->assertSame(1, (int) $this->booking('9002')->GuestControl);
    }

    public function test_a_room_that_is_not_mapped_or_not_free_is_refused_with_its_reason()
    {
        $this->created(['rooms' => [['room' => ['code' => '0999']]]])->assertJsonPath('results.0.reason', 'unknown_room');
        $this->assertNull($this->booking());

        // a stay of GRMS is in the room until the 25th
        DB::table('bookings')->insert(['Hotel' => $this->hotel->id, 'RoomNumber' => 102, 'ClientId' => $this->makeClient($this->hotel, '0500000000')->id, 'Status' => 1, 'RoomOrSuite' => 1, 'MultiRooms' => 0, 'AddRoomNumber' => '', 'AddRoomId' => '0',
          'StartDate' => '2026-10-20', 'Nights' => 5, 'EndDate' => '2026-10-25', 'BuildingNo' => 1, 'Floor' => 1, 'ClientFirstName' => 'Sam', 'ClientLastName' => 'Lee', 'IdType' => 'ID', 'IdNumber' => '1',
          'MobileNumber' => '0500000000', 'Email' => '', 'Rating' => 0, 'password' => '', 'GuestControl' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $this->created(['id' => '9003', 'rooms' => [['room' => ['code' => '0102']]]])->assertJsonPath('results.0.reason', 'room_not_free');
        $this->assertNull($this->booking('9003'));
    }

    public function test_a_reservation_with_several_rooms_is_one_reservation()
    {
        $this->created(['rooms' => [['room' => ['code' => '0101']], ['room' => ['code' => '0103']]]])->assertJsonPath('results.0.status', 'accepted');

        $b = $this->booking();
        $this->assertSame(1, DB::table('bookings')->count());
        $this->assertSame(1, (int) $b->MultiRooms);
        $this->assertSame('103', $b->AddRoomNumber);
        $this->assertSame((string) $this->rooms[103]->id, $b->AddRoomId);
    }

    public function test_the_same_reservation_sent_again_with_a_newer_version_updates_it()
    {
        $this->created([], 1)->assertJsonPath('results.0.status', 'accepted');
        $code = DB::table('bookings')->value('password');

        $this->pmsSend([$this->pmsEvent('reservation.updated', ['reservation' => $this->pmsReservation([
          'check_in_date' => '2026-10-25', 'check_out_date' => '2026-10-28',
          'primary_guest' => ['id' => '55', 'first_name' => 'Ali', 'last_name' => 'Hassan', 'mobile' => '+966512345678'],
          'rooms' => [['room' => ['code' => '0102']]],
        ])], 2)])->assertJsonPath('results.0.status', 'accepted');

        $this->assertSame(1, DB::table('bookings')->count());
        $b = $this->booking();
        $this->assertSame([102, '2026-10-25', '2026-10-28', 3, 'Hassan'], [(int) $b->RoomNumber, substr($b->StartDate, 0, 10), substr($b->EndDate, 0, 10), (int) $b->Nights, $b->ClientLastName]);
        $this->assertSame($code, $b->password);   // the code stays the same

        // a created event again (a new id) is an update, not a second booking
        $this->created([], 3)->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(1, DB::table('bookings')->count());
    }

    public function test_a_stay_that_is_on_changes_its_end_date_but_not_its_rooms_or_its_start()
    {
        $this->created([], 1);
        $id = $this->booking()->id;
        $this->activate($id);

        $this->pmsSend([$this->pmsEvent('reservation.updated', ['reservation' => $this->pmsReservation([
          'check_in_date' => '2026-10-23', 'check_out_date' => '2026-10-29', 'rooms' => [['room' => ['code' => '0102']]],
        ])], 2)])->assertJsonPath('results.0.status', 'accepted');

        $b = $this->booking();
        // the start is the day it was activated (today), not the 23rd of the update
        $this->assertSame([101, '2026-10-21', '2026-10-29'], [(int) $b->RoomNumber, substr($b->StartDate, 0, 10), substr($b->EndDate, 0, 10)]);
        $this->assertSame($id, (int) $this->room(101)->ReservationNumber);
    }

    public function test_a_cancellation_closes_an_upcoming_reservation_and_frees_a_stay_that_is_on()
    {
        $this->created([], 1);
        $this->pmsSend([$this->pmsEvent('reservation.cancelled', ['reservation' => ['id' => '9001'], 'reason' => 'guest'], 2)])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(Booking::CLOSED, (int) $this->booking()->Status);

        // a stay that is on: the room goes out dirty
        $this->created(['id' => '9002', 'rooms' => [['room' => ['code' => '0102']]]], 1);
        $this->activate($this->booking('9002')->id);
        $this->assertSame(2, (int) $this->room(102)->roomStatus);
        $this->pmsSend([$this->pmsEvent('reservation.cancelled', ['reservation' => ['id' => '9002']], 2)])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(Booking::CLOSED, (int) $this->booking('9002')->Status);
        $this->assertSame(3, (int) $this->room(102)->roomStatus);
        $this->assertSame(0, (int) $this->room(102)->ReservationNumber);
    }

    public function test_a_cancellation_that_lists_some_rooms_cancels_only_those_rooms()
    {
        // not started: the reservation keeps the other room and its main room is the first that is left
        $this->created(['rooms' => [['room' => ['code' => '0101']], ['room' => ['code' => '0102']], ['room' => ['code' => '0103']]]], 1);
        $this->pmsSend([$this->pmsEvent('reservation.cancelled', ['reservation' => ['id' => '9001'], 'rooms' => [['room' => ['code' => '0101']]]], 2)])->assertJsonPath('results.0.status', 'accepted');

        $b = $this->booking();
        $this->assertSame([Booking::UPCOMING, 102, '103'], [(int) $b->Status, (int) $b->RoomNumber, $b->AddRoomNumber]);
        $this->assertSame(1, (int) $b->MultiRooms);

        // all the rooms that are left are listed: the whole reservation is cancelled
        $this->pmsSend([$this->pmsEvent('reservation.cancelled', ['reservation' => ['id' => '9001'], 'rooms' => [['room' => ['code' => '0102']], ['room' => ['code' => '0103']]]], 3)])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(Booking::CLOSED, (int) $this->booking()->Status);
    }

    public function test_a_stay_that_is_on_frees_only_the_cancelled_room_and_goes_on_with_the_others()
    {
        $this->created(['rooms' => [['room' => ['code' => '0101']], ['room' => ['code' => '0102']]]], 1);
        $this->activate($this->booking()->id);
        $this->assertSame([2, 2], [(int) $this->room(101)->roomStatus, (int) $this->room(102)->roomStatus]);

        $this->pmsSend([$this->pmsEvent('reservation.cancelled', ['reservation' => ['id' => '9001'], 'rooms' => [['room' => ['code' => '0102']]]], 2)])->assertJsonPath('results.0.status', 'accepted');

        $b = $this->booking();
        $this->assertSame([Booking::ACTIVE, 101, ''], [(int) $b->Status, (int) $b->RoomNumber, $b->AddRoomNumber]);
        $this->assertSame([2, 3, 0], [(int) $this->room(101)->roomStatus, (int) $this->room(102)->roomStatus, (int) $this->room(102)->ReservationNumber]);
    }

    public function test_a_cancellation_of_rooms_that_are_not_in_the_reservation_or_not_mapped_is_refused()
    {
        $this->created([], 1);
        $this->pmsSend([$this->pmsEvent('reservation.cancelled', ['reservation' => ['id' => '9001'], 'rooms' => [['room' => ['code' => '0102']]]], 2)])->assertJsonPath('results.0.reason', 'room_mismatch');
        $this->pmsSend([$this->pmsEvent('reservation.cancelled', ['reservation' => ['id' => '9001'], 'rooms' => [['room' => ['code' => '0999']]]], 3)])->assertJsonPath('results.0.reason', 'unknown_room');
        $this->assertSame(Booking::UPCOMING, (int) $this->booking()->Status);
    }

    public function test_a_status_of_cancelled_in_an_update_is_a_cancellation_and_a_cancellation_of_a_reservation_never_seen_is_accepted()
    {
        $this->created([], 1);
        $this->pmsSend([$this->pmsEvent('reservation.updated', ['reservation' => $this->pmsReservation(['status' => 'no_show'])], 2)])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(Booking::CLOSED, (int) $this->booking()->Status);

        $this->pmsSend([$this->pmsEvent('reservation.cancelled', ['reservation' => ['id' => '7777']], 5)])->assertJsonPath('results.0.status', 'accepted');
        $this->created(['id' => '7777'], 4)->assertJsonPath('results.0.status', 'stale');   // the late creation
        $this->assertNull($this->booking('7777'));
    }

    public function test_the_data_of_the_guest_is_updated_in_his_reservations_and_his_client()
    {
        $this->created();
        $this->pmsSend([$this->pmsEvent('guest.updated', ['guest' => ['id' => '55', 'first_name' => 'Ali', 'last_name' => 'Zain', 'mobile' => '+966599999999', 'email' => 'new@example.test']])])->assertJsonPath('results.0.status', 'accepted');

        $b = $this->booking();
        $this->assertSame(['Zain', '0599999999', 'new@example.test'], [$b->ClientLastName, $b->MobileNumber, $b->Email]);
        $this->assertSame('0599999999', DB::table('clients')->where('id', $b->ClientId)->value('Mobile'));
        // a guest without reservations: accepted, nothing to change
        $this->pmsSend([$this->pmsEvent('guest.updated', ['guest' => ['id' => '88', 'first_name' => 'No', 'last_name' => 'One', 'mobile' => '+966500000000']])])->assertJsonPath('results.0.status', 'accepted');
    }

    public function test_a_bad_reservation_is_refused_as_invalid()
    {
        $this->created(['status' => 'dreaming'])->assertJsonPath('results.0.reason', 'invalid_value');
        $this->created(['check_out_date' => '2026-10-24'])->assertJsonPath('results.0.reason', 'invalid_value');
        $this->created(['rooms' => []])->assertJsonPath('results.0.reason', 'invalid_value');
        $this->created(['primary_guest' => ['id' => '55']])->assertJsonPath('results.0.reason', 'invalid_value');
        $this->assertSame(0, DB::table('bookings')->count());
    }

    public function test_a_passport_is_kept_as_a_passport_and_the_other_kinds_as_an_id()
    {
        $this->created(['primary_guest' => ['id' => '56', 'first_name' => 'Tom', 'last_name' => 'Hill', 'mobile' => '+447700900123', 'id_type' => 'passport', 'id_number' => 'P123']]);
        $b = $this->booking();
        $this->assertSame(['PASSPORT', '447700900123'], [$b->IdType, $b->MobileNumber]);   // another country keeps its country code
    }

    public function test_the_phone_numbers_are_kept_the_way_the_hotels_keep_them()
    {
        $this->assertSame('0512345678', PhoneNumber::local('+966512345678'));
        $this->assertSame('0912345678', PhoneNumber::local('+963912345678'));
        $this->assertSame('0512345678', PhoneNumber::local('0512345678'));
        $this->assertSame('0512345678', PhoneNumber::local('00966512345678'));
    }

    private function activate(int $bookingId)
    {
        Tenant::runAs($this->hotel, function () use ($bookingId) {
          app(\App\Http\Controllers\Activations::class)->activate(Booking::find($bookingId));
        });
    }
}
