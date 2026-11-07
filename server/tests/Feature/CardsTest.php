<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The door cards go through Firebase to the program that encodes them (the "cards assistant").
 */
class CardsTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $node;
    private $assistantRuns = true;
    private $assistantResult = true;

    protected function setUp(): void
    {
        parent::setUp();
        $hotel = $this->makeHotel('alpha');
        $this->makeStaff($hotel, 'RECEPTION', 1001, 'Reception');
        $this->makeStaff($hotel, 'CLEANER', 1002, 'Cleanup');
        $this->node = ['card' => ['action' => 'none', 'room_number' => '', 'checkin_time' => '', 'checkout_time' => ''], 'action_result' => false, 'action_error' => ''];

        // Firebase with a cards assistant behind it: it does the action it is given and sets card/action back to none
        Http::fake(['test-database.firebaseio.com/*' => function (Request $request) {
          if ($request->method() === 'PATCH') {
            $data = $request->data();
            $this->node['card'] = array_merge($this->node['card'], $data);
            if (isset($data['action']) && $this->assistantRuns) {
              $this->node['card']['action'] = 'none';
              $this->node['action_result'] = $this->assistantResult;
              $this->node['action_error'] = $this->assistantResult ? '' : 'the card is not in the reader';
            }
            return Http::response($data, 200);
          }
          if (strpos($request->url(), 'CardIssuers.json') !== false) {
            return Http::response(['1' => $this->node, '2' => null], 200);
          }
          return Http::response($this->node, 200);
        }]);
    }

    private function send(string $verb, string $route, array $data = [], string $token = 'RECEPTION')
    {
        return $this->json($verb, '/api/reservations/'.$route, $data + ['my_token' => $token], ['X-Hotel' => 'alpha']);
    }

    public function test_the_assistants_of_the_hotel_are_listed()
    {
        $list = $this->send('GET', 'getCardIssuer')->assertOk()->json();

        $this->assertSame(['1'], array_map('strval', array_keys($list)));
    }

    public function test_a_card_is_issued_read_and_cancelled_by_the_assistant()
    {
        $this->send('POST', 'issueCard', ['number' => '1', 'room_number' => '101', 'checkin_time' => '2026-12-01 14:00', 'checkout_time' => '2026-12-02 12:00'])
             ->assertOk()->assertJsonPath('result', 'card issued');
        $this->assertSame('101', $this->node['card']['room_number']);

        $this->node['card']['room_number'] = '101';
        $this->send('GET', 'readCard', ['number' => '1'])->assertOk()->assertJsonPath('result', 'success')->assertJsonPath('card.room_number', '101');
        $this->send('POST', 'cancelCard', ['number' => '1'])->assertOk()->assertJsonPath('result', 'card cancelled');
    }

    public function test_the_answer_says_why_the_assistant_failed()
    {
        $this->assistantResult = false;
        $this->send('POST', 'cancelCard', ['number' => '1'])->assertStatus(400)->assertJsonPath('error', 'the card is not in the reader');
    }

    public function test_the_answer_says_so_when_no_assistant_is_running()
    {
        $this->assistantRuns = false;
        $this->send('POST', 'cancelCard', ['number' => '1'])->assertStatus(400)->assertJsonPath('error', 'please run cards assistant application on your machin');
    }

    public function test_a_wrong_number_is_refused_and_nothing_is_written_to_firebase()
    {
        $this->send('POST', 'cancelCard', ['number' => '../../Rooms'])->assertStatus(422);
        $this->send('POST', 'cancelCard')->assertStatus(422);
        $this->send('POST', 'issueCard', ['number' => '1'])->assertStatus(422);
        $this->assertCount(0, Http::recorded()->filter(fn ($pair) => $pair[0]->method() === 'PATCH'));
    }

    public function test_only_admin_and_reception_use_the_cards()
    {
        $this->send('POST', 'cancelCard', ['number' => '1'], 'CLEANER')->assertStatus(403);
        $this->send('GET', 'getCardIssuer', [], 'CLEANER')->assertStatus(403);
        $this->postJson('/api/reservations/cancelCard', ['number' => '1'], ['X-Hotel' => 'alpha'])->assertStatus(401);
    }

    public function test_a_hotel_without_assistants_gets_an_empty_list()
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['test-database.firebaseio.com/*' => Http::response(null, 200)]);

        $this->send('GET', 'getCardIssuer')->assertOk()->assertExactJson([]);
    }
}
