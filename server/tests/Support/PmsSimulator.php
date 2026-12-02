<?php

namespace Tests\Support;

use App\Services\PmsSignature;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * A PMS that is not real (docs/pms-contract.md, section 11). It is what GRMS talks to in the tests of every driver:
 * it checks the signature of every request like a PMS must, remembers the events and the charges it was given (a repeat is a duplicate, the same
 * charge id is posted once), refuses a charge for a guest who left, and answers the comparison and the first synchronisation from the data it holds.
 * It can also fail on purpose: a status for the next requests, a connection that drops.
 */
class PmsSimulator
{
    public $host = 'pms.example.test';
    public $base = 'https://pms.example.test/api/grms/v1';

    // what GRMS must sign its requests with (the credential "out" of the hotel)
    public $keyId;
    public $secret;

    // what it holds
    public $events = [];        // event id => the event
    public $charges = [];       // charge id => ['body' => ..., 'folio_entry_id' => ...]
    public $voided = [];        // charge ids that were voided
    public $reservations = [];  // the reservations of the PMS: id => ['id', 'check_in_date', 'check_out_date', 'rooms' => [codes], 'in_house' => bool, 'version' => int, ... the full reservation]
    public $checkedOut = [];    // reservation ids that left
    public $rooms = [];         // [['code', 'number', ...]]
    public $revenueCodes = [];  // [['code', 'name']]
    public $suites = [];        // [['id', 'number', 'rooms' => [codes]]]
    public $postedCharges = []; // charge ids the PMS has in its folios (the comparison)
    public $roomStates = null;  // code => status (occupied | dirty | clean | out_of_order) the PMS gives in the comparison; null: it gives no `rooms`
    public $rejectEvents = [];  // event id => reason: answered `rejected`

    // failures on purpose
    public $failWith = null;    // an HTTP status for the next requests (null: none)
    public $dropConnection = false;
    public $failures = 0;       // how many requests it failed so far

    // the request log
    public $requests = [];

    public function __construct(string $keyId, string $secret)
    {
        $this->keyId = $keyId;
        $this->secret = $secret;
    }

    // the HTTP client of the test answers as this PMS
    public function plug(): self
    {
        Http::swap(new Factory());
        Http::fake([$this->host.'/*' => function (Request $request) { return $this->answer($request); }, '*' => Http::response(['ok' => true])]);
        return $this;
    }

    public function failNext(?int $status): void
    {
        $this->failWith = $status;
    }

    private function answer(Request $request)
    {
        $path = preg_replace('#^/api/grms/v1#', '', (string) parse_url($request->url(), PHP_URL_PATH));
        $this->requests[] = [$request->method(), $path];

        if ($this->dropConnection) {
          $this->failures++;
          throw new \Illuminate\Http\Client\ConnectionException('the connection dropped');
        }
        if ($this->failWith !== null) {
          $this->failures++;
          return Http::response('failing on purpose', $this->failWith);
        }
        if (!$this->signed($request)) {
          return Http::response(['status' => 'rejected', 'reason' => 'invalid_signature'], 401);
        }

        $method = $request->method();
        if ($method === 'POST' && $path === '/events') {
          return $this->receiveEvents($request);
        }
        if ($method === 'POST' && $path === '/charges') {
          return $this->postCharge($request);
        }
        if ($method === 'DELETE' && strpos($path, '/charges/') === 0) {
          return $this->voidCharge(substr($path, strlen('/charges/')));
        }
        if ($method === 'GET' && $path === '/reconcile') {
          return $this->reconcile($request);
        }
        if ($method === 'GET' && $path === '/snapshot') {
          return $this->snapshot($request);
        }
        return Http::response(['status' => 'rejected', 'reason' => 'unsupported'], 404);
    }

    // a PMS checks the key, the clock and the signature of every request
    private function signed(Request $request): bool
    {
        $key = $request->header('X-Key-Id')[0] ?? '';
        return $key === $this->keyId
          && PmsSignature::valid($this->secret, $request->header('X-Timestamp')[0] ?? '', $request->body(), $request->header('X-Signature')[0] ?? '');
    }

    private function receiveEvents(Request $request)
    {
        $results = [];
        foreach (json_decode($request->body(), true)['events'] ?? [] as $event) {
          if (isset($this->events[$event['id']])) {
            $results[] = ['id' => $event['id'], 'status' => 'duplicate'];
          } elseif (isset($this->rejectEvents[$event['id']])) {
            $results[] = ['id' => $event['id'], 'status' => 'rejected', 'reason' => $this->rejectEvents[$event['id']]];
          } else {
            $this->events[$event['id']] = $event;
            $results[] = ['id' => $event['id'], 'status' => 'accepted'];
          }
        }
        return Http::response(['results' => $results], 202);
    }

    private function postCharge(Request $request)
    {
        $body = json_decode($request->body(), true);
        // the same charge id is posted once: a repeat gets the first answer
        if (isset($this->charges[$body['charge_id']])) {
          return Http::response(['status' => 'posted', 'folio_entry_id' => $this->charges[$body['charge_id']]['folio_entry_id']], 200);
        }
        $reservation = (string) $body['reservation_id'];
        if (!isset($this->reservations[$reservation])) {
          return Http::response(['status' => 'rejected', 'reason' => 'reservation_not_found'], 422);
        }
        if (in_array($reservation, $this->checkedOut, true)) {
          return Http::response(['status' => 'rejected', 'reason' => 'guest_checked_out'], 422);
        }
        $total = 0;
        foreach ($body['items'] as $item) {
          if ($item['quantity'] < 1 || $item['unit_price']['amount'] < 0) {
            return Http::response(['status' => 'rejected', 'reason' => 'invalid_amount'], 422);
          }
          $total += $item['quantity'] * $item['unit_price']['amount'];
        }
        if ($total !== $body['total']['amount']) {
          return Http::response(['status' => 'rejected', 'reason' => 'invalid_amount'], 422);
        }
        $entry = 'F-'.(count($this->charges) + 1);
        $this->charges[$body['charge_id']] = ['body' => $body, 'folio_entry_id' => $entry];
        $this->postedCharges[$body['charge_id']] = ['charge_id' => $body['charge_id'], 'reservation_id' => $reservation, 'total' => $body['total']];
        return Http::response(['status' => 'posted', 'folio_entry_id' => $entry], 200);
      }

    private function voidCharge(string $chargeId)
    {
        if (!isset($this->charges[$chargeId])) {
          return Http::response('', 404);
        }
        $this->voided[] = $chargeId;
        unset($this->postedCharges[$chargeId]);
        return Http::response('', 200);
    }

    private function reconcile(Request $request)
    {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
        $day = $query['date'] ?? null;
        $list = [];
        foreach ($this->reservations as $r) {
          if ($r['check_in_date'] <= $day && $r['check_out_date'] > $day && !in_array((string) $r['id'], $this->checkedOut, true)) {
            $list[] = ['id' => (string) $r['id'], 'check_in_date' => $r['check_in_date'], 'check_out_date' => $r['check_out_date'], 'rooms' => $r['rooms']];
          }
        }
        $answer = ['date' => $day, 'reservations' => $list, 'charges' => array_values($this->postedCharges)];
        if ($this->roomStates !== null && $day === now()->setTimezone('Asia/Riyadh')->toDateString()) {
          $answer['rooms'] = array_map(function ($code, $status) { return ['code' => (string) $code, 'status' => $status]; }, array_keys($this->roomStates), array_values($this->roomStates));
        }
        return Http::response($answer, 200);
    }

    // two pages: the rooms and the codes come with the first
    private function snapshot(Request $request)
    {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
        $all = array_values($this->reservations);
        $cursor = isset($query['cursor']) ? (int) $query['cursor'] : 0;
        $page = array_slice($all, $cursor, 2);
        $next = $cursor + 2 < count($all) ? (string) ($cursor + 2) : null;
        $reservations = array_map(function ($r) {
          return $r + ['primary_guest' => ['id' => '1', 'first_name' => 'Guest', 'last_name' => 'Sim', 'mobile' => '+966500000001'], 'status' => 'confirmed'];
        }, $page);
        return Http::response([
          'rooms' => $cursor === 0 ? $this->rooms : [], 'suites' => $cursor === 0 ? $this->suites : [], 'revenue_codes' => $cursor === 0 ? $this->revenueCodes : [],
          'reservations' => $reservations, 'next_cursor' => $next,
        ], 200);
    }
}
