<?php

namespace App\Services\Pms;

use App\Jobs\SendPmsEvents;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Otherinvoice;
use App\Models\PmsCharge;
use App\Models\PmsCredential;
use App\Models\PmsItemMap;
use App\Models\PmsRoomMap;
use App\Models\PmsSetting;
use App\Models\Restaurantorder;
use App\Models\Restaurantorderitem;
use App\Models\Room;
use App\Services\PmsSignature;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * The charges of the orders of the rooms posted to the folio of the guest at the PMS (docs/pms-contract.md, section 6).
 *   - an order of a restaurant or a coffee shop of a guest whose reservation comes from the PMS becomes a charge (the prices are the ones of the server);
 *   - a charge is posted once (charge_id); the PMS answers at once: posted, or refused with a reason (then the reception decides);
 *   - a failure that may pass (no connection, 408, 429, 5xx) is tried again after the same delays as the events, and then goes to the review;
 *   - an order that is cancelled voids its charge (DELETE) when it was posted, or simply never goes out when it was not.
 * GRMS never computes tax: it sends the prices and says whether they include it.
 */
class PmsCharges
{
    const DEPARTMENTS = ['Restaurant' => 'restaurant', 'CoffeeShop' => 'cafe', 'Laundry' => 'laundry'];

    // ------------------------------------------------------------------ an order becomes a charge

    public function orderPlaced(Restaurantorder $order): ?PmsCharge
    {
        $setting = PmsSetting::current();
        $mode = $setting->mode('charges');
        if ($mode === 'off') {
          return null;
        }
        $booking = Booking::find($order->Reservation);
        if ($booking === null || $booking->source !== 'pms' || !$booking->external_id) {
          return null;   // the folio is at the PMS only for a guest who comes from it
        }
        $room = Room::find($order->roomId);
        $code = $room ? PmsRoomMap::where('room_id', $room->id)->value('code') : null;
        if ($code === null) {
          return null;
        }
        $facility = Facility::find($order->Facility);
        $department = self::DEPARTMENTS[$facility ? $facility->TypeName : ''] ?? 'other';
        $currency = $setting->currency;
        $itemType = $department === 'cafe' ? 'coffee' : 'restaurant';

        $items = [];
        foreach (Restaurantorderitem::where('restaurantorder_id', $order->id)->get() as $item) {
          $row = [
            'category' => $department,
            'description' => (string) $item->name,
            'quantity' => (int) $item->quantity,
            'unit_price' => ['amount' => $this->minor($item->price), 'currency' => $currency],
          ];
          $itemCode = PmsItemMap::where('item_type', $itemType)->where('item_id', (int) $item->itemNo)->value('code');
          if ($itemCode !== null && $itemCode !== '') {
            $row['code'] = $itemCode;
          }
          $items[] = $row;
        }
        $total = 0;
        foreach ($items as $row) {
          $total += $row['quantity'] * $row['unit_price']['amount'];
        }

        $chargeId = (string) Str::uuid();
        $payload = [
          'charge_id' => $chargeId,
          'reservation_id' => (string) $booking->external_id,
          'room' => ['code' => (string) $code],
          'department' => $department,
          'source_order_id' => (string) $order->id,
          'occurred_at' => app(PmsOutboxService::class)->iso(Carbon::createFromTimestampMs((int) $order->dateTime)),
          'items' => $items,
          'total' => ['amount' => $total, 'currency' => $currency],
          'prices_include_tax' => (bool) $setting->prices_include_tax,
        ];

        $charge = PmsCharge::create([
          'charge_id' => $chargeId, 'source_type' => 'restaurant_order', 'source_id' => $order->id, 'booking_id' => $booking->id,
          'department' => $department, 'payload' => json_encode($payload),
          'status' => $mode === 'shadow' ? 'shadow' : 'pending', 'next_attempt_at' => $mode === 'shadow' ? null : now(),
        ]);
        if ($mode === 'live') {
          SendPmsEvents::dispatch()->afterCommit();
        }
        return $charge;
    }

    /**
     * An invoice that the reception adds to the room (the laundry, the minibar, another service) is a charge too. The kind of the invoice gives the department
     * (laundry, minibar, restaurant, cafe; any other word is "other"): a PMS that does not know a department refuses it and the reception decides (the review).
     * The total is the one the employee wrote: one line, quantity 1. An invoice that is entered by mistake is not voided from here (there is no route that takes it back).
     */
    public function invoiceAdded(Otherinvoice $invoice): ?PmsCharge
    {
        $setting = PmsSetting::current();
        $mode = $setting->mode('charges');
        if ($mode === 'off') {
          return null;
        }
        $booking = Booking::find($invoice->Reservation);
        if ($booking === null || $booking->source !== 'pms' || !$booking->external_id) {
          return null;
        }
        $room = Room::where('RoomNumber', $invoice->Room)->first();
        $code = $room ? PmsRoomMap::where('room_id', $room->id)->value('code') : null;
        if ($code === null) {
          return null;
        }
        $kind = strtolower((string) $invoice->InvoiceType);
        $department = 'other';
        foreach (['laundry' => 'laundry', 'minibar' => 'minibar', 'restaurant' => 'restaurant', 'coffee' => 'cafe', 'cafe' => 'cafe'] as $word => $name) {
          if (strpos($kind, $word) !== false) {
            $department = $name;
            break;
          }
        }
        $currency = $setting->currency;
        $amount = $this->minor($invoice->Total);
        $chargeId = (string) Str::uuid();
        $payload = [
          'charge_id' => $chargeId,
          'reservation_id' => (string) $booking->external_id,
          'room' => ['code' => (string) $code],
          'department' => $department,
          'source_order_id' => 'inv-'.$invoice->id,
          'occurred_at' => app(PmsOutboxService::class)->iso(Carbon::parse((string) $invoice->Date)),
          'items' => [[
            'category' => $department,
            'description' => trim((string) $invoice->InvoiceType.' '.$invoice->InvoiceNumber),
            'quantity' => 1,
            'unit_price' => ['amount' => $amount, 'currency' => $currency],
          ]],
          'total' => ['amount' => $amount, 'currency' => $currency],
          'prices_include_tax' => (bool) $setting->prices_include_tax,
        ];
        $charge = PmsCharge::create([
          'charge_id' => $chargeId, 'source_type' => 'other_invoice', 'source_id' => $invoice->id, 'booking_id' => $booking->id,
          'department' => $department, 'payload' => json_encode($payload),
          'status' => $mode === 'shadow' ? 'shadow' : 'pending', 'next_attempt_at' => $mode === 'shadow' ? null : now(),
        ]);
        if ($mode === 'live') {
          SendPmsEvents::dispatch()->afterCommit();
        }
        return $charge;
    }

    // the order was cancelled: what was never posted never goes out, what was posted is voided
    public function orderCancelled(int $orderId): void
    {
        $this->sourceCancelled('restaurant_order', $orderId);
    }

    // an invoice of the reception was cancelled
    public function invoiceCancelled(int $invoiceId): void
    {
        $this->sourceCancelled('other_invoice', $invoiceId);
    }

    private function sourceCancelled(string $type, int $id): void
    {
        $charge = PmsCharge::where('source_type', $type)->where('source_id', $id)->first();
        if ($charge === null) {
          return;
        }
        if (in_array($charge->status, ['pending', 'review', 'rejected', 'shadow'], true)) {
          $charge->update(['status' => 'cancelled', 'next_attempt_at' => null]);
        } elseif ($charge->status === 'posted') {
          $charge->update(['status' => 'void_pending', 'attempts' => 0, 'next_attempt_at' => now()]);
          SendPmsEvents::dispatch()->afterCommit();
        }
    }

    // ------------------------------------------------------------------ sending

    /**
     * Posts the charges that are due (and the voids), one request each. Returns how many were tried.
     */
    public function deliver(): int
    {
        $setting = PmsSetting::current();
        if ($setting->protocol !== 'v1' || !$setting->pms_base_url) {
          return 0;
        }
        $credential = PmsCredential::where('hotel_id', $setting->hotel_id)->where('direction', 'out')->where('active', true)->first();
        if ($credential === null) {
          return 0;
        }
        $lock = Cache::lock('pms-charges:'.$setting->hotel_id, 120);
        if (!$lock->get()) {
          return 0;
        }
        try {
          $tried = 0;
          foreach (PmsCharge::whereIn('status', ['pending', 'void_pending'])->where('next_attempt_at', '<=', now())->orderBy('id')->limit(100)->get() as $charge) {
            $charge->status === 'pending' ? $this->post($charge, $setting, $credential) : $this->void($charge, $setting, $credential);
            $tried++;
          }
          return $tried;
        } finally {
          $lock->release();
        }
    }

    private function post(PmsCharge $charge, PmsSetting $setting, PmsCredential $credential): void
    {
        $body = (string) $charge->payload;
        try {
          $response = Http::withHeaders(PmsSignature::headers($credential->key_id, (string) $credential->secret, $body))
            ->withBody($body, 'application/json')->timeout(15)->post(rtrim($setting->pms_base_url, '/').'/charges');
        } catch (Throwable $e) {
          $this->failed($charge, 'no_connection: '.substr($e->getMessage(), 0, 90));
          return;
        }
        $status = $response->status();
        if ($status >= 200 && $status < 300) {
          $charge->update(['status' => 'posted', 'posted_at' => now(), 'folio_entry_id' => substr((string) $response->json('folio_entry_id'), 0, 80), 'reason' => null, 'next_attempt_at' => null]);
        } elseif ($status === 422) {
          // the PMS says why: the charge is not repeated, the reception decides (post by hand, move to another room, cancel)
          $charge->update(['status' => 'rejected', 'reason' => substr((string) ($response->json('reason') ?: 'rejected'), 0, 120), 'next_attempt_at' => null]);
        } elseif ($status === 408 || $status === 429 || $status >= 500) {
          $this->failed($charge, 'http_'.$status);
        } else {
          $charge->update(['status' => 'rejected', 'reason' => 'http_'.$status, 'next_attempt_at' => null]);
        }
    }

    private function void(PmsCharge $charge, PmsSetting $setting, PmsCredential $credential): void
    {
        try {
          $response = Http::withHeaders(PmsSignature::headers($credential->key_id, (string) $credential->secret, ''))
            ->timeout(15)->delete(rtrim($setting->pms_base_url, '/').'/charges/'.$charge->charge_id);
        } catch (Throwable $e) {
          $this->failed($charge, 'no_connection: '.substr($e->getMessage(), 0, 90));
          return;
        }
        $status = $response->status();
        // 404: the PMS does not have it (it was never posted there, or already voided): nothing left to void
        if (($status >= 200 && $status < 300) || $status === 404) {
          $charge->update(['status' => 'voided', 'next_attempt_at' => null, 'reason' => null]);
        } elseif ($status === 408 || $status === 429 || $status >= 500) {
          $this->failed($charge, 'http_'.$status);
        } else {
          $charge->update(['status' => 'rejected', 'reason' => 'void_http_'.$status, 'next_attempt_at' => null]);
        }
    }

    private function failed(PmsCharge $charge, string $why): void
    {
        $schedule = config('pms.retry_seconds');
        $attempts = (int) $charge->attempts + 1;
        if ($attempts > count($schedule)) {
          $charge->update(['attempts' => $attempts, 'status' => 'review', 'next_attempt_at' => null, 'reason' => $why]);
          return;
        }
        $delay = (int) $schedule[$attempts - 1];
        $charge->update(['attempts' => $attempts, 'next_attempt_at' => now()->addSeconds($delay), 'reason' => $why]);
        SendPmsEvents::dispatch()->delay(now()->addSeconds($delay));
    }

    private function minor($price): int
    {
        return (int) round(((float) $price) * 100);
    }
}
