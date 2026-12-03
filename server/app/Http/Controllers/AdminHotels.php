<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\HotelIntegration;
use App\Models\HotelMetric;
use App\Models\PmsCharge;
use App\Models\PmsCredential;
use App\Models\PmsDifference;
use App\Models\PmsEvent;
use App\Models\PmsOutbox;
use App\Models\PmsRoomMap;
use App\Models\Projectsvariable;
use App\Models\PmsSetting;
use App\Models\PmsSuiteMap;
use App\Models\Room;
use App\Models\Suite;
use App\Facades\Firebase;
use App\Services\FirebaseDatabase;
use App\Http\Controllers\Concerns\ConfirmsOperator;
use App\Services\HotelProvisioner;
use App\Services\MetricsCollector;
use App\Services\Pms\PmsClient;
use App\Services\Pms\PmsReconciler;
use App\Services\Pms\PmsSync;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * The hotels as the operators see them (the administration dashboard): the list with the numbers of today and what needs attention, one hotel
 * with its history, adding a hotel, stopping it, the secret of its tablets, and its link with a PMS. Every change is written in admin_audit.
 */
class AdminHotels extends Controller
{
    use ConfirmsOperator;

    public function summary()
    {
        $hotels = $this->rows();
        $sum = function ($key) use ($hotels) { return array_sum(array_map(function ($h) use ($key) { return (int) ($h['today'][$key] ?? 0); }, $hotels)); };
        return [
          'result' => 'success',
          'hotels' => count($hotels),
          'active' => count(array_filter($hotels, function ($h) { return $h['active']; })),
          'linked_to_pms' => count(array_filter($hotels, function ($h) { return $h['pms']['linked']; })),
          'rooms_total' => $sum('rooms_total'),
          'rooms_occupied' => $sum('rooms_occupied'),
          'pms_review_open' => $sum('pms_review_open'),
          'needing_attention' => array_values(array_map(function ($h) { return ['id' => $h['id'], 'name' => $h['name'], 'attention' => $h['attention']]; }, array_filter($hotels, function ($h) { return count($h['attention']) > 0; }))),
          'error' => '',
        ];
    }

    public function index()
    {
        return ['result' => 'success', 'hotels' => $this->rows(), 'error' => ''];
    }

    public function show($id)
    {
        $hotel = Hotel::find($id);
        if ($hotel === null) {
          return response(['result' => 'failed', 'error' => 'no such hotel'], 404);
        }
        $row = $this->row($hotel, HotelMetric::where('hotel_id', $hotel->id)->orderByDesc('day')->first());
        $row['history'] = HotelMetric::where('hotel_id', $hotel->id)->where('day', '>=', Carbon::now()->subDays(29)->toDateString())->orderBy('day')->get();
        // what is set for the outside services, never the secrets
        $integration = HotelIntegration::where('hotel_id', $hotel->id)->first();
        $row['integrations'] = [
          'sms' => (bool) ($integration && $integration->sms_enabled && $integration->sms_token),
          'whatsapp_otp' => (bool) ($integration && $integration->otp_enabled && $integration->authentica_key),
          'door_locks' => (bool) ($integration && $integration->tuya_client_id),
          'smart_home_account' => (bool) ($integration && $integration->smart_user && $integration->smart_password),
          'lock_account' => (bool) ($integration && $integration->lock_user && $integration->lock_password),
        ];
        $row['enrolled'] = $hotel->enrollment_hash !== null;
        $row['guest_app'] = (bool) Tenant::runAs($hotel, function () { return optional(Projectsvariable::first())->GuestApp == 1; });
        return ['result' => 'success', 'hotel' => $row, 'error' => ''];
    }

    public function store(Request $request)
    {
        $result = app(HotelProvisioner::class)->create($request->only(['name', 'slug', 'domain', 'base_url', 'firebase_prefix', 'country', 'timezone']));
        if (isset($result['errors'])) {
          return response(['result' => 'failed', 'error' => $result['errors']], 422);
        }
        $hotel = $result['hotel'];
        app(MetricsCollector::class)->collect($hotel);
        // a new hotel sends the codes of the guest app from the start (the operator can stop it on the page of the hotel)
        $this->writeGuestApp($hotel, true);
        $this->audit($request, 'hotel.created', $hotel->id, $hotel->name);
        // the secrets are shown now and never again
        return ['result' => 'success', 'hotel' => ['id' => $hotel->id, 'name' => $hotel->name, 'slug' => $hotel->slug], 'project_password' => $result['project_password'], 'enrollment_secret' => $result['enrollment_secret'], 'error' => ''];
    }

    public function setActive(Request $request, $id)
    {
        $validator = Validator::make($request->all(), ['active' => 'required|boolean']);
        $hotel = Hotel::find($id);
        if ($hotel === null || $validator->fails()) {
          return response(['result' => 'failed', 'error' => $hotel === null ? 'no such hotel' : $validator->errors()], $hotel === null ? 404 : 422);
        }
        $hotel->update(['active' => (bool) $request->active]);
        $this->audit($request, $hotel->active ? 'hotel.started' : 'hotel.stopped', $hotel->id);
        return ['result' => 'success', 'active' => (bool) $hotel->active, 'error' => ''];
    }

    public function newEnrollmentSecret(Request $request, $id)
    {
        $hotel = Hotel::find($id);
        if ($hotel === null) {
          return response(['result' => 'failed', 'error' => 'no such hotel'], 404);
        }
        $secret = $hotel->newEnrollmentSecret();
        $this->audit($request, 'hotel.enrollment_secret', $hotel->id);
        return ['result' => 'success', 'enrollment_secret' => $secret, 'error' => ''];
    }

    // The accounts of the outside services of a hotel (SMS, WhatsApp codes, door locks, the smart home cloud). The secrets are written here and never shown again:
    // a field that is left out stays as it is, an empty one is cleared.
    public function setIntegrations(Request $request, $id)
    {
        $hotel = Hotel::find($id);
        $text = 'nullable|string|max:300';
        $validator = Validator::make($request->all(), [
          'sms_enabled' => 'nullable|boolean', 'otp_enabled' => 'nullable|boolean',
          'sms_url' => 'nullable|url|max:255', 'sms_sender' => 'nullable|string|max:30', 'sms_token' => $text, 'sms_template' => 'nullable|string|max:1000',
          'tuya_client_id' => $text, 'tuya_client_secret' => $text, 'authentica_key' => $text,
          'smart_user' => $text, 'smart_password' => $text, 'lock_user' => $text, 'lock_password' => $text,
        ]);
        if ($hotel === null || $validator->fails()) {
          return response(['result' => 'failed', 'error' => $hotel === null ? 'no such hotel' : $validator->errors()], $hotel === null ? 404 : 422);
        }
        $fields = array_intersect_key($request->all(), array_flip((new HotelIntegration())->getFillable()));
        $integration = HotelIntegration::where('hotel_id', $hotel->id)->first() ?: (new HotelIntegration())->forceFill(['hotel_id' => $hotel->id]);
        foreach ($fields as $key => $value) {
          $integration->{$key} = $value === '' ? null : $value;
        }
        $integration->save();
        // what was changed is written down, never the values
        $this->audit($request, 'hotel.integrations', $hotel->id, implode(',', array_keys($fields)));
        return ['result' => 'success', 'changed' => array_keys($fields), 'error' => ''];
    }

    // The smart home account of a hotel: made at the Tuya cloud for an e-mail and saved in the hotel (the password is shown once; the Android apps log in with it).
    public function createSmartAccount(Request $request, $id)
    {
        $hotel = Hotel::find($id);
        $validator = Validator::make($request->all(), ['email' => 'required|email|max:190', 'password' => ['nullable', 'string', 'regex:/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,20}$/']]);
        if ($hotel === null || $validator->fails()) {
          return response(['result' => 'failed', 'error' => $hotel === null ? 'no such hotel' : $validator->errors()], $hotel === null ? 404 : 422);
        }
        $password = (string) $request->input('password');
        if ($password === '') {
          // letters and digits only, at least one of each (what Tuya accepts)
          $password = substr(str_shuffle(\Illuminate\Support\Str::random(10).'7Kd'), 0, 12);
        }
        $made = Tenant::runAs($hotel, function () use ($request, $password) {
          return app(\App\Services\TuyaService::class)->createAppAccount($request->email, $password);
        });
        if (!$made['ok']) {
          return response(['result' => 'failed', 'error' => $made['error']], 502);
        }
        $integration = HotelIntegration::where('hotel_id', $hotel->id)->first() ?: (new HotelIntegration())->forceFill(['hotel_id' => $hotel->id]);
        $integration->smart_user = $request->email;
        $integration->smart_password = $password;
        $integration->save();
        $this->audit($request, 'hotel.smart_account_made', $hotel->id, $request->email);
        return ['result' => 'success', 'email' => $request->email, 'password' => $password, 'error' => ''];
    }

    // ------------------------------------------------------------------ the link with a PMS

    public function pms($id)
    {
        $hotel = Hotel::find($id);
        if ($hotel === null) {
          return response(['result' => 'failed', 'error' => 'no such hotel'], 404);
        }
        return ['result' => 'success', 'pms' => $this->pmsOf($hotel), 'error' => ''];
    }

    public function setPms(Request $request, $id)
    {
        $hotel = Hotel::find($id);
        $in = 'in:'.implode(',', PmsSetting::MODES);
        $validator = Validator::make($request->all(), [
          'protocol' => 'nullable|in:'.implode(',', PmsSetting::PROTOCOLS),
          'pms_hotel_id' => 'nullable|string|max:40',
          'base_url' => 'nullable|url|max:255',
          'currency' => 'nullable|string|size:3',
          'prices_include_tax' => 'nullable|boolean',
          'reservations' => 'nullable|'.$in, 'stays' => 'nullable|'.$in, 'housekeeping' => 'nullable|'.$in, 'charges' => 'nullable|'.$in,
        ]);
        if ($hotel === null || $validator->fails()) {
          return response(['result' => 'failed', 'error' => $hotel === null ? 'no such hotel' : $validator->errors()], $hotel === null ? 404 : 422);
        }
        $changes = array_filter($request->only(['protocol', 'pms_hotel_id', 'currency', 'prices_include_tax', 'reservations', 'stays', 'housekeeping', 'charges']), function ($v) { return $v !== null; });
        if ($request->filled('base_url')) {
          $changes['pms_base_url'] = $request->base_url;
        }
        if (isset($changes['currency'])) {
          $changes['currency'] = strtoupper($changes['currency']);
        }
        Tenant::runAs($hotel, function () use ($changes, $hotel) {
          $setting = PmsSetting::first() ?: PmsSetting::create(['hotel_id' => $hotel->id]);
          $setting->update($changes);
        });
        $this->audit($request, 'pms.settings', $hotel->id, json_encode($changes));
        return ['result' => 'success', 'pms' => $this->pmsOf($hotel), 'error' => ''];
    }

    // The keys of the link, every way asks for the password of the operator:
    //   rotate  = new keys made here (both directions, shown once, the old ones stop at once)
    //   set     = keys that the other side (the PMS) made: key id and secret of each direction are typed here
    //   revoke  = stop the keys
    public function pmsCredentials(Request $request, $id)
    {
        $hotel = Hotel::find($id);
        $validator = Validator::make($request->all(), ['action' => 'required|in:rotate,revoke,set']);
        if ($hotel === null || $validator->fails()) {
          return response(['result' => 'failed', 'error' => $hotel === null ? 'no such hotel' : $validator->errors()], $hotel === null ? 404 : 422);
        }
        if (($refused = $this->confirmOperator($request)) !== null) {
          return $refused;
        }
        if ($request->action === 'revoke') {
          PmsCredential::where('hotel_id', $hotel->id)->update(['active' => false]);
          $this->audit($request, 'pms.credentials_revoked', $hotel->id);
          return ['result' => 'success', 'credentials' => [], 'error' => ''];
        }
        if ($request->action === 'set') {
          return $this->setPmsCredentials($request, $hotel);
        }
        $shown = [];
        foreach (['in', 'out'] as $direction) {
          [$credential, $secret] = PmsCredential::issue($hotel, $direction);
          $shown[$direction] = ['key_id' => $credential->key_id, 'secret' => $secret];
        }
        $this->audit($request, 'pms.credentials_rotated', $hotel->id);
        return ['result' => 'success', 'credentials' => $shown, 'error' => ''];
    }

    // keys made by the PMS: "in" = what the PMS signs with (GRMS checks it), "out" = what GRMS signs with when it calls the PMS.
    // The secret is kept encrypted and is never shown again.
    private function setPmsCredentials(Request $request, Hotel $hotel)
    {
        $rule = ['required', 'array'];
        $validator = Validator::make($request->all(), [
          'in' => $rule, 'out' => $rule,
          'in.key_id' => 'required|string|max:40', 'in.secret' => 'required|string|min:16|max:200',
          'out.key_id' => 'required|string|max:40', 'out.secret' => 'required|string|min:16|max:200',
        ]);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $given = ['in' => $request->input('in'), 'out' => $request->input('out')];
        $given['in']['key_id'] = trim($given['in']['key_id']);
        $given['out']['key_id'] = trim($given['out']['key_id']);
        if ($given['in']['key_id'] === $given['out']['key_id']) {
          return response(['result' => 'failed', 'error' => 'the two directions need two different key ids'], 422);
        }
        // a key id belongs to one hotel only: the hotel of an incoming message is found from it
        foreach ($given as $pair) {
          if (PmsCredential::where('key_id', $pair['key_id'])->where('hotel_id', '!=', $hotel->id)->exists()) {
            return response(['result' => 'failed', 'error' => 'the key id '.$pair['key_id'].' is already used by another hotel'], 422);
          }
        }
        DB::transaction(function () use ($hotel, $given) {
          PmsCredential::where('hotel_id', $hotel->id)->delete();
          foreach ($given as $direction => $pair) {
            PmsCredential::create(['hotel_id' => $hotel->id, 'direction' => $direction, 'key_id' => $pair['key_id'], 'secret' => trim($pair['secret']), 'active' => true, 'rotated_at' => now()]);
          }
        });
        $this->audit($request, 'pms.credentials_entered', $hotel->id, $given['in']['key_id'].' / '.$given['out']['key_id']);
        return ['result' => 'success', 'credentials' => [], 'pms' => $this->pmsOf($hotel), 'error' => ''];
    }

    // ------------------------------------------------------------------ the rooms of the PMS

    // the rooms of the hotel and the code each has at the PMS
    public function pmsRooms($id)
    {
        $hotel = Hotel::find($id);
        if ($hotel === null) {
          return response(['result' => 'failed', 'error' => 'no such hotel'], 404);
        }
        $rooms = Tenant::runAs($hotel, function () {
          $codes = PmsRoomMap::pluck('code', 'room_id');
          return Room::orderBy('RoomNumber')->get(['id', 'RoomNumber'])->map(function ($room) use ($codes) {
            return ['id' => $room->id, 'number' => (int) $room->RoomNumber, 'code' => $codes[$room->id] ?? null];
          })->values();
        });
        return ['result' => 'success', 'rooms' => $rooms, 'linked' => $rooms->whereNotNull('code')->count(), 'total' => $rooms->count(), 'error' => ''];
    }

    // every code of the PMS that matches the number of a room is linked to it (works in any mode: nothing else is brought in or sent)
    public function pmsLinkRooms(Request $request, $id)
    {
        $hotel = Hotel::find($id);
        if ($hotel === null) {
          return response(['result' => 'failed', 'error' => 'no such hotel'], 404);
        }
        try {
          $report = Tenant::runAs($hotel, function () {
            return app(PmsSync::class)->linkRooms();
          });
        } catch (\Throwable $e) {
          return response(['result' => 'failed', 'error' => $e->getMessage()], 502);
        }
        $this->audit($request, 'pms.rooms_linked', $hotel->id, $report['linked'].' linked, '.count($report['unmapped']).' left');
        return ['result' => 'success', 'report' => $report, 'error' => ''];
    }

    // one room by hand: a code of the PMS (an empty code removes the link)
    public function pmsSetRoomLink(Request $request, $id)
    {
        $hotel = Hotel::find($id);
        $validator = Validator::make($request->all(), ['room_id' => 'required|integer', 'code' => 'nullable|string|max:40']);
        if ($hotel === null || $validator->fails()) {
          return response(['result' => 'failed', 'error' => $hotel === null ? 'no such hotel' : $validator->errors()], $hotel === null ? 404 : 422);
        }
        $code = trim((string) $request->input('code', ''));
        $error = Tenant::runAs($hotel, function () use ($request, $code) {
          $room = Room::find($request->room_id);
          if ($room === null) {
            return 'no such room';
          }
          if ($code === '') {
            PmsRoomMap::where('room_id', $room->id)->delete();
            return null;
          }
          if (PmsRoomMap::where('code', $code)->where('room_id', '!=', $room->id)->exists()) {
            return 'the code '.$code.' is already linked to another room';
          }
          PmsRoomMap::where('room_id', $room->id)->delete();
          PmsRoomMap::create(['code' => $code, 'room_id' => $room->id]);
          return null;
        });
        if ($error !== null) {
          return response(['result' => 'failed', 'error' => $error], 422);
        }
        $this->audit($request, 'pms.room_link', $hotel->id, $request->room_id.' = '.($code === '' ? '(none)' : $code));
        return ['result' => 'success', 'error' => ''];
    }

    // ------------------------------------------------------------------ the guest app

    // the guest app of the hotel on or off: what sends the codes of the reservations to the guests (the switch of the reception does the same)
    public function setGuestApp(Request $request, $id)
    {
        $hotel = Hotel::find($id);
        $validator = Validator::make($request->all(), ['active' => 'required|boolean']);
        if ($hotel === null || $validator->fails()) {
          return response(['result' => 'failed', 'error' => $hotel === null ? 'no such hotel' : $validator->errors()], $hotel === null ? 404 : 422);
        }
        $active = $request->boolean('active');
        $written = $this->writeGuestApp($hotel, $active);
        $this->audit($request, $active ? 'hotel.guest_app_on' : 'hotel.guest_app_off', $hotel->id);
        return ['result' => 'success', 'active' => $active, 'database_updated' => $written, 'error' => ''];
    }

    // the setting of the hotel, and its copy in the database of the tablets (a hotel without that database yet keeps the setting)
    private function writeGuestApp(Hotel $hotel, bool $active): bool
    {
        Tenant::runAs($hotel, function () use ($active) {
          $settings = Projectsvariable::first();
          if ($settings !== null) {
            $settings->GuestApp = $active ? 1 : 0;
            $settings->save();
          }
        });
        try {
          return Firebase::retry(2, 100)->patch($this->hotelRoot($hotel).'/ProjectVariables.json', ['GuestApp' => $active ? 1 : 0])->successful();
        } catch (\Throwable $e) {
          return false;
        }
    }

    // ------------------------------------------------------------------ helpers

    private function rows(): array
    {
        $latest = [];
        foreach (HotelMetric::orderBy('day')->get() as $metric) {
          $latest[$metric->hotel_id] = $metric;   // the last day of each hotel wins
        }
        $rows = [];
        foreach (Hotel::orderBy('name')->get() as $hotel) {
          $rows[] = $this->row($hotel, $latest[$hotel->id] ?? null);
        }
        return $rows;
    }

    private function row(Hotel $hotel, ?HotelMetric $metric): array
    {
        $pms = $this->pmsOf($hotel);
        $today = $metric ? $metric->toArray() : null;
        return [
          'id' => $hotel->id, 'name' => $hotel->name, 'slug' => $hotel->slug, 'domain' => $hotel->domain, 'country' => $hotel->country,
          'timezone' => $hotel->timezone, 'active' => (bool) $hotel->active,
          'pms' => ['protocol' => $pms['protocol'], 'linked' => $pms['linked'], 'modes' => $pms['modes'], 'last_reconciled_on' => $pms['last_reconciled_on']],
          'today' => $today,
          'attention' => $this->attention($hotel, $metric, $pms),
        ];
    }

    // what the operator should look at first
    private function attention(Hotel $hotel, ?HotelMetric $metric, array $pms): array
    {
        $flags = [];
        if (!$hotel->active) {
          $flags[] = 'stopped';
        }
        if ($metric === null || $metric->collected_at === null || $metric->collected_at->lt(now()->subHours(3))) {
          $flags[] = 'numbers_old';
        }
        if ($metric !== null) {
          if ($metric->pms_review_open > 0) {
            $flags[] = 'pms_review';
          }
          if ($metric->pms_out_waiting > 20) {
            $flags[] = 'pms_backlog';
          }
          if ($metric->rooms_total > 0 && $metric->tablets_online * 2 < $metric->rooms_total) {
            $flags[] = 'tablets_offline';
          }
        }
        if ($pms['linked']) {
          $last = $pms['last_reconciled_on'];
          if ($last === null || Carbon::parse($last)->lt(now()->subDays(2)->startOfDay())) {
            $flags[] = 'not_compared';
          }
        }
        return $flags;
    }

    private function pmsOf(Hotel $hotel): array
    {
        return Tenant::runAs($hotel, function () use ($hotel) {
          $setting = PmsSetting::current();
          $credentials = PmsCredential::where('hotel_id', $hotel->id)->orderBy('direction')->get(['direction', 'key_id', 'active', 'rotated_at', 'last_used_at'])->toArray();
          return [
            'protocol' => $setting->protocol, 'linked' => $setting->isLinked(), 'pms_hotel_id' => $setting->pms_hotel_id, 'base_url' => $setting->pms_base_url,
            'currency' => $setting->currency ?: 'SAR', 'prices_include_tax' => (bool) ($setting->prices_include_tax ?? true),
            'modes' => ['reservations' => $setting->reservations, 'stays' => $setting->stays, 'housekeeping' => $setting->housekeeping, 'charges' => $setting->charges],
            'last_reconciled_on' => $setting->last_reconciled_on ? substr((string) $setting->last_reconciled_on, 0, 10) : null,
            'credentials' => $credentials,
            'health' => $this->pmsHealth(),
          ];
        });
    }

    // what the operator looks at first: what waits, what needs a person, when the last message went each way (the numbers of the day come from the collector; these are live)
    private function pmsHealth(): array
    {
        $lastIn = PmsEvent::max('received_at');
        $lastOut = PmsOutbox::max('sent_at');
        return [
          'out_waiting' => PmsOutbox::where('status', 'pending')->count() + PmsCharge::whereIn('status', ['pending', 'void_pending'])->count(),
          'out_in_review' => PmsOutbox::whereIn('status', ['rejected', 'review'])->count(),
          'charges_in_review' => PmsCharge::whereIn('status', ['rejected', 'review'])->count(),
          'in_refused' => PmsEvent::where('status', 'rejected')->count(),
          'differences_open' => PmsDifference::where('resolved', false)->count(),
          'last_received_at' => $lastIn ? (string) $lastIn : null,
          'last_sent_at' => $lastOut ? (string) $lastOut : null,
          'rooms_linked' => PmsRoomMap::count(),
          'rooms_total' => Room::count(),
          'suites_linked' => PmsSuiteMap::count(),
          'suites_total' => Suite::count(),
        ];
    }

    /**
     * What the operator runs from the dashboard: "sync" = the report of the first synchronisation (nothing is changed: the rooms and suites the PMS lists
     * and how they match), "sync_apply" = the synchronisation itself (it changes what the reservations flow allows: in `shadow` it is still only a report; it also
     * sends the state of every linked room to the PMS), "compare" = the comparison of today with the PMS now (the differences are written for the review of the hotel).
     */
    public function pmsCheck(Request $request, $id)
    {
        $hotel = Hotel::find($id);
        $validator = Validator::make($request->all(), ['action' => 'required|in:sync,sync_apply,compare']);
        if ($hotel === null || $validator->fails()) {
          return response(['result' => 'failed', 'error' => $hotel === null ? 'no such hotel' : $validator->errors()], $hotel === null ? 404 : 422);
        }
        try {
          $answer = Tenant::runAs($hotel, function () use ($request, $hotel) {
            $setting = PmsSetting::current();
            if ($request->action !== 'compare') {
              return ['report' => app(PmsSync::class)->run($request->action === 'sync', 60, false)];
            }
            $zone = $hotel->timezone ?: config('app.timezone');
            $day = Carbon::now($zone)->toDateString();
            $count = app(PmsReconciler::class)->compare($day, app(PmsClient::class)->get('reconcile', ['date' => $day]));
            $setting->update(['last_reconciled_on' => $day]);
            return ['day' => $day, 'differences' => $count];
          });
        } catch (\Throwable $e) {
          return response(['result' => 'failed', 'error' => $e->getMessage()], 502);
        }
        $this->audit($request, 'pms.checked', $hotel->id, $request->action);
        return ['result' => 'success', 'error' => ''] + $answer;
    }

    // The check-in mood of the rooms is run by the control device only in a hotel where ProjectVariables/CheckinRunner is 1 in its database (off when the key is missing).
    public function checkinRunner($id)
    {
        $hotel = Hotel::find($id);
        if ($hotel === null) {
          return response(['result' => 'failed', 'error' => 'no such hotel'], 404);
        }
        $answer = Firebase::retry(2, 100)->get($this->runnerUrl($hotel));
        if (!$answer->successful()) {
          return response(['result' => 'failed', 'error' => 'the database of the hotel does not answer'], 502);
        }
        return ['result' => 'success', 'enabled' => (string) $answer->json() === '1', 'error' => ''];
    }

    public function setCheckinRunner(Request $request, $id)
    {
        $validator = Validator::make($request->all(), ['enabled' => 'required|boolean']);
        $hotel = Hotel::find($id);
        if ($hotel === null || $validator->fails()) {
          return response(['result' => 'failed', 'error' => $hotel === null ? 'no such hotel' : $validator->errors()], $hotel === null ? 404 : 422);
        }
        $enabled = $request->boolean('enabled');
        $answer = Firebase::retry(3, 100)->patch($this->hotelRoot($hotel).'/ProjectVariables.json', ['CheckinRunner' => $enabled ? 1 : 0]);
        if (!$answer->successful()) {
          return response(['result' => 'failed', 'error' => 'the database of the hotel did not take it'], 502);
        }
        $this->audit($request, $enabled ? 'hotel.checkin_runner_on' : 'hotel.checkin_runner_off', $hotel->id);
        return ['result' => 'success', 'enabled' => $enabled, 'error' => ''];
    }

    private function hotelRoot(Hotel $hotel): string
    {
        return app(FirebaseDatabase::class)->url().'/'.$hotel->firebase_prefix;
    }

    private function runnerUrl(Hotel $hotel): string
    {
        return $this->hotelRoot($hotel).'/ProjectVariables/CheckinRunner.json';
    }

    private function audit(Request $request, string $action, ?int $hotelId = null, ?string $detail = null): void
    {
        $operator = $request->attributes->get('operator');
        DB::table('admin_audit')->insert([
          'operator_id' => $operator ? $operator->id : null, 'hotel_id' => $hotelId, 'action' => $action, 'detail' => $detail,
          'ip' => $request->ip(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
