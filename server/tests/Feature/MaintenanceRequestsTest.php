<?php

namespace Tests\Feature;

use App\Models\MaintenanceRequest;
use App\Services\Totp;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/** The maintenance requests (docs/maintenance.md): the reception sends and cancels, the installers follow them through, every change is written. */
class MaintenanceRequestsTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $alpha;
    private $beta;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Http::fake();
        Storage::fake('local');
        config(['tokens.modes.staff' => 'enforce', 'services.firebase.database_url' => null]);
        $this->alpha = $this->makeHotel('alpha', ['name' => 'Alpha Palace']);
        $this->beta = $this->makeHotel('beta', ['name' => 'Beta Inn']);
        $this->makeRoom($this->alpha, 101);
        $this->makeStaff($this->alpha, 'reception-alpha', 1001, 'Reception');
        $this->makeStaff($this->alpha, 'housekeeping-alpha', 1002, 'Cleanup');
        $this->makeStaff($this->alpha, 'installer-alpha', 1003, 'Installer');
        $this->makeStaff($this->beta, 'reception-beta', 2001, 'Reception');
    }

    private function hotelCall(string $method, string $path, string $token, string $hotel = 'alpha', array $data = [])
    {
        return $this->json($method, '/api/maintenance/'.$path, $data, ['Authorization' => 'Bearer '.$token, 'X-Hotel' => $hotel]);
    }

    private function newRequest(array $extra = []): int
    {
        return $this->hotelCall('POST', 'create', 'reception-alpha', 'alpha', $extra + ['category' => 'hardware', 'description' => 'The lock of the door does not open', 'room_number' => 101])
          ->assertOk()->json('request.id');
    }

    // a platform installer with his session token; returns [token, id]
    private function installerSession(array $hotels): array
    {
        Artisan::call('admin:create', ['email' => 'owner@example.test', 'name' => 'Owner', '--password' => 'a-long-password-1']);
        $operator = $this->postJson('/api/admin/login', ['email' => 'owner@example.test', 'password' => 'a-long-password-1'])->json('token');
        $made = $this->json('POST', '/api/admin/installers', ['name' => 'Sami', 'username' => 'sami'], ['Authorization' => 'Bearer '.$operator])->assertOk();
        $this->json('POST', '/api/admin/installers/'.$made->json('installer.id').'/hotels', ['hotel_ids' => array_map(fn ($h) => $h->id, $hotels)], ['Authorization' => 'Bearer '.$operator])->assertOk();
        $first = $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => $made->json('password')])->assertStatus(401);
        $secret = $first->json('setup.secret');
        $session = $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => $made->json('password'), 'code' => Totp::code($secret, Totp::currentStep())])->assertOk();
        return [$session->json('token'), $made->json('installer.id')];
    }

    // a real 1x1 picture (the test machine may have no image library to draw one)
    private function picture(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
    }

    private function installerCall(string $method, string $path, string $token, array $data = [])
    {
        return $this->json($method, '/api/installer/'.$path, $data, ['Authorization' => 'Bearer '.$token]);
    }

    public function test_the_reception_sends_a_request_and_it_starts_under_study_with_its_first_history_line()
    {
        $id = $this->newRequest(['priority' => 'urgent']);

        $shown = $this->hotelCall('GET', 'show/'.$id, 'reception-alpha')->assertOk();
        $shown->assertJsonPath('request.status', 'under_study')->assertJsonPath('request.category', 'hardware')->assertJsonPath('request.priority', 'urgent')
          ->assertJsonPath('request.room_number', 101)->assertJsonPath('request.created_by', 'Staff');
        $this->assertSame('created', $shown->json('request.history.0.kind'));
        $this->assertSame('hotel_user', $shown->json('request.history.0.by_type'));
        $this->assertNotNull($shown->json('request.history.0.at'));
    }

    public function test_the_request_needs_a_description_and_a_known_category()
    {
        $this->hotelCall('POST', 'create', 'reception-alpha', 'alpha', ['category' => 'plumbing', 'description' => 'leak'])->assertStatus(422);
        $this->hotelCall('POST', 'create', 'reception-alpha', 'alpha', ['category' => 'software'])->assertStatus(422);
        // a fault of the whole hotel has no room
        $this->hotelCall('POST', 'create', 'reception-alpha', 'alpha', ['category' => 'software', 'description' => 'The Wi-Fi is down'])->assertOk()->assertJsonPath('request.room_number', null);
    }

    public function test_housekeeping_staff_have_no_door_to_the_requests()
    {
        $this->hotelCall('POST', 'create', 'housekeeping-alpha', 'alpha', ['category' => 'hardware', 'description' => 'broken lamp'])->assertStatus(403);
        $this->hotelCall('GET', 'list', 'housekeeping-alpha')->assertStatus(403);
    }

    public function test_the_team_follows_the_request_and_every_change_is_written_with_its_time()
    {
        $id = $this->newRequest();

        // to assign it a technician is needed
        $this->hotelCall('POST', 'update', 'installer-alpha', 'alpha', ['id' => $id, 'status' => 'assigned'])->assertStatus(422);
        $this->hotelCall('POST', 'update', 'installer-alpha', 'alpha', ['id' => $id, 'status' => 'assigned', 'technician' => 'Omar'])->assertOk()
          ->assertJsonPath('request.status', 'assigned')->assertJsonPath('request.technician', 'Omar');
        $this->hotelCall('POST', 'update', 'installer-alpha', 'alpha', ['id' => $id, 'status' => 'in_progress'])->assertOk();
        $this->hotelCall('POST', 'update', 'installer-alpha', 'alpha', ['id' => $id, 'status' => 'needs_parts', 'note' => 'a new motor is ordered'])->assertOk();
        $done = $this->hotelCall('POST', 'update', 'installer-alpha', 'alpha', ['id' => $id, 'status' => 'done'])->assertOk()->assertJsonPath('request.status', 'done');
        $this->assertNotNull($done->json('request.closed_at'));

        $history = $this->hotelCall('GET', 'show/'.$id, 'reception-alpha')->json('request.history');
        $this->assertSame(['created', 'technician', 'status', 'status', 'status', 'status'], array_column($history, 'kind'));
        $this->assertSame('a new motor is ordered', $history[4]['note']);
        $this->assertSame(['under_study', 'assigned'], [$history[2]['from'], $history[2]['to']]);
        $this->assertSame('installer', $history[2]['by_type']);
        foreach ($history as $line) {
          $this->assertNotNull($line['at']);
        }

        // a finished request is only opened again, and by the team
        $this->hotelCall('POST', 'update', 'installer-alpha', 'alpha', ['id' => $id, 'status' => 'in_progress'])->assertStatus(422);
        $this->hotelCall('POST', 'update', 'installer-alpha', 'alpha', ['id' => $id, 'status' => 'reopened'])->assertOk()->assertJsonPath('request.status', 'reopened')->assertJsonPath('request.closed_at', null);
    }

    public function test_the_reception_can_not_change_the_state_but_can_cancel_an_open_request()
    {
        $id = $this->newRequest();
        $this->hotelCall('POST', 'update', 'reception-alpha', 'alpha', ['id' => $id, 'status' => 'done'])->assertStatus(403);

        $this->hotelCall('POST', 'cancel', 'reception-alpha', 'alpha', ['id' => $id, 'note' => 'sent by mistake'])->assertOk()->assertJsonPath('request.status', 'cancelled');
        $this->hotelCall('POST', 'cancel', 'reception-alpha', 'alpha', ['id' => $id])->assertStatus(422);
        $this->hotelCall('POST', 'update', 'installer-alpha', 'alpha', ['id' => $id, 'status' => 'reopened'])->assertStatus(422);

        // a finished request can not be cancelled any more
        $other = $this->newRequest();
        $this->hotelCall('POST', 'update', 'installer-alpha', 'alpha', ['id' => $other, 'status' => 'done'])->assertOk();
        $this->hotelCall('POST', 'cancel', 'reception-alpha', 'alpha', ['id' => $other])->assertStatus(422);
    }

    public function test_the_list_shows_the_open_ones_by_default_and_a_hotel_never_sees_another()
    {
        $open = $this->newRequest();
        $closed = $this->newRequest();
        $this->hotelCall('POST', 'cancel', 'reception-alpha', 'alpha', ['id' => $closed])->assertOk();

        $this->assertSame([$open], array_column($this->hotelCall('GET', 'list', 'reception-alpha')->json('requests'), 'id'));
        $this->assertCount(2, $this->hotelCall('GET', 'list?status=all', 'reception-alpha')->json('requests'));
        $this->assertSame([$closed], array_column($this->hotelCall('GET', 'list?status=cancelled', 'reception-alpha')->json('requests'), 'id'));

        $this->assertSame([], $this->hotelCall('GET', 'list?status=all', 'reception-beta', 'beta')->json('requests'));
        $this->hotelCall('GET', 'show/'.$open, 'reception-beta', 'beta')->assertStatus(404);
        $this->hotelCall('POST', 'cancel', 'reception-beta', 'beta', ['id' => $open])->assertStatus(404);
        // the token of a hotel does not work in another
        $this->hotelCall('GET', 'list', 'reception-alpha', 'beta')->assertStatus(401);
    }

    public function test_photos_are_kept_for_the_request_and_limited()
    {
        $id = $this->newRequest();
        for ($i = 0; $i < 3; $i++) {
          $this->json('POST', '/api/maintenance/photo', ['id' => $id, 'photo' => $this->picture('fault'.$i.'.png')], ['Authorization' => 'Bearer reception-alpha', 'X-Hotel' => 'alpha'])->assertOk();
        }
        $this->json('POST', '/api/maintenance/photo', ['id' => $id, 'photo' => $this->picture('fault4.png')], ['Authorization' => 'Bearer reception-alpha', 'X-Hotel' => 'alpha'])->assertStatus(422);
        $this->json('POST', '/api/maintenance/photo', ['id' => $id, 'photo' => UploadedFile::fake()->create('virus.exe', 10)], ['Authorization' => 'Bearer reception-alpha', 'X-Hotel' => 'alpha'])->assertStatus(422);

        $photos = $this->hotelCall('GET', 'show/'.$id, 'reception-alpha')->json('request.photos');
        $this->assertCount(3, $photos);
        $this->hotelCall('GET', 'photo/'.$photos[0], 'installer-alpha')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->hotelCall('GET', 'photo/'.$photos[0], 'reception-beta', 'beta')->assertStatus(404);
    }

    public function test_a_platform_installer_sees_the_requests_of_his_hotels_only_and_works_on_them()
    {
        $mine = $this->newRequest();
        $this->hotelCall('POST', 'create', 'reception-beta', 'beta', ['category' => 'software', 'description' => 'The app does not start'])->assertOk();
        [$token, $installerId] = $this->installerSession([$this->alpha]);

        $list = $this->installerCall('GET', 'maintenance', $token)->assertOk()->json('requests');
        $this->assertSame([$mine], array_column($list, 'id'));
        $this->assertSame('Alpha Palace', $list[0]['hotel_name']);

        $this->installerCall('GET', 'maintenance/'.$this->alpha->id.'/'.$mine, $token)->assertOk()->assertJsonPath('request.id', $mine);
        $betaId = Tenant::runAs($this->beta, fn () => MaintenanceRequest::first()->id);
        $this->installerCall('GET', 'maintenance/'.$this->beta->id.'/'.$betaId, $token)->assertStatus(403);
        $this->installerCall('POST', 'maintenance/'.$this->beta->id.'/'.$betaId, $token, ['status' => 'done'])->assertStatus(403);

        $this->installerCall('POST', 'maintenance/'.$this->alpha->id.'/'.$mine, $token, ['status' => 'assigned', 'technician' => 'Sami'])->assertOk()->assertJsonPath('request.status', 'assigned');
        $history = $this->hotelCall('GET', 'show/'.$mine, 'reception-alpha')->json('request.history');
        $last = end($history);
        $this->assertSame(['status', 'installer', 'Sami'], [$last['kind'], $last['by_type'], $last['by']]);

        // no session, no list
        $this->json('GET', '/api/installer/maintenance')->assertStatus(401);
    }
}
