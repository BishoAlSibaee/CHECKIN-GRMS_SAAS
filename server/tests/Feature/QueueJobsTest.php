<?php

namespace Tests\Feature;

use App\Exceptions\TransientFailure;
use App\Jobs\NotifyServiceUsers;
use App\Jobs\RoomCheckin;
use App\Jobs\RoomMessage;
use App\Jobs\SendGuestOtp;
use App\Jobs\SendGuestSms;
use App\Jobs\SendPush;
use App\Models\Booking;
use App\Models\HotelIntegration;
use App\Models\Room;
use App\Support\Tenant;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\FakesServiceAccount;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * What the guest does not have to wait for runs later in a queue worker: the SMS and the code with the password,
 * the push to the tablet of the room, the push to the staff.
 */
class QueueJobsTest extends TestCase
{
    use RefreshDatabase, MakesHotels, FakesServiceAccount;

    private $alpha;

    private $staff = [
      '1001' => ['id' => 1, 'projectId' => 1, 'name' => 'A', 'jobNumber' => 1001, 'department' => 'Service', 'mobile' => '1', 'token' => 'tok-service', 'control' => 'all', 'logedin' => 1],
      '1002' => ['id' => 2, 'projectId' => 1, 'name' => 'B', 'jobNumber' => 1002, 'department' => 'Cleanup', 'mobile' => '2', 'token' => 'tok-cleanup', 'control' => 'all', 'logedin' => 1],
      '1003' => ['id' => 3, 'projectId' => 1, 'name' => 'C', 'jobNumber' => 1003, 'department' => 'Laundry', 'mobile' => '3', 'token' => 'tok-laundry', 'control' => 'all', 'logedin' => 1],
      '1004' => ['logedin' => 1],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->fakeServiceAccount();
        config([
          'services.sms.token' => 'GLOBAL-SMS-TOKEN',
          'services.sms.url' => 'https://sms.example.test/messages',
          'services.authentica.key' => 'GLOBAL-AUTH-KEY',
          'services.authentica.url' => 'https://otp.example.test/send',
        ]);
        $this->alpha = $this->makeHotel('alpha', ['name' => 'Alpha Palace']);
        $this->alpha->createDefaultSettings();
        $this->makeStaff($this->alpha, 'T-alpha', 1001, 'Reception');
    }

    protected function tearDown(): void
    {
        $this->removeServiceAccount();
        parent::tearDown();
    }

    // Google, Firebase, the SMS and the code services, each answering as when everything is fine
    private function fakeOutside(array $overrides = [])
    {
        // a second fake does not replace the first one, start again
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(function (Request $request) use ($overrides) {
          $url = $request->url();
          foreach ($overrides as $part => $response) {
            if (strpos($url, $part) !== false) {
              return $response;
            }
          }
          if (strpos($url, 'oauth2.googleapis.com') !== false) {
            return Http::response(['access_token' => 'ACCESS', 'expires_in' => 3600]);
          }
          if (strpos($url, 'fcm.googleapis.com') !== false) {
            return Http::response(['name' => 'projects/demo-project/messages/1']);
          }
          if (strpos($url, '/token.json') !== false) {
            return Http::response('"device-1"');
          }
          if (strpos($url, '/ServiceUsers.json') !== false) {
            return Http::response($this->staff);
          }
          return Http::response(['ok' => true]);
        });
    }

    private function sentTo(string $part): array
    {
        return Http::recorded()->map(fn ($pair) => $pair[0])->filter(fn (Request $r) => strpos($r->url(), $part) !== false)->values()->all();
    }

    private function booking(): array
    {
        $room = $this->makeRoom($this->alpha, 101);
        DB::table('rooms')->where('id', $room->id)->update(['WelcomeMessage' => 'Hello *G welcome']);
        $client = $this->makeClient($this->alpha, '0500000001');
        $booking = Tenant::runAs($this->alpha, function () use ($client) {
          $b = new Booking();
          foreach ([
            'RoomNumber' => 101, 'ClientId' => $client->id, 'Status' => 1, 'RoomOrSuite' => 1, 'MultiRooms' => 0, 'AddRoomNumber' => '0', 'AddRoomId' => '0',
            'StartDate' => '2026-12-01', 'Nights' => 1, 'EndDate' => '2026-12-02', 'BuildingNo' => 1, 'Floor' => 1, 'ClientFirstName' => 'Ali',
            'ClientLastName' => 'Omar', 'IdType' => 'ID', 'IdNumber' => '1', 'Email' => '', 'Rating' => 0, 'password' => 'x',
          ] as $column => $value) {
            $b->$column = $value;
          }
          $b->save();
          return $b;
        });
        return [$room, $booking];
    }

    // ------------------------------------------------------------------ the request does not wait

    public function test_a_reservation_leaves_the_sms_the_code_and_the_pushes_to_the_queue()
    {
        $this->fakeOutside();
        Queue::fake();
        DB::table('projectsvariables')->update(['GuestApp' => 1]);
        $room = $this->makeRoom($this->alpha, 101);
        $client = $this->makeClient($this->alpha, '0500000001');

        $response = $this->postJson('/api/reservations/addRoomReservation', [
          'room_id' => $room->id, 'first_name' => 'Ali', 'last_name' => 'Omar', 'mobile' => '0500000001', 'id_type' => 'ID', 'id_number' => '123',
          'start_date' => date('Y-m-d'), 'nights' => 2, 'multi_rooms' => 0, 'add_rooms_ids' => 0, 'client_id' => $client->id, 'guest_control' => 1, 'my_token' => 'T-alpha',
        ], ['X-Hotel' => 'alpha']);

        $response->assertJsonPath('result', 'success');
        $this->assertSame(['queued' => true], $response->json('sms'));
        $this->assertSame(['queued' => true], $response->json('wa'));
        Queue::assertPushed(SendGuestSms::class, fn ($job) => $job->mobile === '0500000001' && preg_match('/^\d{6}$/', $job->password) === 1 && $job->hotelId === $this->alpha->id);
        Queue::assertPushed(SendGuestOtp::class, fn ($job) => $job->mobile === '0500000001' && preg_match('/^\d{6}$/', $job->otp) === 1);
        Queue::assertPushed(RoomMessage::class);
        Queue::assertPushed(RoomCheckin::class);
        // nothing outside was called while the guest waited, except the one write to Firebase
        $this->assertCount(0, $this->sentTo('sms.example.test'));
        $this->assertCount(0, $this->sentTo('otp.example.test'));
        $this->assertCount(0, $this->sentTo('fcm.googleapis.com'));
    }

    public function test_the_service_orders_are_pushed_to_the_staff_by_the_queue()
    {
        $this->fakeOutside();
        Queue::fake();
        $room = $this->makeRoom($this->alpha, 101);

        $result = Tenant::runAs($this->alpha, fn () => app(\App\Http\Controllers\Reservations::class)->sendNotificationToServiceUsers('Cleanup', Room::find($room->id)));

        $this->assertSame(['queued' => true], $result);
        Queue::assertPushed(NotifyServiceUsers::class, fn ($job) => $job->order === 'Cleanup' && $job->roomId === $room->id && $job->cancelled === false);
        $this->assertCount(0, $this->sentTo('test-database'));
    }

    // ------------------------------------------------------------------ the worker does the work as the hotel

    public function test_a_real_worker_sends_the_sms_with_the_account_of_the_hotel_and_the_job_is_stored_encrypted()
    {
        config(['queue.default' => 'database']);
        $this->fakeOutside();
        $integration = new HotelIntegration(['sms_token' => 'ALPHA-TOKEN', 'sms_sender' => 'ALPHA', 'sms_url' => 'https://alpha-sms.example.test/send']);
        $integration->hotel_id = $this->alpha->id;
        $integration->save();

        // made while a request of the hotel is running, the worker runs later with no hotel at all
        Tenant::runAs($this->alpha, fn () => SendGuestSms::dispatch('0500000001', '987654'));

        $stored = DB::table('jobs')->value('payload');
        $this->assertNotEmpty($stored);
        $this->assertStringNotContainsString('987654', $stored, 'the password must not be readable in the queue');
        $this->assertStringNotContainsString('0500000001', $stored);
        $this->assertCount(0, $this->sentTo('alpha-sms.example.test'));
        $this->assertFalse(Tenant::check());

        Artisan::call('queue:work', ['--once' => true, '--stop-when-empty' => true]);

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(0, DB::table('failed_jobs')->count());
        $sent = $this->sentTo('alpha-sms.example.test');
        $this->assertCount(1, $sent);
        $this->assertTrue($sent[0]->hasHeader('Authorization', 'Bearer ALPHA-TOKEN'));
        $this->assertSame('Welcome to Alpha Palace your password is 987654', $sent[0]['body']);
    }

    public function test_the_jobs_with_a_password_are_encrypted_and_every_job_is_tried_again()
    {
        $this->assertInstanceOf(ShouldBeEncrypted::class, new SendGuestSms('0500', '123456'));
        $this->assertInstanceOf(ShouldBeEncrypted::class, new SendGuestOtp('123456', '0500'));
        foreach ([new SendGuestSms('0500', '1'), new SendGuestOtp('1', '0500'), new SendPush('t'), new RoomMessage(1, 1, 't'), new RoomCheckin(1), new NotifyServiceUsers('Cleanup', 1)] as $job) {
          $this->assertSame(3, $job->tries, get_class($job));
          $this->assertSame([10, 60, 300], $job->backoff());
          $this->assertLessThan(config('queue.connections.redis.retry_after'), $job->timeout, get_class($job));
        }
    }

    public function test_a_job_made_in_a_transaction_that_is_rolled_back_is_never_queued()
    {
        // the sync queue runs a job at once whatever happens, the real queues wait for the commit
        config(['queue.default' => 'database']);

        DB::beginTransaction();
        Tenant::runAs($this->alpha, fn () => SendGuestSms::dispatch('0500000001', '111111')->afterCommit());
        DB::rollBack();
        $this->assertSame(0, DB::table('jobs')->count(), 'a rolled back reservation sends nothing');

        DB::beginTransaction();
        Tenant::runAs($this->alpha, fn () => SendGuestSms::dispatch('0500000001', '222222')->afterCommit());
        $this->assertSame(0, DB::table('jobs')->count(), 'nothing is queued before the commit');
        DB::rollBack();
        // that it is queued once the transaction really commits is checked in QueueAfterCommitTest,
        // a test here runs inside a transaction of its own that is never committed
    }

    // ------------------------------------------------------------------ the sms and the code

    public function test_the_sms_job_asks_for_another_try_when_the_provider_is_down_but_not_when_there_is_nothing_to_send()
    {
        $job = Tenant::runAs($this->alpha, fn () => new SendGuestSms('0500000001', '123456'));

        $this->fakeOutside(['sms.example.test' => Http::response([], 503)]);
        try {
          $job->handle();
          $this->fail('a busy provider must make the job fail so that it is tried again');
        }
        catch (TransientFailure $e) {
          $this->assertStringContainsString('503', $e->getMessage());
        }

        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(function () { throw new ConnectionException('offline'); });
        $this->expectException(TransientFailure::class);
        $job->handle();
    }

    public function test_a_refused_sms_is_not_repeated_and_no_account_or_a_switched_off_sms_sends_nothing()
    {
        $job = Tenant::runAs($this->alpha, fn () => new SendGuestSms('0500000001', '123456'));
        $this->fakeOutside(['sms.example.test' => Http::response(['error' => 'bad number'], 400)]);
        $job->handle();                                   // a 4xx answer is final, no exception
        $this->assertCount(1, $this->sentTo('sms.example.test'));

        $integration = new HotelIntegration(['sms_enabled' => false]);
        $integration->hotel_id = $this->alpha->id;
        $integration->save();
        $job->handle();                                   // SMS is switched off for the hotel
        $this->assertCount(1, $this->sentTo('sms.example.test'));

        config(['services.sms.token' => null]);
        $integration->update(['sms_enabled' => true]);
        $job->handle();                                   // no account at all
        $this->assertCount(1, $this->sentTo('sms.example.test'));
    }

    public function test_the_code_job_sends_the_code_and_tries_again_when_the_service_is_down()
    {
        $this->fakeOutside();
        $job = Tenant::runAs($this->alpha, fn () => new SendGuestOtp('445566', '0912345678'));

        $job->handle();

        $sent = $this->sentTo('otp.example.test');
        $this->assertCount(1, $sent);
        $this->assertSame('+963912345678', $sent[0]['phone']);
        $this->assertSame('445566', $sent[0]['otp']);

        $this->fakeOutside(['otp.example.test' => Http::response([], 500)]);
        $this->expectException(TransientFailure::class);
        $job->handle();
    }

    // ------------------------------------------------------------------ the pushes

    public function test_the_room_message_is_pushed_to_the_tablet_with_the_name_of_the_guest()
    {
        $this->fakeOutside();
        [$room, $booking] = $this->booking();
        $job = Tenant::runAs($this->alpha, fn () => new RoomMessage($room->id, $booking->id, 'message'));

        $job->handle();

        $push = $this->sentTo('fcm.googleapis.com');
        $this->assertCount(1, $push);
        $this->assertSame('device-1', $push[0]['message']['token']);
        $this->assertSame(['message' => 'Hello Ali Omar welcome', 'title' => 'message'], $push[0]['message']['data']);
        $this->assertSame('HIGH', $push[0]['message']['android']['priority']);
    }

    public function test_the_checkin_is_pushed_and_the_token_of_the_room_is_asked_once_for_both_jobs()
    {
        $this->fakeOutside();
        [$room, $booking] = $this->booking();

        Tenant::runAs($this->alpha, fn () => (new RoomMessage($room->id, $booking->id, 'message'))->handle());
        Tenant::runAs($this->alpha, fn () => (new RoomCheckin($room->id))->handle());

        $push = $this->sentTo('fcm.googleapis.com');
        $this->assertCount(2, $push);
        $this->assertSame(['title' => 'checkin', 'room' => '101'], $push[1]['message']['data']);
        $this->assertCount(1, $this->sentTo('/token.json'));
    }

    public function test_a_room_without_a_tablet_is_skipped_and_a_firebase_that_is_down_makes_the_job_try_again()
    {
        [$room, $booking] = $this->booking();

        $this->fakeOutside(['/token.json' => Http::response('null')]);
        Tenant::runAs($this->alpha, fn () => (new RoomCheckin($room->id))->handle());
        $this->assertCount(0, $this->sentTo('fcm.googleapis.com'));

        $this->fakeOutside(['/token.json' => Http::response(['error' => 'down'], 503)]);
        $this->expectException(\Exception::class);
        Tenant::runAs($this->alpha, fn () => (new RoomCheckin($room->id))->handle());
    }

    public function test_a_push_to_a_device_that_is_gone_is_not_repeated_but_a_busy_google_is()
    {
        $job = Tenant::runAs($this->alpha, fn () => new SendPush('old-token', ['a' => '1']));

        $this->fakeOutside(['fcm.googleapis.com' => Http::response(['error' => ['status' => 'NOT_FOUND', 'details' => [['errorCode' => 'UNREGISTERED']]]], 404)]);
        $job->handle();                                   // final, no exception
        $this->assertCount(1, $this->sentTo('fcm.googleapis.com'));

        Cache::flush();
        $this->fakeOutside(['fcm.googleapis.com' => Http::response(['error' => ['status' => 'UNAVAILABLE']], 503)]);
        $this->expectException(TransientFailure::class);
        $job->handle();
    }

    // ------------------------------------------------------------------ the staff

    public function test_an_order_is_pushed_to_service_and_to_its_own_department_only()
    {
        $this->fakeOutside();
        $room = $this->makeRoom($this->alpha, 101);
        Queue::fake();

        Tenant::runAs($this->alpha, fn () => (new NotifyServiceUsers('Cleanup', $room->id))->handle());

        // the Service department and the Cleanup department, not Laundry, and not the record that only says "logedin"
        Queue::assertPushed(SendPush::class, 2);
        Queue::assertPushed(SendPush::class, fn ($job) => $job->token === 'tok-service' && $job->notification === ['title' => '101 Cleanup', 'body' => 'New Cleanup order from room 101'] && $job->data === []);
        Queue::assertPushed(SendPush::class, fn ($job) => $job->token === 'tok-cleanup' && $job->notification === ['title' => '101 Cleanup', 'body' => 'New Cleanup Order From Room 101']);
        Queue::assertNotPushed(SendPush::class, fn ($job) => $job->token === 'tok-laundry');
    }

    public function test_a_cancelled_order_is_pushed_as_data_to_the_same_people()
    {
        $this->fakeOutside();
        $room = $this->makeRoom($this->alpha, 101);
        Queue::fake();

        Tenant::runAs($this->alpha, fn () => (new NotifyServiceUsers('Laundry', $room->id, true))->handle());

        Queue::assertPushed(SendPush::class, 2);
        Queue::assertPushed(SendPush::class, fn ($job) => $job->token === 'tok-laundry' && $job->notification === null
            && $job->data === ['message' => 'Laundry order cancelled from room 101', 'title' => '101 Laundry cancelled', 'RoomNumber' => 101]);
    }

    public function test_the_whole_chain_reaches_the_phones_of_the_staff()
    {
        $this->fakeOutside();
        $room = $this->makeRoom($this->alpha, 101);

        // the sync queue runs the jobs at once: the notifier makes the push jobs, they send to Firebase Cloud Messaging
        Tenant::runAs($this->alpha, fn () => (new NotifyServiceUsers('Cleanup', $room->id))->handle());

        $tokens = array_map(fn (Request $r) => $r['message']['token'], $this->sentTo('fcm.googleapis.com'));
        sort($tokens);
        $this->assertSame(['tok-cleanup', 'tok-service'], $tokens);
        $this->assertCount(1, $this->sentTo('/ServiceUsers.json'), 'the staff list is read once');
    }

    public function test_a_job_of_a_hotel_that_was_deleted_does_nothing()
    {
        $this->fakeOutside();
        $gone = $this->makeHotel('gone');
        $job = Tenant::runAs($gone, fn () => new SendGuestSms('0500000001', '123456'));
        DB::table('hotels')->where('id', $gone->id)->delete();

        $job->handle();

        $this->assertCount(0, $this->sentTo('sms.example.test'));
    }
}
