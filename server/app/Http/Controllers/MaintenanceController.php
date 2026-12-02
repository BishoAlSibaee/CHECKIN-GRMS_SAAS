<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceRequestPhoto;
use App\Services\MaintenanceRequests;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * The maintenance requests (docs/maintenance.md). Two doors to the same service:
 *  - /api/maintenance/...        the token of a hotel employee: the reception makes and cancels, the department Installer (the hotel's own and the shadow
 *                                employee of a platform installer) follows them through;
 *  - /api/installer/maintenance  the session of a platform installer: the requests of all the hotels he may enter, in one list.
 */
class MaintenanceController extends Controller
{
    private const STATUS_RULE = 'in:under_study,assigned,in_progress,needs_parts,done,cancelled,reopened';

    // ---- a hotel employee

    public function create(Request $request, MaintenanceRequests $service)
    {
        $validator = Validator::make($request->all(), [
          'category' => 'required|in:hardware,software',
          'description' => 'required|string|min:3|max:2000',
          'priority' => 'nullable|in:normal,urgent',
          'room_number' => 'nullable|integer',
        ]);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $created = $service->create($request->only(['category', 'description', 'priority', 'room_number']), $this->staffActor($request));
        return ['result' => 'success', 'request' => $service->present($created, true), 'error' => ''];
    }

    public function index(Request $request, MaintenanceRequests $service)
    {
        $query = MaintenanceRequest::query();
        $this->filter($query, $request);
        return ['result' => 'success', 'requests' => $query->orderByDesc('id')->limit(200)->get()->map(function ($r) use ($service) { return $service->present($r); })->values(), 'error' => ''];
    }

    public function show(Request $request, MaintenanceRequests $service, $id)
    {
        $found = MaintenanceRequest::find($id);
        return $found ? ['result' => 'success', 'request' => $service->present($found, true), 'error' => ''] : $this->missing();
    }

    // the employee of the hotel cancels a request that is still open
    public function cancel(Request $request, MaintenanceRequests $service)
    {
        $validator = Validator::make($request->all(), ['id' => 'required|integer', 'note' => 'nullable|string|max:1000']);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $found = MaintenanceRequest::find($request->id);
        if ($found === null) {
          return $this->missing();
        }
        $refused = $service->cancelByHotel($found, $this->staffActor($request), $request->input('note'));
        return $refused ? response(['result' => 'failed', 'error' => $refused], 422) : ['result' => 'success', 'request' => $service->present($found->fresh(), true), 'error' => ''];
    }

    // the department Installer of the hotel (the hotel's own installer, or a platform installer who entered the hotel)
    public function update(Request $request, MaintenanceRequests $service)
    {
        $validator = $this->updateValidator($request, ['id' => 'required|integer']);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $found = MaintenanceRequest::find($request->id);
        if ($found === null) {
          return $this->missing();
        }
        $refused = $service->update($found, $request->only(['status', 'technician', 'priority', 'note']), $this->staffActor($request));
        return $refused ? response(['result' => 'failed', 'error' => $refused], 422) : ['result' => 'success', 'request' => $service->present($found->fresh(), true), 'error' => ''];
    }

    public function addPhoto(Request $request, MaintenanceRequests $service)
    {
        $validator = Validator::make($request->all(), ['id' => 'required|integer', 'photo' => 'required|file|mimes:jpg,jpeg,png,webp|max:5120']);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $found = MaintenanceRequest::find($request->id);
        if ($found === null) {
          return $this->missing();
        }
        $refused = $service->addPhoto($found, $request->file('photo'), $this->staffActor($request));
        return $refused ? response(['result' => 'failed', 'error' => $refused], 422) : ['result' => 'success', 'request' => $service->present($found->fresh(), true), 'error' => ''];
    }

    public function photo(MaintenanceRequests $service, $id)
    {
        return $this->sendPhoto($service, MaintenanceRequestPhoto::find($id));
    }

    // ---- a platform installer (no hotel in the request: the hotels are the ones he may enter)

    public function installerIndex(Request $request, MaintenanceRequests $service)
    {
        $hotelIds = $this->grantedHotelIds($request);
        if ($request->filled('hotel_id')) {
          $hotelIds = array_values(array_intersect($hotelIds, [(int) $request->hotel_id]));
        }
        $query = MaintenanceRequest::allHotels()->whereIn('hotel_id', $hotelIds);
        $this->filter($query, $request);
        $names = Hotel::whereIn('id', $hotelIds)->pluck('name', 'id');
        $list = $query->orderByDesc('id')->limit(300)->get()->map(function ($r) use ($service, $names) {
          return $service->present($r) + ['hotel_name' => $names[$r->hotel_id] ?? ''];
        })->values();
        return ['result' => 'success', 'requests' => $list, 'error' => ''];
    }

    public function installerShow(Request $request, MaintenanceRequests $service, $hotel, $id)
    {
        return $this->inHotel($request, (int) $hotel, function () use ($service, $id) {
          $found = MaintenanceRequest::find($id);
          return $found ? ['result' => 'success', 'request' => $service->present($found, true), 'error' => ''] : $this->missing();
        });
    }

    public function installerUpdate(Request $request, MaintenanceRequests $service, $hotel, $id)
    {
        $validator = $this->updateValidator($request);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        return $this->inHotel($request, (int) $hotel, function () use ($request, $service, $id) {
          $found = MaintenanceRequest::find($id);
          if ($found === null) {
            return $this->missing();
          }
          $installer = $request->attributes->get('installer');
          $refused = $service->update($found, $request->only(['status', 'technician', 'priority', 'note']), ['type' => 'installer', 'name' => $installer->name, 'id' => (int) $installer->id]);
          return $refused ? response(['result' => 'failed', 'error' => $refused], 422) : ['result' => 'success', 'request' => $service->present($found->fresh(), true), 'error' => ''];
        });
    }

    public function installerPhoto(Request $request, MaintenanceRequests $service, $hotel, $id)
    {
        return $this->inHotel($request, (int) $hotel, function () use ($service, $id) {
          return $this->sendPhoto($service, MaintenanceRequestPhoto::find($id));
        });
    }

    // ---- shared

    private function updateValidator(Request $request, array $extra = [])
    {
        return Validator::make($request->all(), $extra + [
          'status' => 'nullable|'.self::STATUS_RULE,
          'technician' => 'nullable|string|max:100',
          'priority' => 'nullable|in:normal,urgent',
          'note' => 'nullable|string|max:1000',
        ]);
    }

    // status=open (the default: the ones still being handled) | all | one of the states
    private function filter($query, Request $request): void
    {
        $status = (string) $request->query('status', 'open');
        if ($status === 'open') {
          $query->whereIn('status', MaintenanceRequest::OPEN);
        }
        elseif ($status !== 'all' && in_array($status, MaintenanceRequest::STATUSES, true)) {
          $query->where('status', $status);
        }
    }

    // runs a piece of code as the hotel, when the installer may enter it
    private function inHotel(Request $request, int $hotelId, callable $work)
    {
        $hotel = in_array($hotelId, $this->grantedHotelIds($request), true) ? Hotel::find($hotelId) : null;
        if ($hotel === null) {
          return response(['result' => 'failed', 'error' => 'you can not enter this hotel'], 403);
        }
        return Tenant::runAs($hotel, $work);
    }

    private function grantedHotelIds(Request $request): array
    {
        return $request->attributes->get('installer')->hotels()->pluck('id')->map(function ($id) { return (int) $id; })->all();
    }

    private function staffActor(Request $request): array
    {
        $staff = $request->attributes->get('staff');
        return ['type' => $staff->department === 'Installer' ? 'installer' : 'hotel_user', 'name' => $staff->name, 'id' => (int) $staff->id];
    }

    private function sendPhoto(MaintenanceRequests $service, ?MaintenanceRequestPhoto $photo)
    {
        $content = $photo ? $service->photoContent($photo) : null;
        return $content === null ? $this->missing() : response($content, 200, ['Content-Type' => $photo->mime, 'Cache-Control' => 'private, max-age=3600']);
    }

    private function missing()
    {
        return response(['result' => 'failed', 'error' => 'no such request'], 404);
    }
}
