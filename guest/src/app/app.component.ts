import { Component } from '@angular/core';
import { installCommandSource } from './command-source';
import { RouterOutlet } from '@angular/router';
import { PROJECTVARIABLES } from './PROJECTVARIABLES';
import { Reservation } from './Reservation';
import { SERVICE_SWITCH } from './SERVICE_SWITCH';
import { FACILITY } from './FACILITY';
import { ORDER_ITEM } from './ORDER_ITEM';
import { ROOMCLASS } from './ROOMCLASS';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import { HttpClient } from '@angular/common/http';
import { AppConfig } from './app-config';
import { Elevator } from './Elevator';
import { Building } from './Building';
import { Parking } from './Parking';
import { SUITECLASS } from './Classes/SUITECLASS';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [RouterOutlet],
  templateUrl: './app.component.html',
  styleUrl: './app.component.css'
})
export class AppComponent {
  static title = 'Checkin';
  static ProjectName = ""
  // what changes from a hotel to another comes from assets/config.json (see app-config.ts), applyConfig puts it here before the application starts
  static Hotel = ""
  static apiBase = ""
  static hotelSlug = ""
  // the token of the guest for his stay (see SessionService)
  static MyToken: string
  static ProjectVariables: PROJECTVARIABLES
  static apiUrlRoomsManagement = ""
  static apiUrlReservation = ""
  static apiUrlFacility = ""
  static guestUrl = ""
  static qrCodeUrl = "http://api.qrserver.com/v1/create-qr-code/?data="
  static db: AngularFireDatabase

  
  static ServiceSwitch: SERVICE_SWITCH
  static Facilities: FACILITY[]
  static Restaurants: FACILITY[]
  static Laundries: FACILITY[]
  static Elevators: Elevator[] = []
  static Buildings: Building[] = []
  static Parkings: Parking[] = []
  static restaurantVisible = false
  static SelectedRestaurant: FACILITY
  static ORDER_ITEMS: ORDER_ITEM[] = []
  static Selected_ROOM: ROOMCLASS
  static RESTAURANT_ORDER: ORDER_ITEM[] = []
  // the orders sent in this visit that the guest may still cancel (until the restaurant has served them)
  static MY_OPEN_ORDERS: { id: number, total: number, time: number }[] = []
  // static RoomNumber = 0
  
  static language = "en"
  static LOGO = "./logo.png"
  static HotelName = ""
  static httpCaler: HttpClient

  static Reservation: Reservation
  // 'upcoming': the reservation waits for its day (its data only); 'active': the stay is on and the room can be controlled
  static stage = "active"
  static activatesAt = ""
  static ROOM: ROOMCLASS
  static rooms: ROOMCLASS[] = []
  static suite: SUITECLASS

  constructor(public client: HttpClient) {
    // every command to a device carries who gave it (the control device keeps it in its log)
    installCommandSource(() => 'guest')
  }

  public static applyConfig(config: AppConfig) {
    AppComponent.Hotel = config.hotel
    AppComponent.ProjectName = config.hotel
    AppComponent.hotelSlug = config.hotelSlug || ""
    AppComponent.apiBase = (config.apiBase || "https://" + config.subDomain + "." + config.domain).replace(/\/+$/, "")
    AppComponent.apiUrlRoomsManagement = AppComponent.apiBase + "/api/roomsManagement/"
    AppComponent.apiUrlReservation = AppComponent.apiBase + "/api/reservations/"
    AppComponent.apiUrlFacility = AppComponent.apiBase + "/api/facilitys/"
    AppComponent.guestUrl = config.guestUrl || (typeof location !== 'undefined' ? location.origin + location.pathname : "")
  }

  // the price of one piece of a menu item after its discount (a percentage), as the server calculates it
  public static unitPrice(item: any): number {
    const price = Number(item.Price != null && item.Price != undefined ? item.Price : item.price)
    const discount = Math.min(100, Math.max(0, Number(item.Discount != null && item.Discount != undefined ? item.Discount : item.descount) || 0))
    return Math.round(price * (100 - discount)) / 100
  }

  // the headers of a request that does not go through HttpClient (fetch)
  public static authHeaders(): Record<string, string> {
    const headers: Record<string, string> = {}
    if (AppComponent.MyToken) {
      headers['Authorization'] = 'Bearer ' + AppComponent.MyToken
    }
    if (AppComponent.hotelSlug) {
      headers['X-Hotel'] = AppComponent.hotelSlug
    }
    return headers
  }
}
