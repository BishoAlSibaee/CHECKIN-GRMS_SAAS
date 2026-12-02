import { HttpClient } from '@angular/common/http';
import { Component , Inject, NgZone } from '@angular/core';
import { DOCUMENT } from '@angular/common';
import { MessagingService } from './service/messaging.service';
import * as firebase from 'firebase/compat';
import { installCommandSource } from './command-source';
import { UiTranslate } from './ui-translate';
import { BUILDING } from './BUILDING';
import { PROJECTVARIABLES } from './PROJECTVARIABLES';
import { SUITECLASS } from './SUITECLASS';
import { Reservation } from './Reservation';
import { CardIssuer } from './Classes/CardIssuer';
import type { AppConfig } from './app-config';
import { environment } from 'src/enviroments/environment.prod';

@Component({
  selector: 'app-root',
  templateUrl: './app.component.html',
  styleUrls: ['./app.component.css']
})
export class AppComponent {
  title = 'Checkin Vender'
  message :any;
  static Floors: any[] = []
  static FloorsVisible:boolean[]=[]
  static RoomssList: any[][] = []
  static Rooms: any[][] = []
  static Buildings:BUILDING[] = []
  static BuildingsArray:any[][] = []
  static RoomTypes: any[] = []
  static Suites: SUITECLASS[][] = []
  static SuitesList: SUITECLASS[][] = []
  static Facilities: any[] = []
  static FacilityTypes: any[] = []
  static RESERVATIONS:Reservation[][]
  static AllFloors:string[] = []
  static cardIssuers:CardIssuer[] = []
  static URL = "https://ratco-solutions.com/Checkin/samples/php/"
  // what changes from a hotel to another comes from assets/config.json (see app-config.ts), applyConfig puts it here before the application starts
  static Hotel = ""
  static sub_domain = ""
  static domain = ""
  static HotelId = ""
  static apiBase = ""
  // the Realtime Database of the installation (the same for every hotel: each one has its own node in it)
  static firebaseDatabaseUrl = environment.firebase.databaseURL.replace(/\/+$/, "")
  static hotelSlug = ""
  static apiUrlUsers = ""
  static apiUrlRoomsManagement = ""
  static apiUrlReservation = ""
  static apiUrlFacilities = ""
  static GuestURL = ""

  public static applyConfig(config: AppConfig) {
    AppComponent.Hotel = config.hotel
    AppComponent.sub_domain = config.subDomain || ""
    AppComponent.domain = config.domain || ""
    AppComponent.HotelId = config.hotelId
    AppComponent.hotelSlug = config.hotelSlug || ""
    AppComponent.apiBase = (config.apiBase || "https://" + config.subDomain + "." + config.domain).replace(/\/+$/, "")
    AppComponent.apiUrlUsers = AppComponent.apiBase + "/api/users/"
    AppComponent.apiUrlRoomsManagement = AppComponent.apiBase + "/api/roomsManagement/"
    AppComponent.apiUrlReservation = AppComponent.apiBase + "/api/reservations/"
    AppComponent.apiUrlFacilities = AppComponent.apiBase + "/api/facilitys/"
    AppComponent.GuestURL = AppComponent.apiBase + "/Guest/"
  }
  static THEM = "https://bootswatch.com/4/darkly/bootstrap.min.css"
  static WelcomeMessage: String
  static RedColor = "#BD4B49"
  static LightRed = "#EF5250"
  static DarkRed = "#A04040"
  static GreenColor = "#468559"
  static LightGreen = "#4C9161"
  static DarkGreen = "#3C774E"
  static BlueColor = "#234585"
  static LightBlue = "#284E95"
  static DarkBlue = "#1F3F7B"
  static GrayColor = "#c0c0c0"
  static LightGray = "#CCCCCC"
  static DarkGray = "#B4B4B4"
  static DarkColor = "#001e3d"//"#0E223B"
  static LightColor = "#8397ac"//"#535353"
  static FirstUse :boolean
  static ServiceEmps :any[] = []
  static ServerDevicesStatus:boolean = false
  static theUser : any
  static serverDeviceTokens:string[]
  static serverDevicesStatus:boolean
  private firebaseApiKey = "AIzaSyCTsaggnSGOLq_I-ETwiG5RZT1u78k6zGc"
  static ProjectVariables:PROJECTVARIABLES
  static httpCaler: HttpClient
  static MyToken:string
  static qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?data="

     constructor(
     private messagingService:MessagingService ,
     public client: HttpClient,
     @Inject(DOCUMENT) private document : any,
     private ngZone: NgZone)
    {
      AppComponent.theUser = {department:'Admin'}
      AppComponent.httpCaler = client
      // every command to a device carries who gave it (the control device keeps it in its log)
      installCommandSource(() => {
        let u = AppComponent.theUser
        return 'reception:' + (u && u.name ? u.name + (u.jobNumber ? ' #' + u.jobNumber : '') : (u && u.jobNumber ? u.jobNumber : ''))
      })
    }

      async ngOnInit() {
        // outside Angular: the observer must not trigger a change detection at each change it sees (the pages that write text in their own cycle would loop)
        this.ngZone.runOutsideAngular(() => UiTranslate.start())
        if (this.message == null) {
          this.message = " ";
        }

    }


}
