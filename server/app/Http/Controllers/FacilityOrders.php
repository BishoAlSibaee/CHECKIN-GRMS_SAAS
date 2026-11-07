<?php

namespace App\Http\Controllers;

use Exception;
use App\Support\Tenant;
use Illuminate\Http\Request;
use App\Models\Facility;
use App\Models\Room;
use App\Models\Booking;
use App\Models\Otherinvoice;
use App\Models\Restaurantorder;
use App\Models\Restaurantorderitem;
use App\Models\Restaurantitem;
use App\Models\Coffeeshopitem;
use Validator;

use App\Http\Controllers\Concerns\FacilityOrderSupport;

class FacilityOrders extends Controller
{
  use FacilityOrderSupport;

    public function addOtherInvoice(Request $request) {
        $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'reservation_id' => 'required|numeric',
        'invoice_number' => 'required|numeric',
        'invoice_type' => 'required',
        'date' => 'required|date',
        'total'=>'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','invoice'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','invoice'=>'','error'=>'room id is unavailable'];
      }
      $reservation = Booking::find($request->reservation_id);
      if ($room == null) {
          return ['result'=>'failed','invoice'=>'','error'=>'reservation id is unavailable'];
      }
      if ($reservation->Status == 0) {
          return ['result'=>'failed','invoice'=>'','error'=>'reservation already checkedout'];
      }
      try{
      $invoice = new Otherinvoice();
      $invoice->Room = $room->RoomNumber;
      $invoice->Reservation = $reservation->id;
      $invoice->InvoiceNumber = $request->invoice_number;
      $invoice->InvoiceType = $request->invoice_type;
      $invoice->Date = $request->date;
      $invoice->Total = $request->total;
      $invoice->save();
      try {
        app(\App\Services\Pms\PmsCharges::class)->invoiceAdded($invoice);
      } catch (Exception $e) {
        \Illuminate\Support\Facades\Log::error('The charge of invoice '.$invoice->id.' for the PMS could not be made: '.$e->getMessage());
      }
      return ['result'=>'success','invoice'=>$invoice,'error'=>''];
      }
      catch(Exception $e){
          return ['result'=>'failed','invoice'=>'','error'=>$e];
      }
    }

    /**
     * The reception cancels an invoice it added (a mistake, a refund, any reason): it leaves the invoices of the room and its total, and the charge at the PMS
     * (if the guest comes from it) is voided. The row stays with who cancelled it, when and why.
     */
    public function cancelOtherInvoice(Request $request) {
        $validator = Validator::make($request->all(),[
          'invoice_id' => 'required|numeric',
          'reason' => 'nullable|max:200',
        ]);
        if ($validator->fails()) {
          return ['result'=>'failed','error'=>$validator->errors()];
        }
        $invoice = Otherinvoice::find($request->invoice_id);
        if ($invoice == null) {
          return ['result'=>'failed','error'=>'no such invoice'];
        }
        if ((bool) $invoice->Cancelled) {
          return ['result'=>'success','error'=>''];   // already cancelled
        }
        $staff = $request->attributes->get('staff');
        $invoice->Cancelled = true;
        $invoice->cancelled_at = now();
        $invoice->cancelled_by = $staff ? $staff->id : null;
        $invoice->cancel_reason = $request->filled('reason') ? (string) $request->reason : null;
        $invoice->save();
        try {
          app(\App\Services\Pms\PmsCharges::class)->invoiceCancelled((int) $invoice->id);
        } catch (Exception $e) {
          \Illuminate\Support\Facades\Log::error('The charge of the cancelled invoice '.$invoice->id.' for the PMS could not be voided: '.$e->getMessage());
        }
        return ['result'=>'success','error'=>''];
    }

    public function addRestaurantOrder(Request $request) {
        $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'facility_id' => 'required|numeric',
        'total' => 'nullable|numeric',
        'countItems' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','invoice'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','error'=>'room id is unavailable'];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','error'=>'facility id is unavailable'];
      }
      if ($request->countItems == 0) {
          return ['result'=>'failed','error'=>'items should not be 0'];
      }
      $reservation = Booking::find($room->ReservationNumber);
      if ($reservation == null || $reservation->id == 0) {
          return ['result'=>'failed','error'=>'no reservation on this room '];
      }
      // the prices come from the menu of the facility, never from the app: an app that sends its own price or total is ignored
      $coffee = $facility->TypeName == 'CoffeeShop';
      $lines = [];
      $total = 0;
      for ($i=0;$i<$request->countItems;$i++) {
          $quantity = $request['quantity'.$i];
          if (!is_numeric($quantity) || (int) $quantity < 1 || (int) $quantity != $quantity) {
              return ['result'=>'failed','error'=>'the quantity of item '.$i.' is not right'];
          }
          $menuItem = $coffee ? Coffeeshopitem::where('facility_id',$facility->id)->find($request['itemNo'.$i]) : Restaurantitem::where('facility_id',$facility->id)->find($request['itemNo'.$i]);
          if ($menuItem == null) {
              return ['result'=>'failed','error'=>'item '.$request['itemNo'.$i].' is not in the menu of this facility'];
          }
          $price = (float) ($coffee ? $menuItem->Price : $menuItem->price);
          // the discount of an item is a percentage
          $discount = min(100, max(0, (float) ($coffee ? $menuItem->Discount : $menuItem->descount)));
          $unit = round($price * (100 - $discount) / 100, 2);
          $lines[] = ['itemNo'=>$menuItem->id,'name'=>$coffee ? $menuItem->Name : $menuItem->name,'desc'=>$coffee ? $menuItem->Desc : $menuItem->desc,'quantity'=>(int) $quantity,'price'=>$unit,'total'=>round($unit * (int) $quantity, 2)];
          $total += $unit * (int) $quantity;
      }
      try{
          $milliseconds = intval(microtime(true) * 1000);
          $order = new Restaurantorder();
          $order->Hotel = Tenant::id();
          $order->Facility = $facility->id ;
          $order->Reservation = $room->ReservationNumber ;
          $order->room = $room->RoomNumber ;
          $order->RorS = $reservation->RoomOrSuite ;
          $order->roomId = $room->id ;
          $order->dateTime = $milliseconds ;
          $order->total = round($total, 2) ;
          $order->status = 0 ;
          $order->save();
          foreach ($lines as $line) {
              $item = new Restaurantorderitem();
              $item->restaurantorder_id = $order->id;
              $item->room = $room->RoomNumber;
              $item->itemNo = $line['itemNo'];
              $item->name = $line['name'];
              $item->quantity = $line['quantity'];
              $item->price = $line['price'];
              $item->total = $line['total'];
              $item->desc = $line['desc'];
              $item->notes = "";
              $item->save();
          }
          $this->announceRestaurantOrder($room, $facility, $order);
          try {
            app(\App\Services\Pms\PmsCharges::class)->orderPlaced($order);
          } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error('The charge of order '.$order->id.' for the PMS could not be made: '.$e->getMessage());
          }
          return ['result'=>'success','error'=>'','order'=>$order];
      }
      catch(Exception $e){
          return ['result'=>'failed','error'=>$e->getMessage()];
      }
      
    }

    public function getOtherInvoices(Request $request) {
        $validator = Validator::make($request->all(),[
        'room_number' => 'required|numeric',
        'reservation_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','invoices'=>'','error'=>$validator->errors()];
      }
      $room = Room::where('RoomNumber',$request->room_number)->first();
      if ($room == null) {
          return ['result'=>'failed','invoices'=>'','error'=>'room number unavailable'];
      }
      $reservation = Booking::find($request->reservation_id);
      if ($reservation == null) {
          return ['result'=>'failed','invoices'=>'','error'=>'reservation id unavailable'];
      }
      $invoices = Otherinvoice::where('Room',$request->room_number)->where('Reservation',$reservation->id)->where('Cancelled', false)->get();
      if ($invoices == null || count($invoices) == 0) {
          return ['result'=>'success','invoices'=>'','error'=>'no invoices for room '.$room->RoomNumber];
      }
      return ['result'=>'success','invoices'=>$invoices,'error'=>''];
    }

    public function getFacilityInvoices(Request $request) {
        $validator = Validator::make($request->all(),[
        'room_number' => 'required|numeric',
        'reservation_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','invoices'=>'','error'=>$validator->errors()];
      }
      $room = Room::where('RoomNumber',$request->room_number)->get();
      if ($room == null) {
          return ['result'=>'failed','invoices'=>'','error'=>'room number unavailable'];
      }
      $reservation = Booking::find($request->reservation_id);
      if ($reservation == null) {
          return ['result'=>'failed','invoices'=>'','error'=>'reservation id unavailable'];
      }
      $invoices = Restaurantorder::where('room',$request->room_number)->where('Reservation',$reservation->id)->where('status','<>',2)->get();   // a cancelled order is not on the invoice
      if ($invoices == null || count($invoices) == 0) {
          return ['result'=>'success','invoices'=>'','error'=>'no invoices for room '.$request->room_number];
      }
      return ['result'=>'success','invoices'=>$invoices,'error'=>''];
    }

    public function getRestOrders(Request $request) {
        $validator = Validator::make($request->all(),[
          'facility_id' => 'required|numeric',
        ]);
        if ($validator->fails()) {
          $result = ['result'=>'failed','project'=>'','error'=>$validator->errors()];
          return $result ;
        }
        $facility = Facility::find($request->facility_id);
        if ($facility == null) { 
          return ['result'=>'failed','error'=>'no such facility'];
        }
        $orders = Restaurantorder::where('Facility',$facility->id)->where('status',0)->get();
        if ($orders == null) {
            return ['result'=>'failed','error'=>'no orders'];
        }
        return ['result'=>'success','orders'=>$orders,'error'=>''];
    }

    public function getRestOrder(Request $request) {
        $validator = Validator::make($request->all(),[
          'facility_id' => 'required|numeric',
          'room_number' => 'required|numeric'
        ]);
        if ($validator->fails()) {
          $result = ['result'=>'failed','project'=>'','error'=>$validator->errors()];
          return $result ;
        }
        $facility = Facility::find($request->facility_id);
        if ($facility == null) { 
          return ['result'=>'failed','error'=>'no such facility'];
        }
        $room = $request->room_number;
        $order = Restaurantorder::where('Facility',$facility->id)->where('room',$room)->where('status',0)->first();
        if ($order == null) {
            return ['result'=>'failed','error'=>'no orders'];
        }
        return ['result'=>'success','order'=>$order,'error'=>''];
    }

    public function getRestOrderItems(Request $request) {
        $validator = Validator::make($request->all(),[
          'order_id' => 'required|numeric',
        ]);
        if ($validator->fails()) {
          $result = ['result'=>'failed','project'=>'','error'=>$validator->errors()];
          return $result ;
        }
        $order = Restaurantorder::find($request->order_id);
        if ($order == null) { 
          return ['result'=>'failed','error'=>'no such order'];
        }
        if ($this->orderOfAnotherFacility($request, $order)) {
          return response(['result'=>'failed','error'=>'this order is of another facility'],403);
        }
        $items = Restaurantorderitem::where('restaurantorder_id',$order->id)->get();
        if ($items == null) {
            return ['result'=>'failed','error'=>'no items'];
        }
        return ['result'=>'success','items'=>$items,'error'=>''];
    }

    /**
     * An order of a restaurant or a coffee shop that has not been finished is cancelled (status 2): by the guest or the room tablet that made it, by the staff of
     * its facility, or by the reception. A finished order stays (it was served). The charge of a guest of the PMS is voided at the PMS (or never goes out).
     */
    public function cancelRestOrder(Request $request) {
        $validator = Validator::make($request->all(),[
          'order_id' => 'required|numeric',
        ]);
        if ($validator->fails()) {
          return ['result'=>'failed','error'=>$validator->errors()];
        }
        $order = Restaurantorder::find($request->order_id);
        if ($order == null) {
          return ['result'=>'failed','error'=>'no such order'];
        }
        if ($this->orderOfAnotherFacility($request, $order)) {
          return response(['result'=>'failed','error'=>'this order is of another facility'],403);
        }
        // a guest or a tablet cancels what is theirs only
        $booking = $request->attributes->get('booking');
        $tablet = $request->attributes->get('room');
        if (($booking !== null && (int) $order->Reservation !== (int) $booking->id) || ($tablet !== null && (int) $order->roomId !== (int) $tablet->id)) {
          return response(['result'=>'failed','error'=>'this order is of another room'],403);
        }
        if ((int) $order->status === 2) {
          return ['result'=>'success','error'=>''];   // already cancelled
        }
        if ((int) $order->status !== 0) {
          return ['result'=>'failed','error'=>'the order was finished: it can not be cancelled'];
        }
        $order->status = 2;
        $order->save();
        try {
          app(\App\Services\Pms\PmsCharges::class)->orderCancelled((int) $order->id);
        } catch (Exception $e) {
          \Illuminate\Support\Facades\Log::error('The charge of the cancelled order '.$order->id.' for the PMS could not be voided: '.$e->getMessage());
        }
        // the flags of the room (the app of the restaurant listens to them) go down when no other order of the room waits
        $room = Room::find($order->roomId);
        if ($room !== null && Restaurantorder::where('roomId', $room->id)->where('status', 0)->count() === 0) {
          $this->finishRestInFirebase($room);
        }
        return ['result'=>'success','error'=>''];
    }

    public function finishRestOrder(Request $request) {
        $validator = Validator::make($request->all(),[
          'order_id' => 'required|numeric',
        ]);
        if ($validator->fails()) {
          return ['result'=>'failed','project'=>'','error'=>$validator->errors()];
        }
        $order = Restaurantorder::find($request->order_id);
        if ($order == null) { 
          return ['result'=>'failed','error'=>'no such order'];
        }
        if ($this->orderOfAnotherFacility($request, $order)) {
          return response(['result'=>'failed','error'=>'this order is of another facility'],403);
        }
        $order->status = 1 ;
        try{
            $room = Room::where('RoomNumber',$order->room)->get()->first();
            $order->save();
            if ($room !== null) {
              $this->finishRestInFirebase($room);
            }
            return ['result'=>'success','error'=>''];
            
        }catch(Exception $e){
            return ['result'=>'failed','error'=>$e->getMessage()];
        }
    }
}
