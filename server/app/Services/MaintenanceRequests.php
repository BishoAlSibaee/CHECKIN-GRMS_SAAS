<?php

namespace App\Services;

use App\Models\Hotel;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceRequestEvent;
use App\Models\MaintenanceRequestPhoto;
use App\Models\Room;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * The maintenance requests (docs/maintenance.md): a hotel employee reports a fault, the installers (the maintenance team) follow it through its states, and every
 * change is written with its date and time. The rules of who may do what live here; the controller only checks the request.
 *
 * $actor is ['type' => 'hotel_user'|'installer', 'name' => string, 'id' => ?int].
 */
class MaintenanceRequests
{
    public const MAX_PHOTOS = 3;

    // what the maintenance team may move a request to, from where it is now
    private const TEAM = [
      MaintenanceRequest::UNDER_STUDY => ['assigned', 'in_progress', 'needs_parts', 'done', 'cancelled'],
      MaintenanceRequest::ASSIGNED => ['under_study', 'in_progress', 'needs_parts', 'done', 'cancelled'],
      MaintenanceRequest::IN_PROGRESS => ['under_study', 'assigned', 'needs_parts', 'done', 'cancelled'],
      MaintenanceRequest::NEEDS_PARTS => ['under_study', 'assigned', 'in_progress', 'done', 'cancelled'],
      MaintenanceRequest::REOPENED => ['under_study', 'assigned', 'in_progress', 'needs_parts', 'done', 'cancelled'],
      MaintenanceRequest::DONE => ['reopened'],
      MaintenanceRequest::CANCELLED => [],
    ];

    public function create(array $data, array $actor): MaintenanceRequest
    {
        $room = null;
        if (!empty($data['room_number'])) {
          $room = Room::where('RoomNumber', (int) $data['room_number'])->first();
        }
        $request = DB::transaction(function () use ($data, $actor, $room) {
          $request = MaintenanceRequest::create([
            'room_id' => $room ? $room->id : null,
            'room_number' => $room ? $room->RoomNumber : null,
            'category' => $data['category'],
            'priority' => $data['priority'] ?? 'normal',
            'description' => $data['description'],
            'status' => MaintenanceRequest::UNDER_STUDY,
            'created_by_name' => $actor['name'],
            'created_by_employee_id' => $actor['id'],
          ]);
          $this->log($request, 'created', $actor, null, MaintenanceRequest::UNDER_STUDY);
          return $request;
        });
        $this->tell($request);
        return $request;
    }

    /**
     * The hotel employee cancels a request of his hotel while it is open. @return string|null the reason it was refused
     */
    public function cancelByHotel(MaintenanceRequest $request, array $actor, ?string $note): ?string
    {
        if (!$request->isOpen()) {
          return 'the request is '.$request->status.' and can not be cancelled';
        }
        $this->setStatus($request, MaintenanceRequest::CANCELLED, $actor, $note);
        return null;
    }

    /**
     * The maintenance team changes a request: status, technician, priority, and a note. @return string|null the reason it was refused
     */
    public function update(MaintenanceRequest $request, array $data, array $actor): ?string
    {
        $status = $data['status'] ?? null;
        $technician = array_key_exists('technician', $data) ? trim((string) $data['technician']) : null;

        if ($status !== null && $status !== $request->status) {
          if (!in_array($status, self::TEAM[$request->status] ?? [], true)) {
            return 'a request that is '.$request->status.' can not become '.$status;
          }
          if ($status === MaintenanceRequest::ASSIGNED && ($technician === null || $technician === '') && empty($request->technician)) {
            return 'the name of the technician is required to assign the request';
          }
        }
        if ($status === null && $technician === null && !isset($data['priority']) && empty($data['note'])) {
          return 'nothing to change';
        }

        DB::transaction(function () use ($request, $data, $actor, $status, $technician) {
          if ($technician !== null && $technician !== (string) $request->technician) {
            $this->log($request, 'technician', $actor, $request->technician, $technician === '' ? null : $technician);
            $request->technician = $technician === '' ? null : $technician;
          }
          if (isset($data['priority']) && $data['priority'] !== $request->priority) {
            $this->log($request, 'priority', $actor, $request->priority, $data['priority']);
            $request->priority = $data['priority'];
          }
          $request->save();
          if ($status !== null && $status !== $request->status) {
            $this->setStatus($request, $status, $actor, $data['note'] ?? null);
          }
          elseif (!empty($data['note'])) {
            $this->log($request, 'note', $actor, null, null, $data['note']);
          }
        });
        return null;
    }

    public function addPhoto(MaintenanceRequest $request, UploadedFile $file, array $actor): ?string
    {
        if ($request->photos()->count() >= self::MAX_PHOTOS) {
          return 'at most '.self::MAX_PHOTOS.' photos for a request';
        }
        $path = $file->store('maintenance/'.$request->hotel_id.'/'.$request->id, 'local');
        MaintenanceRequestPhoto::create(['request_id' => $request->id, 'path' => $path, 'mime' => $file->getMimeType(), 'size' => $file->getSize()]);
        $this->log($request, 'photo', $actor, null, null);
        return null;
    }

    public function photoContent(MaintenanceRequestPhoto $photo): ?string
    {
        return Storage::disk('local')->exists($photo->path) ? Storage::disk('local')->get($photo->path) : null;
    }

    public function present(MaintenanceRequest $request, bool $detail = false): array
    {
        $out = [
          'id' => $request->id,
          'hotel_id' => $request->hotel_id,
          'room_number' => $request->room_number,
          'category' => $request->category,
          'priority' => $request->priority,
          'description' => $request->description,
          'status' => $request->status,
          'technician' => $request->technician,
          'created_by' => $request->created_by_name,
          'created_at' => $request->created_at ? $request->created_at->toIso8601String() : null,
          'updated_at' => $request->updated_at ? $request->updated_at->toIso8601String() : null,
          'closed_at' => $request->closed_at ? $request->closed_at->toIso8601String() : null,
        ];
        if ($detail) {
          $out['history'] = $request->events()->get()->map(function ($e) {
            return ['kind' => $e->kind, 'by' => $e->actor_name, 'by_type' => $e->actor_type, 'from' => $e->from_value, 'to' => $e->to_value, 'note' => $e->note,
                    'at' => $e->created_at ? $e->created_at->toIso8601String() : null];
          })->values();
          $out['photos'] = $request->photos()->pluck('id')->values();
        }
        return $out;
    }

    private function setStatus(MaintenanceRequest $request, string $status, array $actor, ?string $note): void
    {
        $from = $request->status;
        $request->status = $status;
        $request->closed_at = in_array($status, [MaintenanceRequest::DONE, MaintenanceRequest::CANCELLED], true) ? now() : null;
        $request->save();
        $this->log($request, 'status', $actor, $from, $status, $note);
    }

    private function log(MaintenanceRequest $request, string $kind, array $actor, $from, $to, ?string $note = null): void
    {
        MaintenanceRequestEvent::create([
          'request_id' => $request->id, 'kind' => $kind, 'actor_type' => $actor['type'], 'actor_name' => $actor['name'], 'actor_id' => $actor['id'],
          'from_value' => $from, 'to_value' => $to, 'note' => $note,
        ]);
    }

    // the installers of the hotel that are logged in on a phone are pushed; a push that fails never loses the request
    private function tell(MaintenanceRequest $request): void
    {
        try {
          $where = $request->room_number ? 'room '.$request->room_number : 'the hotel';
          app(ServiceNotifier::class)->announce(['Installer'], 'Maintenance request ('.optional(Hotel::find($request->hotel_id))->name.')',
            ucfirst($request->category).($request->priority === 'urgent' ? ' (urgent)' : '').' - '.$where.': '.mb_substr($request->description, 0, 80));
        }
        catch (\Throwable $e) {
          Log::warning('maintenance request '.$request->id.': the push was not sent: '.$e->getMessage());
        }
    }
}
