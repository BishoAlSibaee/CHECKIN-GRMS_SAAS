<?php

namespace Tests\Feature;

use App\Models\AssistantConversation;
use App\Models\AssistantMessage;
use App\Models\Booking;
use App\Models\Projectsvariable;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The assistant of the guest app: it is the hotel's choice, it works for the booking of the token only, the model decides but the server checks what it asks for,
 * and what it wants done in the room goes back to the app as actions.
 */
class GuestAssistantTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;

    private $devices = [
      ['key' => 'light1', 'label' => 'Main light', 'type' => 'switch'],
      ['key' => 'curtain', 'label' => 'Curtain', 'type' => 'curtain'],
      ['key' => 'ac', 'label' => 'Air conditioner', 'type' => 'ac'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['tokens.modes.guest' => 'enforce', 'tokens.modes.staff' => 'enforce', 'assistant.key' => 'test-key']);
        $this->hotel = $this->makeHotel('alpha');
        $this->hotel->createDefaultSettings();
        $this->makeStaff($this->hotel, 'STAFF-TOKEN', 1001, 'Reception');
        $this->makeStaff($this->hotel, 'ADMIN-TOKEN', 1002, 'Admin');
        $this->book($this->makeRoom($this->hotel, 101), '0500000001', '123456');
        $this->book($this->makeRoom($this->hotel, 102), '0500000002', '654321');
    }

    private function book($room, string $mobile, string $code): Booking
    {
        $client = $this->makeClient($this->hotel, $mobile);
        return Tenant::runAs($this->hotel, function () use ($room, $client, $mobile, $code) {
          $b = new Booking();
          foreach ([
            'RoomNumber' => $room->RoomNumber, 'ClientId' => $client->id, 'Status' => 1, 'RoomOrSuite' => 1, 'MultiRooms' => 0, 'AddRoomNumber' => '0', 'AddRoomId' => '0',
            'StartDate' => now()->subDay()->toDateString(), 'Nights' => 3, 'EndDate' => now()->addDays(2)->toDateString(), 'BuildingNo' => 1, 'Floor' => 1,
            'ClientFirstName' => 'Ali', 'ClientLastName' => 'Omar', 'IdType' => 'ID', 'IdNumber' => '1', 'Email' => '', 'Rating' => 0,
            'MobileNumber' => $mobile, 'password' => password_hash($code, PASSWORD_DEFAULT),
          ] as $column => $value) {
            $b->$column = $value;
          }
          $b->save();
          DB::table('rooms')->where('id', $room->id)->update(['ReservationNumber' => $b->id, 'roomStatus' => 2]);
          return $b;
        });
    }

    private function guest(string $mobile = '0500000001', string $code = '123456'): string
    {
        return $this->postJson('/api/reservations/login', ['mobile' => $mobile, 'password' => $code], ['X-Hotel' => 'alpha'])->json('token');
    }

    private function enable(array $more = [])
    {
        Tenant::runAs($this->hotel, function () use ($more) {
          $v = Projectsvariable::first();
          $v->AssistantActive = 1;
          foreach ($more as $column => $value) {
            $v->$column = $value;
          }
          $v->save();
        });
    }

    private function say(string $message, ?string $token = null, array $more = [])
    {
        return $this->postJson('/api/reservations/guestAssistant', ['message' => $message, 'devices' => $this->devices, 'my_token' => $token ?: $this->guest()] + $more, ['X-Hotel' => 'alpha']);
    }

    private function text(string $text, array $usage = []): array
    {
        return ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => $text]], 'usage' => $usage + ['input_tokens' => 100, 'output_tokens' => 10]];
    }

    private function tool(string $name, array $input, string $id = 'toolu_1'): array
    {
        return ['stop_reason' => 'tool_use', 'content' => [['type' => 'tool_use', 'id' => $id, 'name' => $name, 'input' => $input]], 'usage' => ['input_tokens' => 100, 'output_tokens' => 20]];
    }

    private function model(array ...$answers)
    {
        // a new client each time: the answers of the last call are not left in front of these
        Http::swap(new \Illuminate\Http\Client\Factory());
        $sequence = Http::sequence();
        foreach ($answers as $answer) {
          $sequence->push($answer);
        }
        Http::fake(['api.anthropic.com/*' => $sequence, '*' => Http::response([])]);
    }

    private function sent(int $index = 0): array
    {
        $asked = Http::recorded(function ($request) { return str_contains($request->url(), 'api.anthropic.com'); })->values();
        return $asked[$index][0]->data();
    }

    private function assertNothingAsked()
    {
        $this->assertCount(0, Http::recorded(function ($request) { return str_contains($request->url(), 'api.anthropic.com'); }));
    }

    private function actionOf(string $name, array $input)
    {
        $this->enable();
        $this->model($this->tool($name, $input), $this->text('done'));
        return $this->say('do it');
    }

    // ------------------------------------------------------------------ the hotel decides

    public function test_the_assistant_is_off_until_the_hotel_turns_it_on()
    {
        $this->model();
        $this->say('hello')->assertStatus(403)->assertJsonPath('code', 'disabled');
        $this->assertNothingAsked();
    }

    public function test_it_needs_the_key_of_the_server()
    {
        $this->enable();
        config(['assistant.key' => '']);
        $this->model();
        $this->say('hello')->assertStatus(503)->assertJsonPath('code', 'unavailable');
        $this->assertNothingAsked();
    }

    public function test_it_needs_the_login_of_a_guest()
    {
        $this->enable();
        $this->model();
        $this->postJson('/api/reservations/guestAssistant', ['message' => 'hello'], ['X-Hotel' => 'alpha'])->assertStatus(401);
        $this->postJson('/api/reservations/guestAssistant', ['message' => 'hello', 'my_token' => 'STAFF-TOKEN'], ['X-Hotel' => 'alpha'])->assertStatus(401);
        $this->assertNothingAsked();
    }

    public function test_the_hotel_can_set_it_up_and_see_the_use()
    {
        $this->postJson('/api/reservations/setAssistantSettings', ['active' => 1, 'info' => 'Gym 6-22', 'daily_limit' => 5, 'my_token' => 'STAFF-TOKEN'], ['X-Hotel' => 'alpha'])->assertStatus(403);
        $this->postJson('/api/reservations/setAssistantSettings', ['active' => 1, 'info' => 'Gym 6-22', 'daily_limit' => 5, 'my_token' => 'ADMIN-TOKEN'], ['X-Hotel' => 'alpha'])
          ->assertJsonPath('result', 'success')->assertJsonPath('active', 1)->assertJsonPath('info', 'Gym 6-22')->assertJsonPath('daily_limit', 5)->assertJsonPath('configured', true);
        $this->getJson('/api/reservations/getAssistantSettings?my_token=STAFF-TOKEN', ['X-Hotel' => 'alpha'])->assertJsonPath('info', 'Gym 6-22');
        // every app loads the project variables: the text of the hotel is not in them
        $variables = $this->getJson('/api/roomsManagement/getProjectVariables?my_token='.$this->guest(), ['X-Hotel' => 'alpha'])->assertOk();
        $this->assertSame(1, $variables->json('AssistantActive'));
        $this->assertArrayNotHasKey('AssistantInfo', $variables->json());

        $this->model($this->text('hi'));
        $this->say('hello')->assertOk();
        $day = $this->getJson('/api/reservations/getAssistantUsage?my_token=ADMIN-TOKEN', ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success')->json('days.0');
        $this->assertSame(1, $day['messages']);
        $this->assertSame(100, $day['input_tokens']);
        $this->assertSame(10, $day['output_tokens']);
    }

    public function test_the_guest_is_limited_each_day()
    {
        $this->enable(['AssistantDailyLimit' => 2]);
        $this->model($this->text('1'), $this->text('2'));
        $token = $this->guest();
        $this->say('a', $token)->assertOk();
        $this->say('b', $token)->assertOk();
        $this->say('c', $token)->assertStatus(429)->assertJsonPath('code', 'limit');
        // another guest has his own messages
        $this->model($this->text('3'));
        $this->say('a', $this->guest('0500000002', '654321'))->assertOk();
    }

    // ------------------------------------------------------------------ the answers

    public function test_it_answers_from_the_text_the_hotel_gave()
    {
        $this->enable(['AssistantInfo' => 'The gym is open from 6 to 22.']);
        $this->model($this->text('The gym is open from 6 to 22.'));
        $this->say('Is there a gym?')->assertOk()->assertJsonPath('reply', 'The gym is open from 6 to 22.')->assertJsonPath('actions', []);

        $sent = $this->sent();
        $this->assertStringContainsString('The gym is open from 6 to 22.', $sent['system'][0]['text']);
        $this->assertStringContainsString('Hotel alpha', $sent['system'][0]['text']);
        $this->assertStringContainsString('room 101', $sent['system'][1]['text']);
        $this->assertStringContainsString('key light1: Main light (switch)', $sent['system'][1]['text']);
        $this->assertSame('Is there a gym?', $sent['messages'][0]['content'][0]['text']);
        $this->assertNotEmpty($sent['tools']);
    }

    public function test_it_remembers_inside_a_conversation_and_not_between_guests()
    {
        $this->enable();
        $this->model($this->text('one'), $this->text('two'), $this->text('three'));
        $token = $this->guest();
        $this->say('first question', $token)->assertOk();
        $this->say('second question', $token)->assertOk();
        $this->assertCount(3, $this->sent(1)['messages'], 'the second request has the first question, its answer and the new question');

        $this->say('hello from the other room', $this->guest('0500000002', '654321'))->assertOk();
        $this->assertCount(1, $this->sent(2)['messages'], 'the other guest starts with nothing of the first one');
        $this->assertStringNotContainsString('first question', json_encode($this->sent(2)));
        $this->assertSame(2, AssistantConversation::allHotels()->count());
        $this->assertSame(1, AssistantConversation::allHotels()->where('room_number', 102)->count());
    }

    public function test_a_conversation_ends_when_the_guest_asks_or_when_it_was_idle_long()
    {
        $this->enable();
        $this->model($this->text('1'), $this->text('2'), $this->text('3'));
        $token = $this->guest();
        $first = $this->say('a', $token)->json('conversation_id');
        $this->assertSame($first, $this->say('b', $token)->json('conversation_id'));
        $new = $this->say('c', $token, ['new_conversation' => true]);
        $this->assertNotSame($first, $new->json('conversation_id'));
        $this->assertCount(1, $this->sent(2)['messages']);

        $this->model($this->text('4'));
        AssistantConversation::allHotels()->update(['last_at' => now()->subHours(3)]);
        $this->assertNotSame($new->json('conversation_id'), $this->say('d', $token)->json('conversation_id'));
    }

    public function test_the_tokens_of_each_answer_are_kept()
    {
        $this->enable();
        $this->model($this->text('ok', ['input_tokens' => 50, 'cache_creation_input_tokens' => 200, 'cache_read_input_tokens' => 0, 'output_tokens' => 7]));
        $this->say('hi')->assertOk();
        $row = AssistantMessage::allHotels()->where('role', 'assistant')->first();
        $this->assertSame([250, 7], [$row->input_tokens, $row->output_tokens]);
        $this->assertSame($this->hotel->id, $row->hotel_id);
    }

    public function test_when_the_model_is_not_reachable_the_guest_is_told_and_nothing_is_done()
    {
        $this->enable();
        Http::fake(['api.anthropic.com/*' => Http::response(['error' => 'overloaded'], 529), '*' => Http::response([])]);
        $this->say('hi')->assertStatus(503)->assertJsonPath('code', 'unavailable')->assertJsonMissing(['actions']);
    }

    public function test_the_message_is_checked()
    {
        $this->enable();
        $this->model();
        $this->say('')->assertStatus(422);
        $this->say(str_repeat('x', 501))->assertStatus(422);
        $this->assertNothingAsked();
    }

    // ------------------------------------------------------------------ what it asks for

    public function test_a_device_command_goes_to_the_app_and_the_model_gets_the_result()
    {
        $this->actionOf('control_device', ['device_key' => 'light1', 'action' => 'off'])->assertOk()->assertJsonPath('reply', 'done')
          ->assertJsonPath('actions.0', ['type' => 'device', 'device' => 'light1', 'device_type' => 'switch', 'action' => 'off', 'value' => null]);
        $result = $this->sent(1)['messages'][2]['content'][0];
        $this->assertSame('tool_result', $result['type']);
        $this->assertSame('toolu_1', $result['tool_use_id']);
        $this->assertArrayNotHasKey('is_error', $result);
    }

    public function test_the_temperature_of_the_air_conditioner()
    {
        $this->actionOf('control_device', ['device_key' => 'ac', 'action' => 'set_temperature', 'value' => 20])->assertOk()
          ->assertJsonPath('actions.0.value', 20)->assertJsonPath('actions.0.action', 'set_temperature');
    }

    public function test_what_the_room_can_not_do_is_refused_and_the_model_is_told_so()
    {
        foreach ([
          ['device_key' => 'ac', 'action' => 'set_temperature', 'value' => 5],
          ['device_key' => 'ac', 'action' => 'set_temperature', 'value' => 'hot'],
          ['device_key' => 'ac', 'action' => 'set_fan', 'value' => 'turbo'],
          ['device_key' => 'light1', 'action' => 'open'],
          ['device_key' => 'curtain', 'action' => 'on'],
          ['device_key' => 'door_lock', 'action' => 'open'],
          ['device_key' => 'light9', 'action' => 'on'],
        ] as $input) {
          $answer = $this->actionOf('control_device', $input)->assertOk();
          $this->assertSame([], $answer->json('actions'), json_encode($input));
          $this->assertTrue($this->sent(1)['messages'][2]['content'][0]['is_error'], json_encode($input));
        }
    }

    public function test_only_the_devices_the_app_listed_can_be_controlled()
    {
        $this->enable();
        $this->model($this->tool('control_device', ['device_key' => 'light1', 'action' => 'on']), $this->text('sorry'));
        $this->postJson('/api/reservations/guestAssistant', ['message' => 'light', 'my_token' => $this->guest()], ['X-Hotel' => 'alpha'])->assertOk()->assertJsonPath('actions', []);
    }

    public function test_services_of_the_room()
    {
        $this->actionOf('request_service', ['service' => 'cleanup'])->assertJsonPath('actions.0', ['type' => 'service', 'service' => 'cleanup']);
        $this->actionOf('request_service', ['service' => 'dnd_on'])->assertJsonPath('actions.0.service', 'dnd_on');
        $this->actionOf('request_service', ['service' => 'open_door'])->assertJsonPath('actions', []);
        $this->actionOf('request_room_service', ['items' => ['2 towels', '  slippers ', '']])->assertJsonPath('actions.0', ['type' => 'room_service', 'items' => ['2 towels', 'slippers']]);
        $this->actionOf('request_room_service', ['items' => []])->assertJsonPath('actions', []);
        $this->actionOf('open_the_door', [])->assertJsonPath('actions', []);
    }

    public function test_the_room_and_the_booking_are_the_ones_of_the_token_not_of_the_request()
    {
        $this->enable();
        $this->model($this->text('ok'));
        $token = $this->guest();
        // the guard of the token refuses another booking or room by name; a field it does not know is just ignored
        $this->say('hi', $token, ['booking_id' => 999])->assertStatus(403);
        $this->say('hi', $token, ['room_number' => 305])->assertStatus(403);
        $this->assertNothingAsked();
        $this->say('hi', $token, ['room' => 305, 'device_id' => 'x'])->assertStatus(403);
        $this->say('hi', $token, ['room' => 305])->assertOk();
        $conversation = AssistantConversation::allHotels()->first();
        $this->assertSame(101, (int) $conversation->room_number);
        $this->assertStringContainsString('room 101', $this->sent()['system'][1]['text']);
        $this->assertStringNotContainsString('305', json_encode($this->sent()));
        $this->assertSame(1, AssistantConversation::allHotels()->count());
    }

    // ------------------------------------------------------------------ food: only the cart, the guest confirms

    private function menu(): array
    {
        foreach ([1 => 'Restaurant', 3 => 'CoffeeShop'] as $id => $name) {
          \DB::table('facilitytypes')->insertOrIgnore(['id' => $id, 'Name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }
        return Tenant::runAs($this->hotel, function () {
          $r = new \App\Models\Facility(); $r->TypeId = 1; $r->TypeName = 'Restaurant'; $r->Name = 'Nakheel'; $r->Control = 0; $r->photo = ''; $r->save();
          $c = new \App\Models\Facility(); $c->TypeId = 3; $c->TypeName = 'CoffeeShop'; $c->Name = 'Cafe'; $c->Control = 0; $c->photo = ''; $c->save();
          $m = new \App\Models\Restaurantmenue(); $m->FacilityId = $r->id; $m->name = 'Main'; $m->arabicName = ''; $m->photo = ''; $m->save();
          $burger = new \App\Models\Restaurantitem(); $burger->facility_id = $r->id; $burger->restaurantmenue_id = $m->id; $burger->menu = 'Main'; $burger->name = 'Burger';
          $burger->desc = 'beef'; $burger->price = 40; $burger->descount = 25; $burger->photo = ''; $burger->save();
          $cm = new \App\Models\Coffeeshopmenue(); $cm->facility_id = $c->id; $cm->arabicName = ''; $cm->Name = 'Hot'; $cm->photo = ''; $cm->save();
          $tea = new \App\Models\Coffeeshopitem(); $tea->facility_id = $c->id; $tea->coffeeshopmenue_id = $cm->id; $tea->Menu = 'Hot'; $tea->Name = 'Tea';
          $tea->Desc = ''; $tea->Price = 8; $tea->Discount = 0; $tea->photo = ''; $tea->save();
          return ['burger' => 'r'.$burger->id, 'tea' => 'c'.$tea->id, 'restaurant' => $r->id];
        });
    }

    public function test_the_menu_is_given_to_the_model_with_the_price_after_the_discount()
    {
        $refs = $this->menu();
        $this->enable();
        $this->model($this->tool('get_menu', []), $this->text('We have a burger.'));
        $this->say('what can I eat?')->assertOk();
        $list = json_decode($this->sent(1)['messages'][2]['content'][0]['content'], true);
        $this->assertCount(2, $list);
        $this->assertSame(30.0, (float) $list[0]['price']);
        $this->assertSame($refs['burger'], $list[0]['ref']);
    }

    public function test_food_goes_to_the_cart_of_the_app_and_is_never_ordered_by_the_server()
    {
        $refs = $this->menu();
        $answer = $this->actionOf('add_to_cart', ['items' => [['ref' => $refs['burger'], 'quantity' => 2]]])->assertOk();
        $answer->assertJsonPath('actions.0.type', 'cart')->assertJsonPath('actions.0.facility_id', $refs['restaurant'])
          ->assertJsonPath('actions.0.items.0.name', 'Burger')->assertJsonPath('actions.0.items.0.quantity', 2);
        $this->assertSame(0, \DB::table('restaurantorders')->count());
    }

    public function test_one_cart_is_one_restaurant_and_unknown_items_are_refused()
    {
        $refs = $this->menu();
        $this->actionOf('add_to_cart', ['items' => [['ref' => $refs['burger'], 'quantity' => 1], ['ref' => $refs['tea'], 'quantity' => 1]]])->assertJsonCount(0, 'actions');
        $this->assertTrue($this->sent(1)['messages'][2]['content'][0]['is_error']);
        $this->actionOf('add_to_cart', ['items' => [['ref' => 'r99999', 'quantity' => 1]]])->assertJsonCount(0, 'actions');
        $this->actionOf('add_to_cart', ['items' => [['ref' => $refs['tea'], 'quantity' => 500]]])->assertJsonCount(0, 'actions');
    }

    public function test_a_tool_without_arguments_goes_back_to_the_model_as_an_object()
    {
        $this->menu();
        $this->enable();
        $this->model($this->tool('get_menu', []), $this->text('ok'), $this->text('again'));
        $token = $this->guest();
        $this->say('menu?', $token)->assertOk();
        $this->say('and?', $token)->assertOk();
        $this->assertStringContainsString('"input":{}', json_encode($this->sent(2)));
    }
}
