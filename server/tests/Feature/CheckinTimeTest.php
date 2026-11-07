<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The check-in time of a hotel: when a reservation made for a later day becomes active.
 */
class CheckinTimeTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->hotel = $this->makeHotel('alpha', ['timezone' => 'Asia/Riyadh']);
        $this->hotel->createDefaultSettings();
        $this->makeStaff($this->hotel, 'RECEPTION', 1001, 'Reception');
        $this->makeStaff($this->hotel, 'CLEANER', 1002, 'Cleanup');
    }

    private function set($time, string $token = 'RECEPTION')
    {
        return $this->postJson('/api/reservations/setCheckinTime', ['new_time' => $time, 'my_token' => $token], ['X-Hotel' => 'alpha']);
    }

    public function test_a_new_hotel_checks_in_at_three_in_the_afternoon_and_reception_can_change_it()
    {
        $this->assertSame('15:00:00', DB::table('projectsvariables')->value('CheckinTime'));

        $this->set('16:30')->assertOk()->assertJsonPath('result', 'success');
        $this->assertSame('16:30:00', DB::table('projectsvariables')->value('CheckinTime'));
        $this->set('15:45:00')->assertOk();
        $this->assertSame('15:45:00', DB::table('projectsvariables')->value('CheckinTime'));
    }

    public function test_a_wrong_time_or_the_wrong_employee_changes_nothing()
    {
        $this->set('25:00')->assertStatus(422);
        $this->set('noon')->assertStatus(422);
        $this->set('16:00', 'CLEANER')->assertStatus(403);
        $this->postJson('/api/reservations/setCheckinTime', ['new_time' => '16:00'], ['X-Hotel' => 'alpha'])->assertStatus(401);
        $this->assertSame('15:00:00', DB::table('projectsvariables')->value('CheckinTime'));
    }

    public function test_an_upcoming_reservation_activates_at_the_check_in_time_in_the_time_zone_of_the_hotel()
    {
        $this->set('15:00');
        $booking = Tenant::runAs($this->hotel, function () {
          $b = new Booking();
          $b->StartDate = '2026-10-25';
          $b->EndDate = '2026-10-27';
          $b->Status = Booking::UPCOMING;
          return $b;
        });

        // 15:00 in Riyadh is 12:00 for the server
        $this->assertSame('2026-10-25 12:00:00', Tenant::runAs($this->hotel, function () use ($booking) {
          return $booking->activatesAt()->utc()->format('Y-m-d H:i:s');
        }));

        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::parse('2026-10-24 10:00:00', 'UTC'));
        $this->assertTrue(Tenant::runAs($this->hotel, function () use ($booking) { return $booking->isUpcoming(); }));
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::parse('2026-10-28 10:00:00', 'UTC'));   // the stay is over
        $this->assertFalse(Tenant::runAs($this->hotel, function () use ($booking) { return $booking->isUpcoming(); }));
        \Illuminate\Support\Carbon::setTestNow();
    }
}
