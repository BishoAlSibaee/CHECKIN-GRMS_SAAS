<?php

namespace App\Services\Pms;

use App\Models\PmsEntityVersion;
use App\Models\PmsEvent;
use App\Models\PmsSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * The events a PMS sends (docs/pms-contract.md, sections 4 and 5). For each event, in order:
 *   - a bad envelope, an unknown type or another hotel is refused (rejected);
 *   - the same id again is a duplicate;
 *   - a flow in mode off is refused, in mode shadow the event is kept and nothing changes in the hotel;
 *   - a version that is not newer than the last one applied for that reservation / room / guest is stale;
 *   - otherwise a handler applies it; the version is kept only when it was accepted (also for an entity GRMS did not know).
 * An exception while applying an event is not an answer of "rejected": it is thrown, the request fails (5xx) and the PMS sends it again.
 */
class PmsInbox
{
    public function receive(array $events, PmsSetting $setting): array
    {
        $results = [];
        foreach ($events as $event) {
          $results[] = $this->one(is_array($event) ? $event : [], $setting);
        }
        return $results;
    }

    private function one(array $event, PmsSetting $setting): array
    {
        $id = isset($event['id']) && is_string($event['id']) ? $event['id'] : '';

        $invalid = $this->invalid($event);
        if ($invalid !== null) {
          return $this->answer($id, 'rejected', $invalid);
        }
        $type = $event['type'];
        $flow = config('pms.events')[$type] ?? null;
        if ($flow === null) {
          return $this->answer($id, 'rejected', 'unsupported_type');
        }
        if ($setting->pms_hotel_id !== null && (string) $event['hotel']['pms_id'] !== (string) $setting->pms_hotel_id) {
          return $this->answer($id, 'rejected', 'hotel_mismatch');
        }

        if (PmsEvent::where('event_id', $id)->exists()) {
          return $this->answer($id, 'duplicate');
        }

        [$entityType, $entityId] = $this->entity($event);
        if ($entityId === null) {
          return $this->answer($id, 'rejected', 'invalid_value');
        }

        $mode = $setting->mode($flow);
        if ($mode === 'off') {
          return $this->answer($id, 'rejected', 'flow_off');
        }
        if ($mode === 'shadow') {
          $this->keep($event, $entityType, $entityId, 'shadow', null);
          return $this->answer($id, 'accepted');
        }

        $known = PmsEntityVersion::where('entity_type', $entityType)->where('entity_id', $entityId)->first();
        // the first synchronisation and the new try of a refused event bring the version the PMS has: the same version is not stale for them
        $again = !empty($event['data']['sync']) || !empty($event['data']['reapply']);
        if ($known !== null && ($again ? (int) $event['version'] < (int) $known->version : (int) $event['version'] <= (int) $known->version)) {
          $this->keep($event, $entityType, $entityId, 'stale', null);
          return $this->answer($id, 'stale');
        }

        $handler = $this->handlerFor($type);
        if ($handler === null) {
          return $this->answer($id, 'rejected', 'unsupported_type');
        }

        // the event and its version are written together with what the handler did, or not at all
        return DB::transaction(function () use ($handler, $event, $entityType, $entityId, $id) {
          $outcome = PmsContext::applyingInbound(function () use ($handler, $event) {
            return $handler->apply($event);
          });
          if (($outcome['status'] ?? '') !== 'accepted') {
            $reason = $outcome['reason'] ?? 'rejected';
            $this->keep($event, $entityType, $entityId, 'rejected', $reason);
            return $this->answer($id, 'rejected', $reason);
          }
          $this->keep($event, $entityType, $entityId, 'accepted', null);
          PmsEntityVersion::updateOrCreate(['entity_type' => $entityType, 'entity_id' => $entityId], ['version' => (int) $event['version']]);
          return $this->answer($id, 'accepted');
        });
    }

    // the envelope of section 4; null when it is good
    private function invalid(array $event): ?string
    {
        $validator = Validator::make($event, [
          'id' => 'required|string|max:64',
          'type' => 'required|string|max:40',
          'version' => 'required|integer|min:0',
          'occurred_at' => 'required|date',
          'hotel.pms_id' => 'required',
          'data' => 'required|array',
        ]);
        return $validator->fails() ? 'invalid_value' : null;
    }

    // the thing the version belongs to: a reservation, a room or a guest
    private function entity(array $event): array
    {
        $data = $event['data'];
        if (in_array($event['type'], ['room.blocked', 'room.unblocked'], true)) {
          $code = $data['room']['code'] ?? null;
          return ['room', $code === null ? null : (string) $code];
        }
        if ($event['type'] === 'guest.updated') {
          $guest = $data['guest']['id'] ?? null;
          return ['guest', $guest === null ? null : (string) $guest];
        }
        $reservation = $data['reservation']['id'] ?? null;
        return ['reservation', $reservation === null ? null : (string) $reservation];
    }

    private function handlerFor(string $type): ?PmsEventHandler
    {
        foreach (config('pms.handlers') as $class) {
          $handler = app($class);
          if (in_array($type, $handler->types(), true)) {
            return $handler;
          }
        }
        return null;
    }

    private function keep(array $event, string $entityType, string $entityId, string $status, ?string $reason): void
    {
        PmsEvent::create([
          'event_id' => $event['id'], 'type' => $event['type'], 'entity_type' => $entityType, 'entity_id' => $entityId,
          'version' => (int) $event['version'], 'status' => $status, 'reason' => $reason,
          'payload' => json_encode($event), 'occurred_at' => Carbon::parse($event['occurred_at'])->setTimezone(config('app.timezone')), 'received_at' => now(),
        ]);
    }

    private function answer(string $id, string $status, ?string $reason = null): array
    {
        return array_filter(['id' => $id, 'status' => $status, 'reason' => $reason], function ($v) { return $v !== null; });
    }
}
