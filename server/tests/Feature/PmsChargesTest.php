<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\PmsCharge;
use App\Models\PmsCredential;
use App\Models\PmsItemMap;
use App\Services\Pms\PmsCharges;
use App\Services\PmsSignature;
use App\Services\TokenService;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesHotels;
use Tests\Concerns\SendsPmsEvents;
use Tests\TestCase;

/**
 * The orders of the rooms posted to the folio of the guest at the PMS (docs/pms-contract.md, section 6).
 */
class PmsChargesTest extends TestCase
{
    use RefreshDatabase, MakesHotels, SendsPmsEvents;

    private $hotel;
    private $rooms = [];
    private $restaurant;
    private $coffee;
    private $outKey;
    private $outSecret;
    private $roomToken;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-24 12:30:00', 'UTC'));
        $this->hotel = $this->makeHotel('alpha', ['timezone' => 'Asia/Riyadh']);
        $this->hotel->createDefaultSettings();
        foreach ([101, 102] as $number) {
          $this->rooms[$number] = $this->makeRoom($this->hotel, $number);
        }
        Http::fake(['*' => Http::response(['ok' => true])]);
        $this->linkToPms($this->hotel, $this->rooms);
        [$credential, $this->outSecret] = PmsCredential::issue($this->hotel, 'out');
        $this->outKey = $credential->key_id;
        Artisan::call('pms:mode', ['hotel' => 'alpha', '--base-url' => 'https://pms.example.test/api/grms/v1']);
        $this->restaurant = $this->facility('Restaurant');
        $this->coffee = $this->facility('CoffeeShop');
        config(['tokens.modes.room' => 'enforce']);
        $this->roomToken = app(TokenService::class)->issueRoomToken($this->rooms[101])['token'];

        // a guest of the PMS is in room 101
        $this->pmsSend([$this->pmsEvent('reservation.created', ['reservation' => $this->pmsReservation(['check_in_date' => '2026-10-24', 'check_out_date' => '2026-10-26'])])]);
        $this->pmsSend([$this->pmsEvent('stay.checked_in', ['reservation' => ['id' => '9001']])]);
        $this->answer(function (Request $request) {
          return Http::response(['status' => 'posted', 'folio_entry_id' => 'F-1'], 200);
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function facility(string $type): Facility
    {
        return Tenant::runAs($this->hotel, function () use ($type) {
          $kind = new \App\Models\Facilitytype();
          $kind->Name = $type;
          $kind->save();
          $facility = new Facility();
          $facility->TypeId = $kind->id;
          $facility->TypeName = $type;
          $facility->Name = $type;
          $facility->Control = 0;
          $facility->photo = '';
          $facility->save();
          return $facility;
        });
    }

    private function item(Facility $facility, string $name, float $price, float $discount = 0): int
    {
        \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
        $coffee = $facility->TypeName == 'CoffeeShop';
        $id = DB::table($coffee ? 'coffeeshopitems' : 'restaurantitems')->insertGetId($coffee
          ? ['Hotel' => $this->hotel->id, 'facility_id' => $facility->id, 'coffeeshopmenue_id' => 1, 'Menu' => 'm', 'Name' => $name, 'Desc' => 'd', 'Price' => $price, 'Discount' => $discount, 'photo' => '']
          : ['Hotel' => $this->hotel->id, 'facility_id' => $facility->id, 'restaurantmenue_id' => 1, 'menu' => 'm', 'name' => $name, 'desc' => 'd', 'price' => $price, 'descount' => $discount, 'photo' => '']);
        \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();
        return $id;
    }

    private function answer($handler)
    {
        Http::swap(new Factory());
        Http::fake(['pms.example.test/*' => $handler, '*' => Http::response(['ok' => true])]);
    }

    private function order(Facility $facility, array $lines)
    {
        $data = ['room_id' => $this->rooms[101]->id, 'facility_id' => $facility->id, 'countItems' => count($lines), 'my_token' => $this->roomToken];
        foreach ($lines as $i => $line) {
          foreach ($line as $key => $value) {
            $data[$key.$i] = $value;
          }
        }
        return $this->postJson('/api/facilitys/addRestaurantOrder', $data, ['X-Hotel' => 'alpha']);
    }

    private function charge()
    {
        return Tenant::runAs($this->hotel, function () { return PmsCharge::orderBy('id')->first(); });
    }

    private function send()
    {
        Artisan::call('pms:send', ['hotel' => 'alpha']);
    }

    public function test_an_order_of_a_guest_of_the_pms_is_posted_to_his_folio_with_the_prices_of_the_server()
    {
        Queue::fake();
        $burger = $this->item($this->restaurant, 'Burger', 40);
        $pizza = $this->item($this->restaurant, 'Pizza', 50, 20);   // 20 % off: 40
        Tenant::runAs($this->hotel, function () use ($burger) { PmsItemMap::create(['item_type' => 'restaurant', 'item_id' => $burger, 'code' => 'FNB-001']); });

        $answer = $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 2, 'price' => 1, 'total' => 2], ['itemNo' => $pizza, 'quantity' => 1]])->assertJsonPath('result', 'success');
        $this->assertSame('pending', $this->charge()->status);
        $this->send();

        $charge = $this->charge();
        $this->assertSame(['posted', 'F-1'], [$charge->status, $charge->folio_entry_id]);
        $this->assertCount(1, Http::recorded(fn ($request) => strpos($request->url(), 'pms.example.test') !== false));
        Http::assertSent(function (Request $request) use ($answer) {
          if (strpos($request->url(), 'pms.example.test') === false) {
            return false;
          }
          $body = json_decode($request->body(), true);
          return $request->url() === 'https://pms.example.test/api/grms/v1/charges' && $request->method() === 'POST'
            && PmsSignature::valid($this->outSecret, $request->header('X-Timestamp')[0], $request->body(), $request->header('X-Signature')[0])
            && $request->header('X-Key-Id')[0] === $this->outKey
            && $body['reservation_id'] === '9001' && $body['room'] === ['code' => '0101'] && $body['department'] === 'restaurant'
            && $body['source_order_id'] === (string) $answer->json('order.id') && preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d\+03:00$/', $body['occurred_at']) === 1
            && $body['items'] === [
              ['category' => 'restaurant', 'description' => 'Burger', 'quantity' => 2, 'unit_price' => ['amount' => 4000, 'currency' => 'SAR'], 'code' => 'FNB-001'],
              ['category' => 'restaurant', 'description' => 'Pizza', 'quantity' => 1, 'unit_price' => ['amount' => 4000, 'currency' => 'SAR']],
            ]
            && $body['total'] === ['amount' => 12000, 'currency' => 'SAR'] && $body['prices_include_tax'] === true
            && preg_match('/^[0-9a-f-]{36}$/', $body['charge_id']) === 1;
        });

        // posted once: another round sends nothing
        $this->send();
        $this->assertCount(1, Http::recorded(fn ($request) => strpos($request->url(), 'pms.example.test') !== false));
    }

    public function test_a_coffee_shop_is_a_cafe_and_the_tax_setting_of_the_hotel_is_passed_on()
    {
        Queue::fake();
        Artisan::call('pms:mode', ['hotel' => 'alpha', '--tax-included' => 0, '--currency' => 'usd']);
        $tea = $this->item($this->coffee, 'Tea', 10, 10);   // 9
        Tenant::runAs($this->hotel, function () use ($tea) { PmsItemMap::create(['item_type' => 'coffee', 'item_id' => $tea, 'code' => 'CAFE-7']); });

        $this->order($this->coffee, [['itemNo' => $tea, 'quantity' => 3]])->assertJsonPath('result', 'success');
        $this->send();

        Http::assertSent(function (Request $request) {
          if (strpos($request->url(), 'pms.example.test') === false) {
            return false;
          }
          $body = json_decode($request->body(), true);
          return $body['department'] === 'cafe' && $body['items'][0]['code'] === 'CAFE-7' && $body['items'][0]['category'] === 'cafe'
            && $body['total'] === ['amount' => 2700, 'currency' => 'USD'] && $body['prices_include_tax'] === false;
        });
    }

    public function test_nothing_is_posted_for_a_guest_who_is_not_from_the_pms_a_room_the_pms_does_not_know_or_a_flow_that_is_off()
    {
        Queue::fake();
        $burger = $this->item($this->restaurant, 'Burger', 40);

        Artisan::call('pms:mode', ['hotel' => 'alpha', '--charges' => 'off']);
        $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1]])->assertJsonPath('result', 'success');
        $this->assertNull($this->charge());

        Artisan::call('pms:mode', ['hotel' => 'alpha', '--charges' => 'live']);
        DB::table('bookings')->update(['source' => 'grms']);
        $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1]])->assertJsonPath('result', 'success');
        $this->assertNull($this->charge());

        DB::table('bookings')->update(['source' => 'pms']);
        DB::table('pms_room_map')->where('room_id', $this->rooms[101]->id)->delete();
        $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1]])->assertJsonPath('result', 'success');
        $this->assertNull($this->charge());
        $this->assertCount(0, Http::recorded(fn ($request) => strpos($request->url(), 'pms.example.test') !== false));
    }

    public function test_in_shadow_the_charge_is_kept_and_never_sent()
    {
        Queue::fake();
        Artisan::call('pms:mode', ['hotel' => 'alpha', '--charges' => 'shadow']);
        $burger = $this->item($this->restaurant, 'Burger', 40);
        $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1]]);
        $this->send();

        $this->assertSame('shadow', $this->charge()->status);
        $this->assertCount(0, Http::recorded(fn ($request) => strpos($request->url(), 'pms.example.test') !== false));
    }

    public function test_a_charge_the_pms_refuses_is_not_repeated_and_the_reception_can_put_it_back()
    {
        Queue::fake();
        $burger = $this->item($this->restaurant, 'Burger', 40);
        $this->answer(Http::response(['status' => 'rejected', 'reason' => 'guest_checked_out'], 422));
        $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1]]);
        $this->send();

        $this->assertSame(['rejected', 'guest_checked_out'], [$this->charge()->status, $this->charge()->reason]);
        Carbon::setTestNow(now()->addDay());
        $this->send();
        $this->assertCount(1, Http::recorded(fn ($request) => strpos($request->url(), 'pms.example.test') !== false));

        $this->answer(Http::response(['status' => 'posted', 'folio_entry_id' => 'F-9'], 200));
        Artisan::call('pms:send', ['hotel' => 'alpha', '--retry' => true]);
        $this->assertSame(['posted', 'F-9'], [$this->charge()->status, $this->charge()->folio_entry_id]);
    }

    public function test_a_failure_that_may_pass_repeats_the_same_charge_id_and_posts_it_once()
    {
        Queue::fake();
        $burger = $this->item($this->restaurant, 'Burger', 40);
        $ids = [];
        $this->answer(function (Request $request) use (&$ids) {
          $ids[] = json_decode($request->body(), true)['charge_id'];
          return count($ids) < 3 ? Http::response('busy', 503) : Http::response(['status' => 'posted', 'folio_entry_id' => 'F-3'], 200);
        });
        $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1]]);

        $this->send();
        $this->assertSame([1, 'http_503'], [(int) $this->charge()->attempts, $this->charge()->reason]);
        $this->send();   // not yet
        $this->assertCount(1, $ids);
        Carbon::setTestNow(now()->addSeconds(11));
        $this->send();
        $this->assertSame(2, (int) $this->charge()->attempts);
        Carbon::setTestNow(now()->addSeconds(61));
        $this->send();

        $this->assertSame('posted', $this->charge()->status);
        $this->assertCount(3, $ids);
        $this->assertSame(1, count(array_unique($ids)));   // always the same charge id
    }

    public function test_the_charge_goes_to_the_review_after_the_last_delay()
    {
        Queue::fake();
        $burger = $this->item($this->restaurant, 'Burger', 40);
        $this->answer(Http::response('busy', 503));
        $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1]]);
        foreach ([10, 60, 300, 1800, 7200, 21600] as $seconds) {
          $this->send();
          Carbon::setTestNow(now()->addSeconds($seconds + 1));
        }
        $this->send();
        $this->assertSame(['review', 7], [$this->charge()->status, (int) $this->charge()->attempts]);
    }

    public function test_a_posted_charge_is_voided_when_the_order_is_cancelled_and_one_never_posted_just_stays_home()
    {
        Queue::fake();
        $burger = $this->item($this->restaurant, 'Burger', 40);
        $first = $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1]])->json('order.id');
        $second = $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1]])->json('order.id');
        Tenant::runAs($this->hotel, function () use ($first) {
          PmsCharge::where('source_id', $first)->update(['status' => 'posted']);   // the first was posted
        });
        $deleted = [];
        $this->answer(function (Request $request) use (&$deleted) {
          if ($request->method() === 'DELETE') {
            $deleted[] = $request->url();
            return Http::response('', 200);
          }
          return Http::response(['status' => 'posted', 'folio_entry_id' => 'F'], 200);
        });

        Tenant::runAs($this->hotel, function () use ($first, $second) {
          app(PmsCharges::class)->orderCancelled($first);
          app(PmsCharges::class)->orderCancelled($second);
        });
        $this->send();

        $charges = Tenant::runAs($this->hotel, function () { return PmsCharge::orderBy('id')->get(); });
        $this->assertSame(['voided', 'cancelled'], $charges->pluck('status')->all());
        $this->assertSame(['https://pms.example.test/api/grms/v1/charges/'.$charges[0]->charge_id], $deleted);
    }

    public function test_the_guest_cancels_an_open_order_and_its_posted_charge_is_voided_at_the_pms()
    {
        Queue::fake();
        $burger = $this->item($this->restaurant, 'Burger', 40);
        $id = $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1]])->json('order.id');
        $this->send();
        $this->assertSame('posted', $this->charge()->status);
        $deleted = [];
        $this->answer(function (Request $request) use (&$deleted) {
          if ($request->method() === 'DELETE') {
            $deleted[] = $request->url();
            return Http::response(['status' => 'voided'], 200);
          }
          return Http::response(['status' => 'posted', 'folio_entry_id' => 'F-1'], 200);
        });

        $this->postJson('/api/facilitys/cancelRestOrder', ['order_id' => $id, 'my_token' => $this->roomToken], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success');
        $this->send();

        $this->assertSame(2, (int) Tenant::runAs($this->hotel, function () use ($id) { return \App\Models\Restaurantorder::find($id)->status; }));
        $this->assertCount(1, $deleted);
        $this->assertSame('voided', $this->charge()->status);
        // the same cancel again is fine
        $this->postJson('/api/facilitys/cancelRestOrder', ['order_id' => $id, 'my_token' => $this->roomToken], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success');
    }

    public function test_a_finished_order_and_the_order_of_another_room_can_not_be_cancelled()
    {
        Queue::fake();
        $burger = $this->item($this->restaurant, 'Burger', 40);
        $id = $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1]])->json('order.id');
        Tenant::runAs($this->hotel, function () use ($id) { $o = \App\Models\Restaurantorder::find($id); $o->status = 1; $o->save(); });
        $this->postJson('/api/facilitys/cancelRestOrder', ['order_id' => $id, 'my_token' => $this->roomToken], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'failed');

        $open = $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1]])->json('order.id');
        $otherToken = app(TokenService::class)->issueRoomToken($this->rooms[102])['token'];
        $this->postJson('/api/facilitys/cancelRestOrder', ['order_id' => $open, 'my_token' => $otherToken], ['X-Hotel' => 'alpha'])->assertStatus(403);
        $this->assertSame(0, (int) Tenant::runAs($this->hotel, function () use ($open) { return \App\Models\Restaurantorder::find($open)->status; }));
    }

    public function test_an_invoice_the_reception_adds_is_a_charge_with_the_department_of_its_kind()
    {
        Queue::fake();
        $this->makeStaff($this->hotel, 'T-reception', 1001, 'Reception');
        $booking = Tenant::runAs($this->hotel, function () { return Booking::where('source', 'pms')->first(); });
        $bodies = [];
        $this->answer(function (Request $request) use (&$bodies) {
          if ($request->method() === 'POST') {
            $bodies[] = json_decode($request->body(), true);
          }
          return Http::response(['status' => 'posted', 'folio_entry_id' => 'F-'.count($bodies)], 200);
        });

        foreach ([['Laundry', 'laundry', 35.5], ['Minibar', 'minibar', 12], ['Spa massage', 'other', 200]] as $i => [$type, $department, $total]) {
          $this->postJson('/api/facilitys/addOtherInvoice', [
            'room_id' => $this->rooms[101]->id, 'reservation_id' => $booking->id, 'invoice_number' => 700 + $i, 'invoice_type' => $type,
            'date' => '2026-10-24', 'total' => $total, 'my_token' => 'T-reception',
          ], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success');
        }
        $this->send();

        $this->assertCount(3, $bodies);
        $this->assertSame('laundry', $bodies[0]['department']);
        $this->assertSame(3550, $bodies[0]['total']['amount']);
        $this->assertSame('SAR', $bodies[0]['total']['currency']);
        $this->assertSame('minibar', $bodies[1]['items'][0]['category']);
        $this->assertSame('other', $bodies[2]['department']);
        $this->assertSame('9001', $bodies[0]['reservation_id']);
        $this->assertSame('0101', $bodies[0]['room']['code']);
    }

    public function test_a_cancelled_invoice_leaves_the_invoices_and_its_charge_is_voided_by_anybody_of_the_reception_only()
    {
        Queue::fake();
        $this->makeStaff($this->hotel, 'T-reception', 1001, 'Reception');
        $this->makeStaff($this->hotel, 'T-cleaner', 5001, 'Cleanup');
        $booking = Tenant::runAs($this->hotel, function () { return Booking::where('source', 'pms')->first(); });
        $deleted = [];
        $this->answer(function (Request $request) use (&$deleted) {
          if ($request->method() === 'DELETE') {
            $deleted[] = $request->url();
            return Http::response(['status' => 'voided'], 200);
          }
          return Http::response(['status' => 'posted', 'folio_entry_id' => 'F-1'], 200);
        });
        $add = function ($number, $total) use ($booking) {
          return $this->postJson('/api/facilitys/addOtherInvoice', [
            'room_id' => $this->rooms[101]->id, 'reservation_id' => $booking->id, 'invoice_number' => $number, 'invoice_type' => 'Laundry', 'date' => '2026-10-24', 'total' => $total, 'my_token' => 'T-reception',
          ], ['X-Hotel' => 'alpha'])->json('invoice.id');
        };
        $first = $add(701, 30);
        $second = $add(702, 20);
        $this->send();

        // the cleaner can not
        $this->postJson('/api/facilitys/cancelOtherInvoice', ['invoice_id' => $first, 'my_token' => 'T-cleaner'], ['X-Hotel' => 'alpha'])->assertStatus(403);
        // the reception can, with a reason
        $this->postJson('/api/facilitys/cancelOtherInvoice', ['invoice_id' => $first, 'reason' => 'entered by mistake', 'my_token' => 'T-reception'], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success');
        $this->send();

        $this->assertCount(1, $deleted);
        $row = DB::table('otherinvoices')->where('id', $first)->first();
        $this->assertSame(1, (int) $row->Cancelled);
        $this->assertSame('entered by mistake', $row->cancel_reason);
        // it is not on the invoices of the room any more, the other one is
        $list = $this->postJson('/api/facilitys/getOtherInvoices', ['room_number' => 101, 'reservation_id' => $booking->id, 'my_token' => 'T-reception'], ['X-Hotel' => 'alpha'])->json('invoices');
        $this->assertCount(1, $list);
        $this->assertSame($second, $list[0]['id']);
        // twice is fine, and a number that does not exist is refused
        $this->postJson('/api/facilitys/cancelOtherInvoice', ['invoice_id' => $first, 'my_token' => 'T-reception'], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success');
        $this->assertCount(1, $deleted);
        $this->postJson('/api/facilitys/cancelOtherInvoice', ['invoice_id' => 99999, 'my_token' => 'T-reception'], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'failed');
    }

    public function test_a_void_the_pms_does_not_know_is_done_and_a_void_that_fails_is_tried_again()
    {
        Queue::fake();
        $burger = $this->item($this->restaurant, 'Burger', 40);
        $id = $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1]])->json('order.id');
        Tenant::runAs($this->hotel, function () { PmsCharge::query()->update(['status' => 'posted']); });
        Tenant::runAs($this->hotel, function () use ($id) { app(PmsCharges::class)->orderCancelled($id); });

        $this->answer(Http::response('busy', 503));
        $this->send();
        $this->assertSame(['void_pending', 1], [$this->charge()->status, (int) $this->charge()->attempts]);

        $this->answer(Http::response('', 404));
        Carbon::setTestNow(now()->addSeconds(11));
        $this->send();
        $this->assertSame('voided', $this->charge()->status);
    }

    public function test_the_order_is_taken_even_when_the_charge_cannot_be_made()
    {
        Queue::fake();
        $burger = $this->item($this->restaurant, 'Burger', 40);
        // the charge cannot be made (any error): the order must not fail because of it
        app()->bind(PmsCharges::class, function () {
          return new class extends PmsCharges {
            public function orderPlaced(\App\Models\Restaurantorder $order): ?PmsCharge
            {
              throw new \RuntimeException('the PMS tables are not there');
            }
          };
        });
        $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1]])->assertJsonPath('result', 'success');
        $this->assertSame(1, DB::table('restaurantorders')->count());
    }
}
