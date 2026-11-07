<?php

namespace App\Http\Controllers;

use App\Models\PmsCharge;
use App\Models\PmsDifference;
use App\Models\PmsEvent;
use App\Models\PmsOutbox;
use App\Models\PmsRoomMap;
use App\Models\Room;
use App\Jobs\SendPmsEvents;
use App\Services\Pms\PmsInbox;
use App\Models\PmsSetting;
use App\Services\Pms\PmsReconciler;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * What needs a person in the link with the PMS (docs/pms-contract.md, sections 4, 6 and 7): the events of the PMS that GRMS refused, what GRMS
 * could not send, the charges the PMS refused, the differences of the nightly comparison.
 */
class PmsReview extends Controller
{
    // the list for the reception (the Reservations menu)
    public function getPmsReview()
    {
        $setting = PmsSetting::current();
        return [
          'result' => 'success',
          'linked' => $setting->protocol === 'v1',
          'incoming' => PmsEvent::where('status', 'rejected')->orderByDesc('id')->limit(200)->get(['id', 'event_id', 'type', 'entity_id', 'reason', 'occurred_at', 'received_at']),
          'outgoing' => PmsOutbox::whereIn('status', ['rejected', 'review'])->orderByDesc('id')->limit(200)->get(['id', 'type', 'entity_id', 'status', 'reason', 'attempts', 'created_at']),
          'charges' => PmsCharge::whereIn('status', ['rejected', 'review'])->orderByDesc('id')->limit(200)->get(['id', 'charge_id', 'booking_id', 'department', 'status', 'reason', 'payload', 'created_at']),
          'differences' => PmsDifference::where('resolved', false)->orderByDesc('day')->limit(200)->get(),
          'error' => '',
        ];
    }

    /**
     * kind = event:     reapply (apply it again, after the manager mapped the room for example) | dismiss
     * kind = outbox:    retry | dismiss
     * kind = charge:    retry | manual (it was posted by hand at the PMS) | cancel | move (to another room: room_number)
     * kind = difference: resolve
     */
    public function reviewPmsItem(Request $request)
    {
        $validator = Validator::make($request->all(), [
          'kind' => 'required|in:event,outbox,charge,difference',
          'id' => 'required|numeric',
          'action' => 'required|string',
          'room_number' => 'nullable|numeric',
        ]);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $id = (int) $request->id;
        $action = $request->action;
        $done = function () { return ['result' => 'success', 'error' => '']; };
        $no = function ($why) { return ['result' => 'failed', 'error' => $why]; };

        switch ($request->kind) {
          case 'event':
            $event = PmsEvent::find($id);
            if ($event === null || $event->status !== 'rejected') {
              return $no('there is no refused event with this number');
            }
            if ($action === 'dismiss') {
              $event->update(['status' => 'dismissed']);
              return $done();
            }
            if ($action === 'reapply') {
              $payload = json_decode($event->payload, true);
              $payload['id'] = substr($event->event_id, 0, 40).'-again-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8));
              $payload['data']['reapply'] = true;
              $result = app(PmsInbox::class)->receive([$payload], PmsSetting::current())[0];
              if ($result['status'] === 'accepted') {
                $event->update(['status' => 'dismissed']);
                return $done();
              }
              // the new try is not another thing to review: the original stays on the list
              PmsEvent::where('event_id', $payload['id'])->update(['status' => 'dismissed']);
              return $no('it was refused again: '.($result['reason'] ?? $result['status']));
            }
            break;

          case 'outbox':
            $row = PmsOutbox::find($id);
            if ($row === null || !in_array($row->status, ['rejected', 'review'], true)) {
              return $no('there is no event that waits for a decision with this number');
            }
            if ($action === 'dismiss') {
              $row->update(['status' => 'dismissed']);
              return $done();
            }
            if ($action === 'retry') {
              $row->update(['status' => 'pending', 'attempts' => 0, 'next_attempt_at' => now(), 'reason' => null]);
              SendPmsEvents::dispatch()->afterCommit();
              return $done();
            }
            break;

          case 'charge':
            $charge = PmsCharge::find($id);
            if ($charge === null || !in_array($charge->status, ['rejected', 'review'], true)) {
              return $no('there is no charge that waits for a decision with this number');
            }
            if ($action === 'retry') {
              $charge->update(['status' => 'pending', 'attempts' => 0, 'next_attempt_at' => now(), 'reason' => null]);
              SendPmsEvents::dispatch()->afterCommit();
              return $done();
            }
            if ($action === 'manual') {
              $charge->update(['status' => 'manual', 'next_attempt_at' => null]);
              return $done();
            }
            if ($action === 'cancel') {
              $charge->update(['status' => 'cancelled', 'next_attempt_at' => null]);
              return $done();
            }
            if ($action === 'move') {
              $room = $request->filled('room_number') ? Room::where('RoomNumber', (int) $request->room_number)->first() : null;
              $code = $room ? PmsRoomMap::where('room_id', $room->id)->value('code') : null;
              if ($code === null) {
                return $no('the room is not known at the PMS');
              }
              $payload = json_decode($charge->payload, true);
              $payload['room'] = ['code' => (string) $code];
              $charge->update(['payload' => json_encode($payload), 'status' => 'pending', 'attempts' => 0, 'next_attempt_at' => now(), 'reason' => null]);
              SendPmsEvents::dispatch()->afterCommit();
              return $done();
            }
            break;

          default:
            $difference = PmsDifference::find($id);
            if ($difference === null) {
              return $no('there is no difference with this number');
            }
            if ($action === 'resolve') {
              $difference->update(['resolved' => true]);
              return $done();
            }
        }
        return $no('this action is not possible here');
    }

    // the PMS asks what GRMS has for a day (GET /api/pms/v1/reconcile?date=, signed): the same lists GRMS asks of the PMS
    public function reconcile(Request $request)
    {
        $validator = Validator::make($request->all(), ['date' => 'required|date_format:Y-m-d']);
        if ($validator->fails()) {
          return response()->json(['status' => 'rejected', 'reason' => 'invalid_value'], 422);
        }
        return response()->json(app(PmsReconciler::class)->ours($request->date));
    }
}
