import { SessionService } from '../../session.service';
import { Component, DoCheck, Inject, OnInit } from '@angular/core';
import { Subscription } from 'rxjs';
import { ShellComponent } from '../../shell/shell.component';
import { GetOrdersService } from '../../get-orders.service';
import { MatDialog, MatDialogConfig, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { LoginPageComponent } from '../login-page/login-page.component';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { MessagingService } from '../../service/messaging.service';
import { NavigationEnd, Router } from '@angular/router';
import { LoadingDialogComponent } from '../../Dialogs/loading-dialog/loading-dialog.component';
import { DialogData, UserDialogComponent } from '../../user-dialog/user-dialog.component';
import { ROOMCLASS } from '../../ROOMCLASS';
import { AngularFireDatabase, AngularFireList, AngularFireObject } from '@angular/fire/compat/database';
import { AppComponent } from '../../app.component';
import { BookRoomComponent } from '../../book-room/book-room.component';
import { Reservation } from '../../Reservation';
import { SelectSuiteRoomComponent } from '../../select-suite-room/select-suite-room.component';
import { AddFacilityDialogComponent } from '../../Dialogs/add-facility-dialog/add-facility-dialog.component';
import { AddFacilityTypeDialogComponent } from '../../Dialogs/add-facility-type-dialog/add-facility-type-dialog.component';
import { CheckOutComponent } from '../../check-out/check-out.component';
import { filter, timeout } from 'rxjs/operators';
import { TempSetpointDialogComponent } from '../../temp-setpoint-dialog/temp-setpoint-dialog.component';
import { SetpointIntervalComponent } from '../../setpoint-interval/setpoint-interval.component';
import { SetDoorWarningComponent } from '../../set-door-warning/set-door-warning.component';
import { AddOtherInvoiceComponent } from '../../add-other-invoice/add-other-invoice.component';
import { ThemeDialogComponent } from '../../theme-dialog/theme-dialog.component';
import { ModifyLogoComponent } from '../../modify-logo/modify-logo.component';
import { SetCheckinModeDurationComponent } from '../../set-checkin-mode-duration/set-checkin-mode-duration.component';
import { SetCheckoutModeDurationComponent } from '../../set-checkout-mode-duration/set-checkout-mode-duration.component';
import { WelcomeMessageDialogComponent } from '../../welcome-message-dialog/welcome-message-dialog.component';
import { AddUserComponent } from '../../add-user/add-user.component';
import { RemoveUserComponent } from '../../remove-user/remove-user.component';
import { ChangePasswordComponent } from '../../change-password/change-password.component';
import { Texts } from '../../texts'
import { IntroComponent } from '../../Components/intro/intro.component';
import { Observable, of } from 'rxjs';
import { BUILDING } from '../../BUILDING';
import { FLOOR } from '../../FLOOR';
import { FACILITY } from '../../FACILITY';
import { PROJECTVARIABLES } from '../../PROJECTVARIABLES';
import { ROOMTYPE } from '../../ROOMTYPE';
import { SUITECLASS } from '../../SUITECLASS';
import { MessagesText } from '../../MessagesText';
import { keyframes } from '@angular/animations';
import { SendMessageDialogComponent } from '../../send-message-dialog/send-message-dialog.component';
import { ExtendStayComponent } from '../../extend-stay/extend-stay.component';
import { Translates } from '../../Translates';
import { ROOM_Devices } from '../../ROOM_Devices';
import { Languages } from '../../Languages';
import { Shutter } from '../../Shutter';
import { IssueCardDialogComponent } from '../../issue-card-dialog/issue-card-dialog.component';
import { CardIssuer } from '../../Classes/CardIssuer';
import { Card } from '../../Classes/Card';
import { SelectMyCardIssuerComponent } from '../../select-my-card-issuer/select-my-card-issuer.component';
import { Controller } from 'src/app/Classes/Controller';
import { Mood } from 'src/app/Classes/Mood';
import { Condition } from 'src/app/Classes/Condition';
import { Action } from 'src/app/Classes/Action';
import { FirebaseDB } from 'src/app/Classes/FirebaseDB';




@Component({

  selector: 'app-main-page',
  templateUrl: './main-page.component.html',
  styleUrls: ['./main-page.component.css'],
})


export class MainPageComponent implements OnInit, DoCheck {
  private roomMapSub: Subscription | null = null
  user:any;
  pass:any;
  theUser: any;
  Laundryorders: any[][] = []
  Restaurantorders: any[][] = []
  Cleanuporders: any[][] = []
  RoomServiceorders: any[][] = []
  SOSorders: any[][] = []
  Checkoutorders: any[][] = []
  Rooms: ROOMCLASS[][] = []
  Suites: SUITECLASS[][] = []
  ROW: ROOMCLASS[] = []
  RoomssList: ROOMCLASS[][] = []
  SuitesList: SUITECLASS[][] = []
  vacantRooms: any[][] = []
  occupiedRooms: any[][] = []
  vacantXRooms: any[][] = []
  OOSRooms: any[][] = []
  PowerOnRooms: any[][] = []
  PowerStatusRooms: any[][] = []
  Buildings:BUILDING[] = []
  Floors: FLOOR[] = []
  FloorsVisible:boolean[]=[]
  RoomTypes: ROOMTYPE[] = []
  Room: any[] = []
  Facilities:FACILITY[]=[]
  RESERVATIONS:Reservation[][]=[]
  Restauranthidden = false
  Laundryhidden = false
  Cleanuphidden = false
  RoomServicehidden = false;
  CheckOutBtnColor = "inhirit"
  SOShidden = false
  roomsHidden = true
  orderslists = true
  selectedRoomHidden = "block"
  floorsHidden = false
  vacantHidden = false
  occupiedHidden = false
  oosHidden = false;
  vacantxHidden = false
  powerHidden = false
  curtainHidden = false
  doorHidden = false
  guestInfo = false
  gatewayhidden = false
  batteryStatus = false
  powerOnCount = 0
  powerOffCount = 0
  curtainOpen = 0
  gatewayOffline = 0
  batterySensorAndLock = 0
  curtainClose = 0
  doorOpen = 0
  doorClose = 0
  selectedRoom:ROOMCLASS
  selectedFloor = 0
  messageToRoom:any
  roomOrders = "block"
  indexhi = true
  Checkouthidden = false
  mainRoomsList = true
  vacant = 0; occupied = 0; vacantx = 0; oos = 0
  current = "Rooms"
  FireBaseHotel: any;
  FireBaseBuildings: any[] = []
  FireBaseFloors: any[] = []
  FireBaseRooms: any[][] = []
  FireBaseSuites: any[][] = []
  GetDialog: MatDialogRef<LoadingDialogComponent> | null
  tutorial: AngularFireList<any[]> | null
  isSingleClick = true
  RoomStatusHidden = false
  static FirstRun = 0
  SelectedRoomReservation:Reservation|any
  TempreturSetpoint = 0
  Interval = 10
  DoorInterval = 5
  doorBtnHidden = false
  batteryHidden = true
  acHidden = true
  curtainBtnHidden = false
  powerBtnHidden = false
  lockBtnHidden = false
  laundryBtnHidden = false
  restaurantBtnHidden = false
  DoorsWarning = 0
  CheckInDuration = 0
  CheckOutDuration = 0
  cleanupIcon = true
  checkoutIcon = true
  roomserviceIcon = true
  sosIcon = true
  laundryIcon = true
  restaurantIcon = true
  dndIcon = true
  WelcomeMessage:any;
  RedColor
  GreenColor
  GrayColor
  BlueColor
  DarkColor
  LightColor
  permission = true
  SelectedRooms : any = []
  ServiceEmps :any = []
  AllBuildings = ['all']
  AllFloors = ['all']
  selectedBuilding:any = 0
  selectedFloor0:any = "all"
  r211:any
  r212:any
  hideSuites = true;
  static db: any;
  static ServerDeviceStatus :any
  static ServerDeviceToken:any
  MyTexts: Texts = new Texts()
  SMSHidden = false
  audio = new Audio()
  sosRoom:ROOMCLASS|null = null
  translates:Translates
  x = ()=> {
    localStorage.setItem("refresh", "1")
    // the page is closing: end the login on the server and in Firebase
    this.session.end(true)
    this.router.navigate(['login'])
  }
  Devices:ROOM_Devices[] = []
  SelectedRoomDevices:ROOM_Devices = new ROOM_Devices(101)
  LANGUAGE:Languages = Languages.en
  QRCodeUrl:any

  // ---- the dashboard shell (side menu, cards) ----
  navOpen = 'rooms'
  upcomingList: any[] = []
  upcomingTimer: any = null

  toggleNav(group: string) {
    this.navOpen = this.navOpen == group ? '' : group
  }

  // the state of the selected room in the details panel
  roomStateClass(status: number): string {
    return status == 2 ? 'occupied' : status == 3 ? 'prep' : status == 4 ? 'oos' : 'vacant'
  }

  roomStateLabel(status: number): string {
    const key = status == 2 ? 'occupiedRooms' : status == 3 ? 'needsPrep' : status == 4 ? 'outOfService' : 'vacantRooms'
    return this.getTranslation(key)
  }

  // English words that come from the old page logic, shown in Arabic when the page is Arabic
  tr(en: string): string {
    if (!this.isRtl()) { return en }
    const m: any = {
      "Rooms": "الغرف", "ROOMS": "الغرف", "Room Service Orders": "طلبات خدمة الغرف", "Cleanup Orders": "طلبات التنظيف",
      "Laundry Orders": "طلبات المغسلة", "CheckOut Orders": "طلبات المغادرة", "Restaurant Orders": "طلبات المطعم",
      "SOS Orders": "نداءات الاستغاثة", "Vacant Rooms": "الغرف الشاغرة", "Occupied Rooms": "الغرف المشغولة",
      "Out Of Service Rooms": "غرف خارج الخدمة", "Vacant Not Ready Rooms": "غرف شاغرة تحتاج تحضير",
      "Rooms Power Status": "حالة طاقة الغرف", "Rooms Curtain Status": "حالة الستائر", "Rooms Door Status": "حالة الأبواب",
      "Gateway Status": "حالة البوابات", "Lock Battery And Sensor Status": "بطارية القفل والحساس",
      "Door": "الباب", "Power": "الطاقة", "Shutter": "الستارة", "Curtain": "الستارة", "AC": "المكيف",
      "Open": "مفتوح", "Closed": "مغلق", "Close": "إغلاق", "Off": "مطفأ", "On": "يعمل", "By Card": "بالبطاقة",
      "Cancel restaurant order": "إلغاء طلب المطعم"
    }
    return m[en] || en
  }

  guestInitials(): string {
    const r: any = this.SelectedRoomReservation
    if (r == null) {
      return ''
    }
    return ((r.ClientFirstName || '').charAt(0) + (r.ClientLastName || '').charAt(0)).toUpperCase()
  }

  isRtl(): boolean {
    return this.LANGUAGE == Languages.ar
  }

  get totalRooms(): number {
    return this.vacant + this.occupied + this.vacantx + this.oos
  }

  pct(n: number): number {
    const t = this.totalRooms
    return t > 0 ? Math.round(n * 1000 / t) / 10 : 0
  }

  get openOrdersCount(): number {
    const m: any = this.messaging
    return (m.checkoutcounts || 0) + (m.roomservicecount || 0) + (m.cleanupcount || 0) + (m.laundrycount || 0) + (m.restaurantcount || 0)
  }

  private todayKey(): string {
    const d = new Date()
    const two = (n: number) => (n < 10 ? '0' : '') + n
    return d.getFullYear() + '-' + two(d.getMonth() + 1) + '-' + two(d.getDate())
  }

  private dayOf(value: any): string {
    return value == null ? '' : String(value).replace('T', ' ').substring(0, 10)
  }

  // the reservations that are in the rooms now, as a flat list
  private inHouse(): Reservation[] {
    const list: Reservation[] = []
    for (const floor of this.RESERVATIONS || []) {
      for (const r of floor || []) {
        if (r != null && r.id != 0) {
          list.push(r)
        }
      }
    }
    return list
  }

  // guests who arrived today
  get arrivedToday(): number {
    const today = this.todayKey()
    return this.inHouse().filter(r => this.dayOf(r.StartDate) == today).length
  }

  // everyone expected today: the ones who arrived and the upcoming reservations of today
  get expectedToday(): number {
    const today = this.todayKey()
    return this.arrivedToday + this.upcomingList.filter(r => this.dayOf(r.StartDate) == today).length
  }

  // guests who leave today (still in the rooms)
  get dueOutToday(): number {
    const today = this.todayKey()
    return this.inHouse().filter(r => this.dayOf(r.EndDate) == today).length
  }

  loadUpcoming() {
    this.client.get<any>(AppComponent.apiUrlReservation + "getUpcomingReservations").subscribe({
      next: (result) => { this.upcomingList = result.reservations || [] },
      error: () => { }
    })
  }

  signOut() {
    this.x()
  }
  issuersRef
  cardIssuers: CardIssuer[] = []
  cardIssuer: CardIssuer
  cardIssuersVisibility = false
  powerSaver = false
  controllers:Controller[] = []
  fb:FirebaseDB


  constructor(
    public dialog: MatDialog,
    public log: LoginPageComponent,
    public client: HttpClient,
    public messaging: MessagingService,
    private router: Router,
    public me: MessagingService,
    public db: AngularFireDatabase,
    private session: SessionService,
  ) {
    this.fb = new FirebaseDB(db,localStorage.getItem("Hotel"))
    this.issuersRef = this.fb.getIssuersReference()
    this.SelectedRoomReservation = new Reservation(0,0,0,0,0,0,"","","",0,"",0,0,0,"","","",0,0,"",0)
    this.cardIssuer = new CardIssuer("","",false,true,"",this.db)
    this.RedColor = AppComponent.RedColor
    this.GreenColor = AppComponent.GreenColor
    this.GrayColor = AppComponent.GrayColor
    this.BlueColor = AppComponent.BlueColor
    this.DarkColor = AppComponent.DarkColor
    this.LightColor = AppComponent.LightColor
    this.selectedRoom = new ROOMCLASS()
    this.GetDialog = null
    this.tutorial = null
    if (localStorage.getItem('Language') == null) {
      localStorage.setItem("Language", "1");
    }
    if (localStorage.getItem("CurrentMode") == null) {
      localStorage.setItem("CurrentMode", "0")
    }
    if (localStorage.getItem("Zoom") == null) {
      localStorage.setItem("Zoom", "0")
    }
    this.MyTexts = new Texts()
    this.translates = new Translates()
    addEventListener("unload", this.x)
    this.audio.src = "./assets/sound/sos.mp3"
    this.audio.load()
    let refresh = localStorage.getItem("refresh")
    if (refresh != null) {
      if (refresh == "1") {
        this.router.navigate(['login'])
        localStorage.setItem("refresh", "0")
      }
    }
  }

  ngOnInit(): void {
    if (AppComponent.FirstUse) {
      this.firstBoot()
      this.setFirstUse()
    }
    else {
      if (localStorage.getItem('RoomsChanged') != null) {
        if (localStorage.getItem('RoomsChanged') == "0") {
          this.roomsNotChanged()
        }
        else if (localStorage.getItem('RoomsChanged') == "1") {
          this.roomsAreChanged()
          localStorage.setItem('RoomsChanged', '0')
        }
      }
    }
    this.roomMapSub = ShellComponent.roomMapClicked.subscribe(() => this.setMainPageAfterBack())
    this.loadUpcoming()
    this.upcomingTimer = setInterval(() => this.loadUpcoming(), 60000)
    this.setDefaultLanguage()
    let vvv = encodeURIComponent("https://checkin-grms.com/apps/HouseKeeping.apk")
    this.QRCodeUrl = AppComponent.qrCodeUrl+vvv+"&size=120x120"
    this.getCardIssuers()
    this.GetIsControllerWorking()
    this.CheckControllerWorking()
    // the browser asks once (it needs a click) to show the notices of the control devices
    try {
      if ('Notification' in window && Notification.permission == 'default') {
        document.addEventListener('click', () => Notification.requestPermission(), { once: true })
      }
    }
    catch (e) {
    }
  }

  // the numbers on the side menu (it lives in the frame of the pages)
  ngDoCheck() {
    ShellComponent.badgeRooms = this.totalRooms
    ShellComponent.badgeOrders = this.openOrdersCount
  }

  ngOnDestroy() {
    this.roomMapSub?.unsubscribe()
    if (this.upcomingTimer != null) {
      clearInterval(this.upcomingTimer)
      this.upcomingTimer = null
    }
    if (this.controllerTimer != null) {
      clearInterval(this.controllerTimer)
      this.controllerTimer = null
    }
    if (this.controllersSub != null) {
      this.controllersSub.unsubscribe()
      this.controllersSub = null
    }
  }

  // called to check if this is the first main page boot or it is a back from other pages
  setFirstUse() {
    if (localStorage.getItem("FirstUse") == "1") {
      AppComponent.FirstUse = false
      localStorage.setItem("FirstUse", "0")
    }
  }
  // called on first boot
  firstBoot() {
    let body = document.querySelector('body')
      body != null ? body.style.backgroundColor = "white" : null
      this.router.events.pipe(filter((rs): rs is NavigationEnd => rs instanceof NavigationEnd)).subscribe(event => {
          if (event.id === 1 && event.url === event.urlAfterRedirects) {
            this.router.navigate(["mainPage"]);
          }
        });
      this.getServiceEmps()
      this.getServerDevice()
      this.getAllBuildings()
      this.getFacilities()
      this.getProjectVariables()
      this.SetPermissions()
      localStorage.setItem('RoomsChanged', '0')
  }
  // called on back to main page without any changes done on rooms
  roomsNotChanged() {
    this.Rooms = AppComponent.Rooms
    this.Buildings = AppComponent.Buildings
    this.Floors = AppComponent.Floors
    this.AllFloors = AppComponent.AllFloors
    this.Facilities = AppComponent.Facilities
    this.RoomssList = AppComponent.RoomssList
    this.RoomTypes = AppComponent.RoomTypes
    this.SuitesList = AppComponent.SuitesList
    this.Suites = AppComponent.Suites
    this.RESERVATIONS = AppComponent.RESERVATIONS
    this.FloorsVisible = AppComponent.FloorsVisible
    this.selectedRoom = this.Rooms[0][0]
    this.SelectedRooms[0] = this.selectedRoom
    this.SelectedRooms[1] = this.selectedRoom
    this.selectedBuilding == "all"
    this.selectedFloor0 == "all"
    this.getProjectVariables()
    this.SetPermissions()
    this.getRoomTypes()
    this.setRoomsListiner()
  }
  // called on back to main page with any change done on rooms
  roomsAreChanged() {
    this.getAllBuildings()
    this.getFacilities()
    this.getProjectVariables()
    this.SetPermissions()
    let body = document.getElementsByTagName('body')
    for (let u = 0; u < body.length; u++) {
      body[u].style.fontFamily = "serif"
    }
    localStorage.setItem('RoomsChanged', '0')
  }

  method1CallForClick(room:ROOMCLASS) {
    this.isSingleClick = true
    setTimeout(() => {
      if (this.isSingleClick) {
        this.SelectedRooms[0] = this.selectedRoom
        this.selectedRoom = room
        this.SelectedRooms[1] = this.selectedRoom
        this.setTheSelectedRoom()
        this.getRoomStatus(this.selectedRoom)
        this.setRoomReservation(room)
        this.setSelectedRoomDevices(room)
      }
    }, 200)
  }

  method1CallForClickSuite(suite:any) {
    let dconf = new MatDialogConfig()
    dconf.data = suite
    dconf.width = "50%"
    let d = this.dialog.open(SelectSuiteRoomComponent, dconf)
    d.afterClosed().subscribe(data => {
      if (data != null || data != undefined) {
        this.SelectedRooms[0] = this.selectedRoom
        this.selectedRoom = data
        this.SelectedRooms[1] = this.selectedRoom
        this.setTheSelectedRoom()
        this.getRoomStatus(this.selectedRoom)
        this.setSuiteReservation(suite)
      }
    })
  }

  // the hotel is linked to a PMS: its reservations are made, extended and ended there
  get pmsLinked(): boolean {
    return !!(AppComponent.ProjectVariables && AppComponent.ProjectVariables.pms_linked)
  }

  method2CallForDblClick(room :any) {
    this.isSingleClick = false
    let ROOM = room
    if (this.pmsLinked && ROOM.roomStatus == 1) {
      this.dialog.open(UserDialogComponent, { data: { title: "Managed in the PMS", theMessage: "The reservations of this hotel are made in the PMS. The room is taken when the guest checks in there." } })
    }
    else if (ROOM.roomStatus == 1) {
      let dconf = new MatDialogConfig()
      dconf.data = room
      dconf.panelClass = 'full-screen-modal'
      dconf.maxWidth = '100vw'
      dconf.maxHeight = '100vh'
      dconf.minWidth = '40%'
      dconf.width='40%'
      let d = this.dialog.open(BookRoomComponent, dconf)
      d.afterClosed().subscribe((data)=>{
        if (data != null && data != undefined) {
          this.SelectedRoomReservation = data
        }
      })
    }
    else if (ROOM.roomStatus == 2) {
      this.dialog.open(UserDialogComponent, { data: { title: "Room " + ROOM.RoomNumber + " is Occupied", theMessage: "Room " + ROOM.RoomNumber + " is Already Occupied" } })
    }
    else if (ROOM.roomStatus == 3) {
      this.dialog.open(UserDialogComponent, { data: { title: "Room " + ROOM.RoomNumber + " is Not Ready", theMessage: "Room " + ROOM.RoomNumber + " is Not Yet Ready" } });
    }
    else if (ROOM.roomStatus == 4) {
      this.dialog.open(UserDialogComponent, { data: { title: "Room " + ROOM.RoomNumber + " is Out Of Service", theMessage: "Room " + ROOM.RoomNumber + " is Out Of Service" } });
    }

  }

  setMainPageAfterBack() {
    this.Rooms = []
    this.Rooms = AppComponent.Rooms;
    this.Cleanuphidden = false;
    this.Checkouthidden = false;
    this.Laundryhidden = false;
    this.RoomServicehidden = false;
    this.SOShidden = false;
    this.Restauranthidden = false;
    this.vacantHidden = false;
    this.occupiedHidden = false;
    this.oosHidden = false;
    this.powerHidden = false;
    this.vacantxHidden = false;
    this.curtainHidden = false;
    this.doorHidden = false;
    this.gatewayhidden = false;
    this.batteryStatus = false;
    this.mainRoomsList = true;
    this.current = "ROOMS";
    let x = document.getElementById('buttonsMenu')
    let btns : any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'mainBtn') {
        btns[h].style.opacity = "0.5"
      } else {
        btns[h].style.opacity = "1"
      }
    }
  }

  getRoomServiceOrders() {
    let L = 0;
    for (let i = 0; i < this.Rooms.length; i++) {
      let x = [];
      for (let j = 0; j < this.Rooms[i].length; j++) {
        if (this.Rooms[i][j].RoomService > 0) {
          L++;
        }
        x[j] = this.Rooms[i][j];

      }
      this.RoomServiceorders[i] = x;
    }
    this.messaging.roomservicecount = L;
  }

  showRoomServiceOrders() {
    this.SOShidden = false;
    this.Cleanuphidden = false;
    this.Laundryhidden = false;
    this.Checkouthidden = false;
    this.RoomServicehidden = true;
    this.Restauranthidden = false;
    this.mainRoomsList = false;
    this.vacantHidden = false;
    this.occupiedHidden = false;
    this.oosHidden = false;
    this.vacantxHidden = false;
    this.powerHidden = false;
    this.curtainHidden = false;
    this.doorHidden = false;
    this.gatewayhidden = false;
    this.batteryStatus = false;
    this.current = "Room Service Orders";
    let x = document.getElementById('buttonsMenu')
    let btns : any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'roomserviceBtn') {
        btns[h].style.opacity = "0.7"
      } else {
        btns[h].style.opacity = "1"
      }
    }

  }

  getCleanupOrders() {
    let L = 0;
    for (let i = 0; i < this.Rooms.length; i++) {
      let x = [];
      for (let j = 0; j < this.Rooms[i].length; j++) {
        if (this.Rooms[i][j].Cleanup > 0) {
          L++;
        }
        x[j] = this.Rooms[i][j];
      }
      this.Cleanuporders[i] = x;
    }
    this.messaging.cleanupcount = L;
  }

  showCleanupOrders() {
    this.SOShidden = false;
    this.Cleanuphidden = true;
    this.Laundryhidden = false;
    this.Checkouthidden = false;
    this.RoomServicehidden = false;
    this.Restauranthidden = false;
    this.mainRoomsList = false;
    this.vacantHidden = false;
    this.occupiedHidden = false;
    this.oosHidden = false;
    this.vacantxHidden = false;
    this.powerHidden = false;
    this.curtainHidden = false;
    this.doorHidden = false;
    this.gatewayhidden = false;
    this.batteryStatus = false;
    this.current = "Cleanup Orders";
    let x = document.getElementById('buttonsMenu')
    let btns : any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'cleanupBtn') {
        btns[h].style.opacity = "0.7"
      } else {
        btns[h].style.opacity = "1"
      }
    }
  }

  getLaundryOrders() {
    let L = 0;
    for (let i = 0; i < this.Rooms.length; i++) {
      let x = [];
      for (let j = 0; j < this.Rooms[i].length; j++) {
        if (this.Rooms[i][j].Laundry > 0) {
          L++;
        }
        x[j] = this.Rooms[i][j];
      }
      this.Laundryorders[i] = x;
    }
    this.messaging.laundrycount = L;
  }

  showLaundryOrders() {
    this.SOShidden = false;
    this.Cleanuphidden = false;
    this.Laundryhidden = true;
    this.Checkouthidden = false;
    this.RoomServicehidden = false;
    this.Restauranthidden = false;
    this.mainRoomsList = false;
    this.vacantHidden = false;
    this.occupiedHidden = false;
    this.oosHidden = false;
    this.vacantxHidden = false;
    this.powerHidden = false;
    this.curtainHidden = false;
    this.doorHidden = false;
    this.gatewayhidden = false;
    this.batteryStatus = false;
    this.current = "Laundry Orders";
    let x = document.getElementById('buttonsMenu')
    let btns : any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'laundryBtn') {
        btns[h].style.opacity = "0.7"
      } else {
        btns[h].style.opacity = "1"
      }
    }
  }

  getCheckOutOrders() {
    let L = 0;
    for (let i = 0; i < this.Rooms.length; i++) {
      let x = [];
      for (let j = 0; j < this.Rooms[i].length; j++) {
        if (this.Rooms[i][j].Checkout > 0) {
          L++;
        }
        x[j] = this.Rooms[i][j];
      }
      this.Checkoutorders[i] = x;
    }
    this.messaging.checkoutcounts = L;
  }

  showCheckOutOrders() {
    this.SOShidden = false;
    this.Cleanuphidden = false;
    this.Laundryhidden = false;
    this.Checkouthidden = true;
    this.RoomServicehidden = false;
    this.Restauranthidden = false;
    this.mainRoomsList = false;
    this.vacantHidden = false;
    this.occupiedHidden = false;
    this.oosHidden = false;
    this.vacantxHidden = false;
    this.powerHidden = false;
    this.curtainHidden = false;
    this.doorHidden = false;
    this.gatewayhidden = false;
    this.batteryStatus = false;
    this.current = "CheckOut Orders";
    let x = document.getElementById('buttonsMenu')
    let btns :any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'checkoutBtn') {
        btns[h].style.opacity = "0.7"
      } else {
        btns[h].style.opacity = "1"
      }
    }
  }

  getRestaurantOrders() {
    let L = 0;
    for (let i = 0; i < this.Rooms.length; i++) {
      let x = [];
      for (let j = 0; j < this.Rooms[i].length; j++) {
        if (this.Rooms[i][j].Restaurant > 0) {
          L++;
        }
        x[j] = this.Rooms[i][j];
      }
      this.Restaurantorders[i] = x;
    }
    this.messaging.restaurantcount = L;
  }

  showRestaurantOrders() {
    this.SOShidden = false;
    this.Cleanuphidden = false;
    this.Laundryhidden = false;
    this.Checkouthidden = false;
    this.RoomServicehidden = false;
    this.Restauranthidden = true;
    this.mainRoomsList = false;
    this.vacantHidden = false;
    this.occupiedHidden = false;
    this.oosHidden = false;
    this.vacantxHidden = false;
    this.powerHidden = false;
    this.curtainHidden = false;
    this.doorHidden = false;
    this.gatewayhidden = false;
    this.batteryStatus = false;
    this.current = "Restaurant Orders";
    let x = document.getElementById('buttonsMenu')
    let btns :any
    x != null ? btns =  x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'restaurantBtn') {
        btns[h].style.opacity = "0.7"
      } else {
        btns[h].style.opacity = "1"
      }
    }
  }

  getSosOrders() {
    let L = 0;
    for (let i = 0; i < this.Rooms.length; i++) {
      let x = [];
      for (let j = 0; j < this.Rooms[i].length; j++) {
        if (this.Rooms[i][j].SOS > 0) {
          L++;
        }
        x[j] = this.Rooms[i][j];
      }
      this.SOSorders[i] = x;
    }
    this.messaging.soscount = L;

  }

  showSosOrders() {
    this.SOShidden = true;
    this.Cleanuphidden = false;
    this.Laundryhidden = false;
    this.Checkouthidden = false;
    this.RoomServicehidden = false;
    this.Restauranthidden = false;
    this.mainRoomsList = false;
    this.vacantHidden = false;
    this.occupiedHidden = false;
    this.oosHidden = false;
    this.vacantxHidden = false;
    this.powerHidden = false;
    this.curtainHidden = false;
    this.doorHidden = false;
    this.gatewayhidden = false;
    this.batteryStatus = false;
    this.current = "SOS Orders";
    let x = document.getElementById('buttonsMenu')
    let btns :any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'sosBtn') {
        btns[h].style.opacity = "0.7"
      } else {
        btns[h].style.opacity = "1"
      }
    }
  }

  convertMillisToDateAndTime(x:any) {
    let y = parseInt(x);
    var date = new Date(y);
    let sdate = date.toLocaleString();
    return sdate;
  }

  async getAllBuildings() {
    let url = AppComponent.apiUrlRoomsManagement + "getbuildings"
    this.client.get<BUILDING[]>(url).subscribe({next:(result)=>{
      this.Buildings = result
      AppComponent.Buildings = this.Buildings
      for (let i=0;i<this.Buildings.length;i++) {
        this.AllBuildings.push(this.Buildings[i].buildingName)
      }
      this.getAllFloors()
    },error:(e)=>{

    }})
    // let data = await BUILDING.getAllBuildings()
    // if (data != undefined) {
    //   this.Buildings = data;
    //   AppComponent.Buildings = this.Buildings
    //   for (let i=0;i<this.Buildings.length;i++) {
    //     this.AllBuildings.push(this.Buildings[i].buildingName)
    //   }
    //   this.getAllFloors()
    // }
    // else {
    //   this.dialog.open(UserDialogComponent, { data: { title: "no buildings", theMessage: "no buildings available in this project" } })
    // }
  }

  async getAllFloors() {
    let data = await FLOOR.getAllFloors()
    if (data != undefined) {
      this.Floors = data
      AppComponent.Floors = this.Floors
      for (let i=0;i<this.Floors.length;i++) {
        this.AllFloors.push(this.Floors[i].floorNumber.toString())
        this.Floors[i].isCollapse = true    // the floors start open: the rooms are seen at once
        this.FloorsVisible[i] = true
      }
      AppComponent.AllFloors = this.AllFloors
      AppComponent.FloorsVisible = this.FloorsVisible
      this.getAllRooms()
    }
    else {
      this.dialog.open(UserDialogComponent, { data: { title: "no floors", theMessage: "no floors available in this project" } });
    }

  }

 async getAllRooms() {
    let data = await ROOMCLASS.getRoomsFromServer()
    if (data != undefined) {
        for (let i=0;i<this.Floors.length;i++) {
          this.RESERVATIONS[i] = []
          this.RoomssList[i] = []
          let index = 0
          for (let j=0;j<data.length;j++) {
            if (this.Floors[i].id == data[j].floor_id) {
              this.RoomssList[i][index] = data[j]
              this.RESERVATIONS[i][index] = new Reservation(0,0,0,0,0,0,"","","",0,"",0,0,0,"","","",0,0,"",0)
              index++
            }
          }
        }
        AppComponent.RoomssList = this.RoomssList
        AppComponent.RESERVATIONS = this.RESERVATIONS
        for (let i=0;i<this.RoomssList.length;i++) {
          this.FireBaseRooms[i] = [];
          for (let j = 0;j<this.RoomssList[i].length;j++) {
            this.FireBaseRooms[i][j] = this.db.database.refFromURL(AppComponent.firebaseDatabaseUrl + "/" + localStorage.getItem("Hotel") + "/Rooms/B" + this.RoomssList[i][j].Building + "/F" + this.RoomssList[i][j].Floor + "/R" + this.RoomssList[i][j].RoomNumber)
          }
        }

        this.getSuites()
    }
    else {
      this.dialog.open(UserDialogComponent, { data: { title: "no rooms", theMessage: "no rooms available in this project" } });
    }
  }

  async getSuites() {
    let url = AppComponent.apiUrlRoomsManagement + "getSuites"
    this.client.get<SUITECLASS[]>(url).subscribe({next:(result)=>{
      
      let rr = result
      if (rr != undefined) {
        for (let i=0; i<this.Floors.length; i++) {
          this.SuitesList[i] = []
          let index = 0
          for (let j=0; j<rr.length; j++) {
            if (this.Floors[i].id == rr[j].FloorId) {
              this.SuitesList[i][index] = rr[j]
              index++
            }
          }
        }
        AppComponent.SuitesList = this.SuitesList
        for (let i = 0; i < this.SuitesList.length; i++) {
          this.Suites[i] = []
          for (let j = 0; j < this.SuitesList[i].length; j++) {
              this.FireBaseSuites[i] = []
              this.FireBaseSuites[i][j] = this.db.database.refFromURL(AppComponent.firebaseDatabaseUrl + "/" + localStorage.getItem("Hotel") + "/Rooms/B" + this.SuitesList[i][j].Building + "/F" + this.SuitesList[i][j].Floor+ "/S" + this.SuitesList[i][j].SuiteNumber);
            }
        }
      }
      this.getRoomsStatus()
      this.setRoomsListiner()
      this.getRoomTypes()
    },error:(e)=>{
    }})
  }

  async getRoomTypes() {
    let data = await ROOMCLASS.getRoomTypes()
    if (data != undefined) {
      this.RoomTypes = data
      AppComponent.RoomTypes = this.RoomTypes
    }
  }

  getRoomStatus(room:ROOMCLASS) {
    if (this.selectedRoom.Cleanup > 0) { this.cleanupIcon = false } else { this.cleanupIcon = true }
    if (this.selectedRoom.DND > 0) { this.dndIcon = false } else { this.dndIcon = true }
    if (this.selectedRoom.Laundry > 0) { this.laundryIcon = false } else { this.laundryIcon = true }
    if (this.selectedRoom.Restaurant > 0) { this.restaurantIcon = false } else { this.restaurantIcon = true }
    if (this.selectedRoom.SOS > 0) { this.sosIcon = false } else { this.sosIcon = true }
    if (this.selectedRoom.RoomService > 0) { this.roomserviceIcon = false } else { this.roomserviceIcon = true }
    if (this.selectedRoom.Checkout > 0) { this.checkoutIcon = false } else { this.checkoutIcon = true }
    if (this.selectedRoom.Cleanup == 0 && this.selectedRoom.DND == 0 && this.selectedRoom.Laundry == 0 && this.selectedRoom.Restaurant == 0 && this.selectedRoom.SOS == 0 && this.selectedRoom.RoomService == 0 && this.selectedRoom.Checkout == 0) {this.roomOrders = "block"}
    else { this.roomOrders = "none" }
    this.selectedRoomHidden = "block"
    if (room.roomStatus == 2) {
      this.guestInfo = true
    }
    else {
      this.guestInfo = false
    }
  }

  async getRoomReservation(room:ROOMCLASS) {
    let url = AppComponent.apiUrlReservation + "getRoomReservation"
    let params = new FormData()
    params.append("room_number", room.RoomNumber)
    params.append("reservation_id", room.ReservationNumber)
    let res = await AppComponent.httpCaler.post<any>(url,params).toPromise()
    if (res.result = "success") {
      for (let i = 0 ; i < this.Rooms.length;i++) {
        for (let j = 0 ; j < this.Rooms[i].length;j++) {
          if (room.id == this.Rooms[i][j].id) {
            this.RESERVATIONS[i][j] = res.reservation
            this.SelectedRoomReservation = this.RESERVATIONS[i][j]
            break
          }
        }
      }
    }
  }

  async getSuiteReservation(suite:SUITECLASS,room:ROOMCLASS) {
    let url = AppComponent.apiUrlReservation + "getSuiteReservation"
    let params = new FormData()
    params.append("suite_number", suite.SuiteNumber.toString())
    params.append("reservation_id", room.ReservationNumber)
    let res = await AppComponent.httpCaler.post<any>(url,params).toPromise()
    if (res.result = "success") {
      this.SelectedRoomReservation = res.reservation
      let index = 0
      for (let i = 0; i < AppComponent.Rooms.length; i++) {
        for (let j = 0; j < AppComponent.Rooms[i].length; j++) {
          if (AppComponent.Rooms[i][j].SuiteId == suite.id) {
            this.RESERVATIONS[i][j] = this.SelectedRoomReservation
            index++
          }
        }
      }
    }
    else {
      this.dialog.open(UserDialogComponent, { data: { title: 'Error', theMessage: 'error getting suite reservation ' + res.error } })
    }
}

  setRoomReservation(room:ROOMCLASS) {
    for (let i = 0 ; i < this.Rooms.length;i++) {
      for (let j = 0 ; j < this.Rooms[i].length;j++) {
          if (this.Rooms[i][j].id == room.id) {
            if (this.Rooms[i][j].roomStatus == 2) {
              if (this.RESERVATIONS[i][j] != null && this.RESERVATIONS[i][j] != undefined && this.RESERVATIONS[i][j].id != 0) {
                if (this.RESERVATIONS[i][j].id == room.ReservationNumber) {
                  this.SelectedRoomReservation = this.RESERVATIONS[i][j]
                }
                else {
                  this.getRoomReservation(room)
                }
              }
              else {
                this.getRoomReservation(room)
              }
            }
            else {
              this.SelectedRoomReservation = new Reservation(0,0,0,0,0,0,"","","",0,"",0,0,0,"","","",0,0,"",0)
            }
            break
          }
      }
    }
  }

  setSuiteReservation(suite:SUITECLASS) {
    for (let i = 0 ; i < this.Rooms.length;i++) {
      for (let j = 0 ; j < this.Rooms[i].length;j++) {
          if (this.Rooms[i][j].SuiteId == suite.id) {
            if (this.Rooms[i][j].roomStatus == 2) {
              if (this.RESERVATIONS[i][j] != null && this.RESERVATIONS[i][j] != undefined && this.RESERVATIONS[i][j].id != 0) {
                if (this.RESERVATIONS[i][j].id == this.Rooms[i][j].ReservationNumber) {
                  this.SelectedRoomReservation = this.RESERVATIONS[i][j]
                }
                else {
                  this.getSuiteReservation(suite,this.Rooms[i][j])
                }
              }
              else {
                this.getSuiteReservation(suite,this.Rooms[i][j])
              }
            }
            else {
              this.SelectedRoomReservation = new Reservation(0,0,0,0,0,0,"","","",0,"",0,0,0,"","","",0,0,"",0)
            }
            break
          }
      }
    }

  }

  addUserDialog() {
    this.dialog.open(AddUserComponent)
  }

  deleteUserDialog() {
    this.dialog.open(RemoveUserComponent)
  }

  showallusers() {
    this.router.navigate(['allUsers']);
  }

  async openDoor() {
    let ROOM = this.selectedRoom
    let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
    if (ROOM.online == 0) {
        ROOM_MESSAGE_REF.set(this.translates.getTranslation("roomIsOffline",this.LANGUAGE))
        setTimeout(()=>{
          ROOM_MESSAGE_REF.set("")
        },1000*3)
        return
    }
    let ROOM_LOADING_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/loading")
    let URL = AppComponent.apiUrlRoomsManagement + "addUserDoorOpen"
    const formData = new FormData()
    formData.append('room_id', this.selectedRoom.id)
    formData.append('user_id', AppComponent.theUser.id)

    ROOM_LOADING_REF.set(1)
    this.client.post<any>(URL,formData).subscribe({next:(result)=>{
      if (result.result == "success") {
        let times = 0
        let LockRef = this.db.object("/"+localStorage.getItem("Hotel")+"/Devices/"+ROOM.RoomNumber+"/"+ROOM.RoomNumber+"Lock/1")
        LockRef.set(1)
        var timerMain: string | number | NodeJS.Timeout | null | undefined = null
        let RR = LockRef.valueChanges().subscribe({next:(result)=>{
          times++
          if (result == 1) {
            ROOM_MESSAGE_REF.set("open order sent")
            timerMain = setTimeout(()=>{
              ROOM_MESSAGE_REF.set("open failed")
              ROOM_LOADING_REF.set(0)
              if (timerMain != null) {
                clearTimeout(timerMain)
              }
              let timer0 = setTimeout(()=>{
                ROOM_MESSAGE_REF.set("")
                clearTimeout(timer0)
              },1000*6)

            },1000*10)
          }
          else if (result == 0)  {
            if (timerMain != null) {
              clearTimeout(timerMain)
            }
            ROOM_LOADING_REF.set(0)
            ROOM_MESSAGE_REF.set("Door Open")
            let timer = setTimeout(()=>{
              ROOM_MESSAGE_REF.set("")
              clearTimeout(timer)
            },1000*6)
            RR.unsubscribe()
          }
        },error:(error)=>{
          ROOM_LOADING_REF.set(0)
          ROOM_MESSAGE_REF.set(error)
          let timer = setTimeout(()=>{
            ROOM_MESSAGE_REF.set("")
            clearTimeout(timer)
          },1000*6)
        }})
      }
      else {
        ROOM_LOADING_REF.set(0)
        ROOM_MESSAGE_REF.set(result.error)
        let timer = setTimeout(()=>{
          ROOM_MESSAGE_REF.set("")
          clearTimeout(timer)
        },1000*6)
      }
    },error:(error)=>{
      ROOM_LOADING_REF.set(0)
      ROOM_MESSAGE_REF.set(error)
      let timer = setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
        clearTimeout(timer)
      },1000*6)
    }})

    // this.client.post(URL, formData).toPromise().then(data => {
    //   if (data == 1) {
    //     let url = AppComponent.URL + "getRoomToken.php?roomNumber=" + this.selectedRoom.RoomNumber + "&Hotel=" + localStorage.getItem("HotelId");
    //     this.client.get(url).subscribe(data => {
    //       let str = JSON.stringify(data);
    //       let arr = JSON.parse(str);
    //       let msgurl = "https://fcm.googleapis.com/fcm/send";
    //       const headers: HttpHeaders = new HttpHeaders({
    //         'Content-Type': 'application/json',
    //         'Authorization': 'key=' + '<removed: the old FCM key>'
    //       });
    //       let options = {
    //         headers: headers
    //       }
    //       let TOKEN = null
    //       if (MainPageComponent.ServerDeviceStatus == 1) {
    //         if (MainPageComponent.ServerDeviceToken != null) {
    //           TOKEN = MainPageComponent.ServerDeviceToken
    //         }
    //         else {
    //           TOKEN = arr[0].token
    //         }
    //       }
    //       else {
    //         TOKEN = arr[0].token
    //       }
    //       let x = {
    //         "to": TOKEN,
    //         "data": { "title": "opendoor", "room": this.selectedRoom.RoomNumber }
    //       };

    //       this.client.post(msgurl, x, options).subscribe(res => {
    //         this.dialog.closeAll();

    //         this.dialog.open(UserDialogComponent, { data: { title: 'Door Opened', theMessage: 'Room ' + this.selectedRoom.RoomNumber + ' Door Opened Successfully' } });
    //       }, err => {
    //         this.dialog.closeAll();
    //         this.dialog.open(UserDialogComponent, { data: { title: 'Door Open Failed', theMessage: 'Room ' + this.selectedRoom.RoomNumber + ' Door Open Failed' } });
    //       });
    //     });
    //   }
    // })
  }

  setLockControlVisibility() {
    if (this.selectedRoom.lock == 0) {
      return false
    }
    else {
      return true
    }
  }

  setDoorSensorVisibility() {
    if (this.selectedRoom.DoorSensor == 0) {
      return false
    }
    else {
      return true
    }
  }

  setDoorDataVisibility() {
    if (this.setLockControlVisibility() && this.setDoorSensorVisibility()) {
      return true
    }
    else if (this.setLockControlVisibility() || this.setDoorSensorVisibility()) {
      return true
    }
    else {
      return false
    }
  }

  setPowerVisibility() {
    // if (this.selectedRoom.PowerSwitch == 0) {
    //   return false
    // }
    // else {
    //   return true
    // }
    return this.SelectedRoomDevices.power.power != 3
  }

  setShutterVisibility() {
    return this.SelectedRoomDevices.shutter.open != 2 && this.SelectedRoomDevices.shutter.close != 2
  }

  setCurtainVisibility() {
    if (this.selectedRoom.CurtainSwitch == 0) {
      return false
    }
    else {
      return true
    }
  }

  setACVisibility() {
    if (this.selectedRoom.Thermostat == 0) {
      return false
    }
    else {
      return true
    }
  }

  async powerOffRoom() {
    let ROOM = this.selectedRoom
    let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
    if (ROOM.online == 0) {
      ROOM_MESSAGE_REF.set(this.translates.getTranslation("roomIsOffline",this.LANGUAGE))
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },1000*3)
      return
    }
    if (this.selectedRoom != null) {
      if (this.selectedRoom.roomStatus == 2) {
        if (AppComponent.ProjectVariables.PoweroffClientIn == 0) {
          this.dialog.open(UserDialogComponent, { data: { title: 'Room Occupied Now', theMessage: 'Room ' + this.selectedRoom.RoomNumber + ' Is Ocupied Now Yow Can Not Power Off' } })
          return
        }
        else {
        let ROOM = ROOMCLASS.searchRoom(this.Rooms, this.selectedRoom.RoomNumber)
        if (ROOM.powerStatus == 0){
          this.dialog.open(UserDialogComponent, { data: { title: 'Room Power Off', theMessage: 'Room ' + this.selectedRoom.RoomNumber + ' Is already powered off' } })
          return
        }
        let ROOM_POWER_CONTROLLER = this.db.object("/" + localStorage.getItem("Hotel")+"/Devices"+"/"+ROOM.RoomNumber+"/"+ROOM.RoomNumber+"Power/1")
        let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
        let ROOM_LOADING_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/loading")
        let ROOM_POWERSTATUS_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/powerStatus")
        if (ROOM != null) {
          ROOM_LOADING_REF.set(1)
          let counter = 0
          let status = false
          ROOM_POWER_CONTROLLER.set(3)
          ROOM_POWER_CONTROLLER.set(0)
          let ref = ROOM_POWERSTATUS_REF.valueChanges().subscribe(async data=>{
          var timer
            if (counter == 0) {
              timer = setTimeout(()=>{
                ref.unsubscribe()
                ROOM_LOADING_REF.set(0)
                if (!status) {
                  ROOM_MESSAGE_REF.set(MessagesText.getpowerOffFailed())
                  setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
                }
              },(1000*10))
              // let formData = new FormData()
              // formData.append("room_id", ROOM.id.toString())
              // formData.append("my_token",AppComponent.MyToken)
              // let res = await AppComponent.httpCaler.post<any>(AppComponent.apiUrlReservation + "powerOffRoom", formData).toPromise()
              // if (res.result != "success") {
              //   ref.unsubscribe()
              //   status = true
              //   ROOM_LOADING_REF.set(0)
              //   ROOM_MESSAGE_REF.set(MessagesText.getpowerOffFailed())
              //   setTimeout(()=>{
              //     ROOM_MESSAGE_REF.set("")
              //   },1000*5)
              // }
              // else {
              //   timer = setTimeout(()=>{
              //     ref.unsubscribe()
              //     ROOM_LOADING_REF.set(0)
              //     if (!status) {
              //       ROOM_MESSAGE_REF.set(MessagesText.getpowerOffFailed())
              //       setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
              //     }
              //   },(1000*10))
              // }
            }
            if (counter > 0) {
              if (data == 0) {
                ref.unsubscribe()
                clearTimeout(timer)
                timer = null
                status = true
                ROOM_LOADING_REF.set(0)
                ROOM_MESSAGE_REF.set(MessagesText.getpowerOffSuccess())
                setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
              }
              else {
                ref.unsubscribe()
                clearTimeout(timer)
                timer = null
                status = true
                ROOM_LOADING_REF.set(0)
                ROOM_MESSAGE_REF.set(MessagesText.getpowerOffFailed())
                setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
              }
            }
            counter++
          })
        }
        }
      }
      else {
        let ROOM = ROOMCLASS.searchRoom(this.Rooms, this.selectedRoom.RoomNumber)
        if (ROOM.powerStatus == 0){
          this.dialog.open(UserDialogComponent, { data: { title: 'Room Power Off', theMessage: 'Room ' + this.selectedRoom.RoomNumber + ' Is already powered off' } })
          return
        }
        let ROOM_POWER_CONTROLLER = this.db.object("/" + localStorage.getItem("Hotel")+"/Devices"+"/"+ROOM.RoomNumber+"/"+ROOM.RoomNumber+"Power/1")
        let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
        let ROOM_LOADING_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/loading")
        if (ROOM != null) {
          ROOM_LOADING_REF.set(1)
          let counter = 0
          let status = false
          ROOM_POWER_CONTROLLER.set(3)
          ROOM_POWER_CONTROLLER.set(0)
          let ref = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/powerStatus").valueChanges().subscribe(async data=>{
          var timer
            if (counter == 0) {
              timer = setTimeout(()=>{
                ref.unsubscribe()
                ROOM_LOADING_REF.set(0)
                if (!status) {
                  ROOM_MESSAGE_REF.set(MessagesText.getpowerOffFailed())
                  setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
                }
              },(1000*10))
            }
            if (counter > 0) {
              if (data == 0) {
                ref.unsubscribe()
                clearTimeout(timer)
                timer = null
                status = true
                ROOM_LOADING_REF.set(0)
                ROOM_MESSAGE_REF.set(MessagesText.getpowerOffSuccess())
                setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
              }
              else {
                ref.unsubscribe()
                clearTimeout(timer)
                timer = null
                status = true
                ROOM_LOADING_REF.set(0)
                ROOM_MESSAGE_REF.set(MessagesText.getpowerOffFailed())
                setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
              }
            }
            counter++
          })
        }
      }
    }
    else{
      this.dialog.open(UserDialogComponent, { data: { title: 'select room', theMessage: 'select room first' } })
    }
  }

  async powerOnByCard() {
    let ROOM = this.selectedRoom
    let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
    if (ROOM.online == 0) {
      ROOM_MESSAGE_REF.set(this.translates.getTranslation("roomIsOffline",this.LANGUAGE))
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },1000*3)
      return
    }
    if (this.selectedRoom != null) {
      let ROOM = ROOMCLASS.searchRoom(this.Rooms, this.selectedRoom.RoomNumber)
      if (ROOM.powerStatus == 1){
        this.dialog.open(UserDialogComponent, { data: { title: 'Room Power bycard', theMessage: 'Room ' + this.selectedRoom.RoomNumber + ' Is already powered by card' } })
        return
      }
      let ROOM_POWER_CONTROLLER = this.db.object("/" + localStorage.getItem("Hotel")+"/Devices"+"/"+ROOM.RoomNumber+"/"+ROOM.RoomNumber+"Power/1")
      let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
      let ROOM_LOADING_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/loading")
      let ROOM_POWERSTATUS_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/powerStatus")
      if (ROOM != null) {
        ROOM_LOADING_REF.set(1)
        let counter = 0
        let status = false
        ROOM_POWER_CONTROLLER.set(3)
        ROOM_POWER_CONTROLLER.set(1)
        let ref = ROOM_POWERSTATUS_REF.valueChanges().subscribe(async data=>{
        var timer
          if (counter == 0) {
            timer = setTimeout(()=>{
              ref.unsubscribe()
              ROOM_LOADING_REF.set(0)
              if (!status) {
                ROOM_MESSAGE_REF.set(MessagesText.getpowerByCardFailed())
                setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
              }
            },(1000*10))
            if (data == 1) {
              ref.unsubscribe()
              clearTimeout(timer)
              timer = null
              status = true
              ROOM_LOADING_REF.set(0)
              ROOM_MESSAGE_REF.set(MessagesText.getpowerByCardSuccess())
              setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
          }
          if (counter > 0) {
            if (data == 1) {
              ref.unsubscribe()
              timer = null
              status = true
              ROOM_LOADING_REF.set(0)
              ROOM_MESSAGE_REF.set(MessagesText.getpowerByCardSuccess())
              setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
            else {
              ref.unsubscribe()
              timer = null
              status = true
              ROOM_LOADING_REF.set(0)
              ROOM_MESSAGE_REF.set(MessagesText.getpowerByCardFailed())
              setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
          }
          counter++
        })
      }
    }
    else{
      this.dialog.open(UserDialogComponent, { data: { title: 'select room', theMessage: 'select room first' } })
    }
  }

  async powerOn() {
    let ROOM = this.selectedRoom
    let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
    if (ROOM.online == 0) {
      ROOM_MESSAGE_REF.set(this.translates.getTranslation("roomIsOffline",this.LANGUAGE))
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },1000*3)
      return
    }
    if (this.selectedRoom != null) {
      let ROOM = ROOMCLASS.searchRoom(this.Rooms, this.selectedRoom.RoomNumber)
      if (ROOM.powerStatus == 2){
        this.dialog.open(UserDialogComponent, { data: { title: 'Room Power On', theMessage: 'Room ' + this.selectedRoom.RoomNumber + ' Is already powered on' } })
        return
      }
      let ROOM_POWER_CONTROLLER = this.db.object("/" + localStorage.getItem("Hotel")+"/Devices"+"/"+ROOM.RoomNumber+"/"+ROOM.RoomNumber+"Power/1")
      let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
      let ROOM_LOADING_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/loading")
      let ROOM_POWERSTATUS_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/powerStatus")
      if (ROOM != null) {
        ROOM_LOADING_REF.set(1)
        let counter = 0
        let status = false
        ROOM_POWER_CONTROLLER.set(3)
        ROOM_POWER_CONTROLLER.set(2)
        let ref = ROOM_POWERSTATUS_REF.valueChanges().subscribe(async data=>{
        var timer
        if (counter == 0) {
          timer = setTimeout(()=>{
            ref.unsubscribe()
            ROOM_LOADING_REF.set(0)
            if (!status) {
                ROOM_MESSAGE_REF.set(MessagesText.getpowerOnFailed())
                setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
          },(1000*10))
          if (data == 2) {
            ref.unsubscribe()
            clearTimeout(timer)
            timer = null
            status = true
            ROOM_LOADING_REF.set(0)
            ROOM_MESSAGE_REF.set(MessagesText.getpowerOnSuccess())
            setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
          }
        }
        if (counter == 1) {
            if (data == 2) {
              ref.unsubscribe()
              timer = null
              status = true
              ROOM_LOADING_REF.set(0)
              ROOM_MESSAGE_REF.set(MessagesText.getpowerOnSuccess())
              setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
        }
        else if (counter == 2) {
            if (data == 2) {
              ref.unsubscribe()
              timer = null
              status = true
              ROOM_LOADING_REF.set(0)
              ROOM_MESSAGE_REF.set(MessagesText.getpowerOnSuccess())
              setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
            else {
              ref.unsubscribe()
              timer = null
              status = true
              ROOM_LOADING_REF.set(0)
              ROOM_MESSAGE_REF.set(MessagesText.getpowerOnFailed())
              setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
        }
          counter++
        })
      }
    }
    else{
      this.dialog.open(UserDialogComponent, { data: { title: 'select room', theMessage: 'select room first' } })
    }
  }

  shutterOpen() {
    let ROOM = this.selectedRoom
    let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
    if (ROOM.online == 0) {
      ROOM_MESSAGE_REF.set(this.translates.getTranslation("roomIsOffline",this.LANGUAGE))
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },1000*3)
      return
    }
    if (this.selectedRoom != null) {
      let ROOM = ROOMCLASS.searchRoom(this.Rooms, this.selectedRoom.RoomNumber)
      // if (ROOM.powerStatus == 2){
      //   this.dialog.open(UserDialogComponent, { data: { title: 'Room Power On', theMessage: 'Room ' + this.selectedRoom.RoomNumber + ' Is already powered on' } })
      //   return
      // }
      let ROOM_SHUTTER_CONTROLLER_OPEN = this.db.object("/" + localStorage.getItem("Hotel")+"/Devices"+"/"+ROOM.RoomNumber+"/"+ROOM.RoomNumber+"Shutter1/1")
      let ROOM_SHUTTER_CONTROLLER_CLOSE = this.db.object("/" + localStorage.getItem("Hotel")+"/Devices"+"/"+ROOM.RoomNumber+"/"+ROOM.RoomNumber+"Shutter1/2")
      let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
      let ROOM_LOADING_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/loading")
      if (ROOM != null) {
        ROOM_LOADING_REF.set(1)
        let counter = 0
        let status = false
        ROOM_SHUTTER_CONTROLLER_OPEN.set(4)
        ROOM_SHUTTER_CONTROLLER_OPEN.set(1)
        let ref = ROOM_SHUTTER_CONTROLLER_OPEN.valueChanges().subscribe(async data=>{
          console.log(data)
        var timer
        if (counter == 0) {
          timer = setTimeout(()=>{
            ref.unsubscribe()
            ROOM_LOADING_REF.set(0)
            if (!status) {
                //ROOM_MESSAGE_REF.set(MessagesText.getpowerOnFailed())
                setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
          },(1000*10))
          if (data == 3) {
            ref.unsubscribe()
            clearTimeout(timer)
            timer = null
            status = true
            ROOM_LOADING_REF.set(0)
            //ROOM_MESSAGE_REF.set(MessagesText.getpowerOnSuccess())
            ROOM_SHUTTER_CONTROLLER_CLOSE.set(0)
            setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
          }
        }
        if (counter == 1) {
            if (data == 3) {
              ref.unsubscribe()
              timer = null
              status = true
              ROOM_LOADING_REF.set(0)
              //ROOM_MESSAGE_REF.set(MessagesText.getpowerOnSuccess())
              ROOM_SHUTTER_CONTROLLER_CLOSE.set(0)
              setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
        }
        else if (counter == 2) {
            if (data == 3) {
              ref.unsubscribe()
              timer = null
              status = true
              ROOM_LOADING_REF.set(0)
              ROOM_SHUTTER_CONTROLLER_CLOSE.set(0)
              //ROOM_MESSAGE_REF.set(MessagesText.getpowerOnSuccess())
              setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
            else {
              ref.unsubscribe()
              timer = null
              status = true
              ROOM_LOADING_REF.set(0)
              //ROOM_MESSAGE_REF.set(MessagesText.getpowerOnFailed())
              setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
        }
          counter++
        })
      }
    }
    else{
      this.dialog.open(UserDialogComponent, { data: { title: 'select room', theMessage: 'select room first' } })
    }
  }

  shutterClose() {
    let ROOM = this.selectedRoom
    let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
    if (ROOM.online == 0) {
      ROOM_MESSAGE_REF.set(this.translates.getTranslation("roomIsOffline",this.LANGUAGE))
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },1000*3)
      return
    }
    if (this.selectedRoom != null) {
      let ROOM = ROOMCLASS.searchRoom(this.Rooms, this.selectedRoom.RoomNumber)
      // if (ROOM.powerStatus == 2){
      //   this.dialog.open(UserDialogComponent, { data: { title: 'Room Power On', theMessage: 'Room ' + this.selectedRoom.RoomNumber + ' Is already powered on' } })
      //   return
      // }
      let ROOM_SHUTTER_CONTROLLER_OPEN = this.db.object("/" + localStorage.getItem("Hotel")+"/Devices"+"/"+ROOM.RoomNumber+"/"+ROOM.RoomNumber+"Shutter1/1")
      let ROOM_SHUTTER_CONTROLLER_CLOSE = this.db.object("/" + localStorage.getItem("Hotel")+"/Devices"+"/"+ROOM.RoomNumber+"/"+ROOM.RoomNumber+"Shutter1/2")
      let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
      let ROOM_LOADING_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/loading")
      if (ROOM != null) {
        ROOM_LOADING_REF.set(1)
        let counter = 0
        let status = false
        ROOM_SHUTTER_CONTROLLER_CLOSE.set(4)
        ROOM_SHUTTER_CONTROLLER_CLOSE.set(1)
        let ref = ROOM_SHUTTER_CONTROLLER_CLOSE.valueChanges().subscribe(async data=>{
          console.log(data)
        var timer
        if (counter == 0) {
          timer = setTimeout(()=>{
            ref.unsubscribe()
            ROOM_LOADING_REF.set(0)
            if (!status) {
                //ROOM_MESSAGE_REF.set(MessagesText.getpowerOnFailed())
                setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
          },(1000*10))
          if (data == 3) {
            ref.unsubscribe()
            clearTimeout(timer)
            timer = null
            status = true
            ROOM_LOADING_REF.set(0)
            ROOM_SHUTTER_CONTROLLER_OPEN.set(0)
            //ROOM_MESSAGE_REF.set(MessagesText.getpowerOnSuccess())
            setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
          }
        }
        if (counter == 1) {
            if (data == 3) {
              ref.unsubscribe()
              timer = null
              status = true
              ROOM_LOADING_REF.set(0)
              //ROOM_MESSAGE_REF.set(MessagesText.getpowerOnSuccess())
              ROOM_SHUTTER_CONTROLLER_OPEN.set(0)
              setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
        }
        else if (counter == 2) {
            if (data == 3) {
              ref.unsubscribe()
              timer = null
              status = true
              ROOM_LOADING_REF.set(0)
              ROOM_SHUTTER_CONTROLLER_OPEN.set(0)
              //ROOM_MESSAGE_REF.set(MessagesText.getpowerOnSuccess())
              setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
            else {
              ref.unsubscribe()
              timer = null
              status = true
              ROOM_LOADING_REF.set(0)
              //ROOM_MESSAGE_REF.set(MessagesText.getpowerOnFailed())
              setTimeout(()=>{ROOM_MESSAGE_REF.set("") },1000*5)
            }
        }
          counter++
        })
      }
    }
    else{
      this.dialog.open(UserDialogComponent, { data: { title: 'select room', theMessage: 'select room first' } })
    }
  }

  async acOnOff() {
    let ROOM = this.selectedRoom
    let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
    if (ROOM.online == 0) {
      ROOM_MESSAGE_REF.set(this.translates.getTranslation("roomIsOffline",this.LANGUAGE))
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },1000*3)
      return
    }
    if (this.SelectedRoomDevices.ac.power == 0 || this.SelectedRoomDevices.ac.power == 2) {
      this.SelectedRoomDevices.ac.powerACOn(this.db.object("/"+localStorage.getItem("Hotel")+"/Devices/"+this.SelectedRoomDevices.RoomNumber+"/"+this.SelectedRoomDevices.RoomNumber+"AC/power"))
    }
    else if (this.SelectedRoomDevices.ac.power == 1 || this.SelectedRoomDevices.ac.power == 3) {
      this.SelectedRoomDevices.ac.powerACOff(this.db.object("/"+localStorage.getItem("Hotel")+"/Devices/"+this.SelectedRoomDevices.RoomNumber+"/"+this.SelectedRoomDevices.RoomNumber+"AC/power"))
    }
  }

  acTempUp() {
    let ROOM = this.selectedRoom
    let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
    if (ROOM.online == 0) {
      ROOM_MESSAGE_REF.set(this.translates.getTranslation("roomIsOffline",this.LANGUAGE))
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },1000*3)
      return
    }
    this.SelectedRoomDevices.ac.tempUp(this.db.object("/"+localStorage.getItem("Hotel")+"/Devices/"+this.SelectedRoomDevices.RoomNumber+"/"+this.SelectedRoomDevices.RoomNumber+"AC/temp"))
  }

  acTempDown() {
    let ROOM = this.selectedRoom
    let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
    if (ROOM.online == 0) {
      ROOM_MESSAGE_REF.set(this.translates.getTranslation("roomIsOffline",this.LANGUAGE))
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },1000*3)
      return
    }
    this.SelectedRoomDevices.ac.tempDown(this.db.object("/"+localStorage.getItem("Hotel")+"/Devices/"+this.SelectedRoomDevices.RoomNumber+"/"+this.SelectedRoomDevices.RoomNumber+"AC/temp"))
  }

  setAcControlVisibility() {
    if (this.selectedRoom.Thermostat == 0) {
      return false
    }
    else {
      return true
    }
  }

  async addCleanupOrder() {
    let ROOM = this.selectedRoom
    let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
    let ROOM_LOADING_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/loading")
    if (ROOM.roomStatus == 1) {
      this.dialog.open(UserDialogComponent, { data: { title: "Room " + ROOM.RoomNumber + " is Vacant", theMessage: "Room " + ROOM.RoomNumber + " is Vacant" } })
      return
    }
    if (ROOM.roomStatus == 3) {
      this.dialog.open(UserDialogComponent, { data: { title: "Room " + ROOM.RoomNumber + " is Not Ready", theMessage: "Room " + ROOM.RoomNumber + " is Not Yet Ready" } })
      return
    }
    if (ROOM.roomStatus == 4) {
      this.dialog.open(UserDialogComponent, { data: { title: "Room " + ROOM.RoomNumber + " is Out Of Service", theMessage: "Room " + ROOM.RoomNumber + " is Out Of Service" } })
      return
    }
    ROOM_LOADING_REF.set(1)
    let formData = new FormData()
    formData.append("room_id", ROOM.id.toString())
    formData.append("my_token", AppComponent.MyToken)
    let result = await AppComponent.httpCaler.post<any>(AppComponent.apiUrlReservation + "addCleanupOrder", formData).toPromise()
    ROOM_LOADING_REF.set(0)
    if (result.result != "success") {
      ROOM_MESSAGE_REF.set(MessagesText.getcleanupOrderFailed())
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },(1000*5))
    }
  }

  async sendRoomMessage() {
    let ROOM = this.selectedRoom
    let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
    let ROOM_LOADING_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/loading")
    if (ROOM.roomStatus == 1) {
      ROOM_MESSAGE_REF.set("Room " + ROOM.RoomNumber + " is Vacant")
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },(1000*5))
      return
    }
    if (ROOM.roomStatus == 3) {
      ROOM_MESSAGE_REF.set("Room " + ROOM.RoomNumber + " is Not Yet Ready")
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },(1000*5))
      return
    }
    if (ROOM.roomStatus == 4) {
      ROOM_MESSAGE_REF.set("Room " + ROOM.RoomNumber + " is Out Of Service")
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },(1000*5))
      return
    }
    if (this.messageToRoom == null || this.messageToRoom == undefined || this.messageToRoom == "") {
      ROOM_MESSAGE_REF.set("please enter the message")
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },(1000*5))
      return
    }
    ROOM_LOADING_REF.set(1)
    let formData = new FormData()
    formData.append("rooms_ids", ROOM.id.toString())
    formData.append("message",this.messageToRoom)
    formData.append("my_token", AppComponent.MyToken)
    let result = await AppComponent.httpCaler.post<any>(AppComponent.apiUrlReservation + "sendMessageToRooms", formData).toPromise()
    ROOM_LOADING_REF.set(0)
    if (result[ROOM.RoomNumber] == "success") {
      ROOM_MESSAGE_REF.set(MessagesText.getmessageRoomSuccess())
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },(1000*5))
    }
    else {
      ROOM_MESSAGE_REF.set(MessagesText.getmessageRoomFailed())
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },(1000*5))
    }
  }

  searchByDate() {
    this.router.navigate(['orderssearch']);
  }

  ChangePassword() {
    this.dialog.open(ChangePasswordComponent,{width:'40%'})
  }

  setBtnStatus(btnstatus:string) {
    let s: string = "";
    if (btnstatus === "inhirit") {
      s = "black";
    }
    else {
      s = "inhirit";
    }
    return s;
  }

  // Getting Rooms Status

  //-------------------------------------
  getRoomsStatus() {
    this.vacant = 0;
    this.vacantx = 0;
    this.oos = 0;
    this.occupied = 0;
    for (let i = 0; i < this.Rooms.length; i++) {
      let iv = 0; let io = 0; let ivx = 0; let ioo = 0;
      let v = [];
      let o = [];
      let vx = [];
      let oo = [];
      for (let j = 0; j < this.Rooms[i].length; j++) {

        if (this.Rooms[i][j].roomStatus == 1) {
          this.vacant++;
          v[iv] = this.Rooms[i][j];
          iv++;
        }
        else if (this.Rooms[i][j].roomStatus == 2) {
          this.occupied++;
          o[io] = this.Rooms[i][j];
          io++;
        }
        else if (this.Rooms[i][j].roomStatus == 3) {
          this.vacantx++;
          vx[ivx] = this.Rooms[i][j];
          ivx++;
        }
        else if (this.Rooms[i][j].roomStatus == 4) {
          this.oos++;
          oo[ioo] = this.Rooms[i][j];
          ioo++;
        }
      }
      this.vacantRooms[i] = v;
      this.occupiedRooms[i] = o;
      this.vacantXRooms[i] = vx;
      this.OOSRooms[i] = oo;
    }
  }

  showVacant() {
    this.getRoomsStatus();
    this.Cleanuphidden = false
    this.Checkouthidden = false
    this.Laundryhidden = false
    this.RoomServicehidden = false
    this.SOShidden = false
    this.Restauranthidden = false
    this.vacantHidden = true
    this.mainRoomsList = false
    this.occupiedHidden = false
    this.oosHidden = false
    this.vacantxHidden = false
    this.powerHidden = false
    this.curtainHidden = false
    this.doorHidden = false
    this.gatewayhidden = false;
    this.batteryStatus = false;
    this.current = "Vacant Rooms";
    let x = document.getElementById('buttonsMenu')
    let btns :any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'vacantBtn') {
        btns[h].style.opacity = "0.6"
      } else {
        btns[h].style.opacity = "1"
      }
    }
  }

  showOccupied() {
    this.getRoomsStatus();
    this.Cleanuphidden = false;
    this.Checkouthidden = false;
    this.Laundryhidden = false;
    this.RoomServicehidden = false;
    this.SOShidden = false;
    this.Restauranthidden = false;
    this.vacantHidden = false;
    this.mainRoomsList = false;
    this.occupiedHidden = true;
    this.oosHidden = false;
    this.vacantxHidden = false;
    this.powerHidden = false;
    this.curtainHidden = false;
    this.doorHidden = false;
    this.gatewayhidden = false;
    this.batteryStatus = false;
    this.current = "Occupied Rooms";
    let x = document.getElementById('buttonsMenu')
    let btns :any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'occupiedBtn') {
        btns[h].style.opacity = "0.6"
      } else {
        btns[h].style.opacity = "1"
      }
    }
  }

  showOOS() {
    this.getRoomsStatus();
    this.Cleanuphidden = false;
    this.Checkouthidden = false;
    this.Laundryhidden = false;
    this.RoomServicehidden = false;
    this.SOShidden = false;
    this.Restauranthidden = false;
    this.vacantHidden = false;
    this.mainRoomsList = false;
    this.occupiedHidden = false;
    this.oosHidden = true;
    this.vacantxHidden = false;
    this.powerHidden = false;
    this.curtainHidden = false;
    this.doorHidden = false;
    this.gatewayhidden = false;
    this.batteryStatus = false;
    this.current = "Out Of Service Rooms";
    let x = document.getElementById('buttonsMenu')
    let btns :any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'outOfServiceBtn') {
        btns[h].style.opacity = "0.6"
      } else {
        btns[h].style.opacity = "1"
      }
    }
  }

  showVacantx() {
    this.getRoomsStatus();
    this.Cleanuphidden = false;
    this.Checkouthidden = false;
    this.Laundryhidden = false;
    this.RoomServicehidden = false;
    this.SOShidden = false;
    this.Restauranthidden = false;
    this.vacantHidden = false;
    this.mainRoomsList = false;
    this.occupiedHidden = false;
    this.oosHidden = false;
    this.vacantxHidden = true;
    this.powerHidden = false;
    this.curtainHidden = false;
    this.doorHidden = false;
    this.gatewayhidden = false;
    this.batteryStatus = false;
    this.current = "Vacant Not Ready Rooms";
    let x = document.getElementById('buttonsMenu')
    let btns :any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'notReadyBtn') {
        btns[h].style.opacity = "0.6"
      } else {
        btns[h].style.opacity = "1"
      }
    }
  }
  // Getting Rooms Devices Status
  //--------------------------------------
  getRoomsDevicesStatus() {
    this.powerOnCount = 0
    this.powerOffCount = 0
    this.curtainOpen = 0
    this.curtainClose = 0
    this.doorOpen = 0
    this.doorClose = 0
    this.gatewayOffline = 0
    this.batterySensorAndLock = 0
    for (let i = 0; i < this.Rooms.length; i++) {
      for (let j = 0; j < this.Rooms[i].length; j++) {

        if (this.Rooms[i][j].powerStatus == 1) {
          this.powerOnCount++;
        }
        else if (this.Rooms[i][j].powerStatus == 0) {
          this.powerOffCount++;
        }
        if (this.Rooms[i][j].curtainStatus == 1) {
          this.curtainOpen++;
        }
        else if (this.Rooms[i][j].curtainStatus == 0) {
          this.curtainClose++;
        }
        if (this.Rooms[i][j].doorStatus == 0) {
          this.doorClose++;
        }
        else if (this.Rooms[i][j].doorStatus > 0) {
          this.doorOpen++;
        }
        if(this.Rooms[i][j].online == 0){
            this.gatewayOffline++;
        }

        if(this.Rooms[i][j].lockBattery <=30 || this.Rooms[i][j].doorSensorBattery <=30){
          this.batterySensorAndLock++;
        }
      }
    }
  }

  getRoomsPowerStatus() {
    this.Cleanuphidden = false;
    this.Checkouthidden = false;
    this.Laundryhidden = false;
    this.RoomServicehidden = false;
    this.SOShidden = false;
    this.Restauranthidden = false;
    this.vacantHidden = false;
    this.mainRoomsList = false;
    this.occupiedHidden = false;
    this.oosHidden = false;
    this.vacantxHidden = false;
    this.powerHidden = true;
    this.curtainHidden = false;
    this.doorHidden = false;
    this.gatewayhidden = false;
    this.batteryStatus = false;
    this.current = "Rooms Power Status";
    let x = document.getElementById('buttonsMenu')
    let btns:any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'powerBtn') {
        btns[h].style.opacity = "0.5"
      } else {
        btns[h].style.opacity = "1"
      }
    }
  }

  getRoomsCurtainStatus() {
    this.Cleanuphidden = false;
    this.Checkouthidden = false;
    this.Laundryhidden = false;
    this.RoomServicehidden = false;
    this.SOShidden = false;
    this.Restauranthidden = false;
    this.vacantHidden = false;
    this.mainRoomsList = false;
    this.occupiedHidden = false;
    this.oosHidden = false;
    this.vacantxHidden = false;
    this.powerHidden = false;
    this.curtainHidden = true;
    this.doorHidden = false;
    this.gatewayhidden = false
    this.batteryStatus = false
    this.current = "Rooms Curtain Status";
    let x = document.getElementById('buttonsMenu')
    let btns :any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'curtainBtn') {
        btns[h].style.opacity = "0.7"
      } else {
        btns[h].style.opacity = "1"
      }
    }
  }

  getRoomsDoorStatus() {
    this.Cleanuphidden = false;
    this.Checkouthidden = false;
    this.Laundryhidden = false;
    this.RoomServicehidden = false;
    this.SOShidden = false;
    this.Restauranthidden = false;
    this.vacantHidden = false;
    this.mainRoomsList = false;
    this.occupiedHidden = false;
    this.oosHidden = false;
    this.vacantxHidden = false;
    this.powerHidden = false;
    this.curtainHidden = false;
    this.doorHidden = true;
    this.gatewayhidden = false;
    this.batteryStatus = false;
    this.current = "Rooms Door Status";
    let x = document.getElementById('buttonsMenu')
    let btns :any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'doorsBtn') {
        btns[h].style.opacity = "0.7"
      } else {
        btns[h].style.opacity = "1"
      }
    }
    this.dialog.closeAll();
  }

  getGatewayStatus() {
    this.Cleanuphidden = false;
    this.Checkouthidden = false;
    this.Laundryhidden = false;
    this.RoomServicehidden = false;
    this.SOShidden = false;
    this.Restauranthidden = false;
    this.vacantHidden = false;
    this.mainRoomsList = false;
    this.occupiedHidden = false;
    this.oosHidden = false;
    this.vacantxHidden = false;
    this.powerHidden = false;
    this.curtainHidden = false;
    this.doorHidden = false;
    this.gatewayhidden = true
    this.batteryStatus = false;
    this.current = "Gateway Status";
    let x = document.getElementById('buttonsMenu')
    let btns :any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'gatewayBtn') {
        btns[h].style.opacity = "0.7"
      } else {
        btns[h].style.opacity = "1"
      }
    }
    this.dialog.closeAll();
  }

  getBatteryStatus() {
    this.Cleanuphidden = false;
    this.Checkouthidden = false;
    this.Laundryhidden = false;
    this.RoomServicehidden = false;
    this.SOShidden = false;
    this.Restauranthidden = false;
    this.vacantHidden = false;
    this.mainRoomsList = false;
    this.occupiedHidden = false;
    this.oosHidden = false;
    this.vacantxHidden = false;
    this.powerHidden = false;
    this.curtainHidden = false;
    this.doorHidden = false;
    this.gatewayhidden = false;
    this.batteryStatus = true;
    this.current = "Lock Battery And Sensor Status";
    let x = document.getElementById('buttonsMenu')
    let btns :any
    x != null ? btns = x.getElementsByTagName('li') : null
    for (let h = 0; h < btns.length; h++) {
      if (btns[h].id == 'batteryStatus') {
        btns[h].style.opacity = "0.7"
      } else {
        btns[h].style.opacity = "1"
      }
    }
    this.dialog.closeAll();
  }

  getServiceEmps() {
    this.db.list("/" + localStorage.getItem("Hotel") + "/ServiceUsers").valueChanges().subscribe(data => {
      this.ServiceEmps = []
      for (let i = 0; i < data.length; i++) {
        let x:any
        x = data[i];
        this.ServiceEmps.push(x);
      }
      AppComponent.ServiceEmps = this.ServiceEmps
    });
  }

  getServerDevice() {
    this.db.object("/" + localStorage.getItem("Hotel") + "/ServerDevices/").valueChanges().subscribe(data => {
      let res = JSON.stringify(data)
      let arr = JSON.parse(res)
      MainPageComponent.ServerDeviceToken = data;
    })
    this.db.object("/" + localStorage.getItem("Hotel") + "/ServerDevices/").valueChanges().subscribe(data => {
      MainPageComponent.ServerDeviceStatus = data;
    })
  }

  setRoomsListiner() {
    let last = true
    for (let i=0; i < this.RoomssList.length;i++) {
      this.Rooms[i] = []
      
      for (let j=0; j<this.RoomssList[i].length;j++) {
        this.Devices.push(new ROOM_Devices(this.RoomssList[i][j].RoomNumber))
        this.db.object("/"+localStorage.getItem("Hotel")+"/Rooms/B"+this.RoomssList[i][j].Building+"/F"+this.RoomssList[i][j].Floor+"/R"+this.RoomssList[i][j].RoomNumber).valueChanges().subscribe((data)=>{
          let res = JSON.stringify(data)
          let obj = JSON.parse(res)
          this.Rooms[i][j] = obj

          if (this.selectedRoom.id == this.Rooms[i][j].id) {
            this.selectedRoom = this.Rooms[i][j]
            this.SelectedRooms[0] = this.Rooms[i][j]
            this.SelectedRooms[1] = this.Rooms[i][j]
            this.setTheSelectedRoom()
            this.getRoomStatus(this.selectedRoom)
          }

          if (this.Rooms[i][j].SOS == 0 && this.Rooms[i][j].DND == 0 && this.Rooms[i][j].Cleanup == 0 && this.Rooms[i][j].Laundry == 0 && this.Rooms[i][j].RoomService == 0 && this.Rooms[i][j].Restaurant == 0 && this.Rooms[i][j].Checkout == 0) {
            this.Rooms[i][j].dep = "0"
          }
          this.setRoomOrderIcon(this.Rooms[i][j])
          if (this.Rooms[i][j].SOS > 0) {
            this.audio.play()
          }
          this.hideNotInstalledOptions()
          this.getCheckOutOrders()
          this.getCleanupOrders()
          this.getLaundryOrders()
          this.getRestaurantOrders()
          this.getRoomServiceOrders()
          this.getSosOrders()
          this.getRoomsDevicesStatus()
          this.getRoomsStatus()
          this.setDoorWarningNumber()
          // last room
          if ((i+1) == this.RoomssList.length && (j+1) == this.RoomssList[i].length && last) {
            last = false
            AppComponent.Rooms = this.Rooms
            this.selectedRoom = this.Rooms[0][0]
            // this.setSelectedRoomDevices(this.Rooms[i][j])
            // this.getRoomStatus(this.selectedRoom)
            // if (this.selectedRoom.SuiteStatus == 2) {
            //   for (let i=0;i<this.Suites.length;i++) {
            //     for (let j=0;j<this.Suites[i].length;j++) {
            //       if (this.Suites[i][j].id == this.selectedRoom.SuiteId) {
            //         this.setSuiteReservation(this.Suites[i][j])
            //         break
            //       }
            //     }
            //   }
            // }
            // else {
            //   this.setRoomReservation(this.selectedRoom)
            // }
            this.setLanguage()
            this.setDevicesListener()
            //Mood.getAllRoomsMoods(this.db,this.Rooms)
            
            // this.Rooms.forEach((rr)=>
            // {
            //   rr.forEach((r)=>
            //   {
            //     r.moods = []
            //     let x = this.fb.getRoomMoodsReference(r).valueChanges()
            //     x.subscribe((ms:any) => 
            //     {
            //         ms.forEach((m:any) =>
            //           {
            //             let conds:Condition[] = []
            //             let acts:Action[] = []
            //             m.conditions.forEach((c:any,index:number) =>
            //             {
            //               let cond = new Condition(index, c.type, c.deviceId, c.dp, c.dpStatus, c.dpType, c.deviceName, c.loops, c.time, c.timeZoneId)
            //               conds.push(cond)
            //             })
            //             m.actions.forEach((a:any,index:number) =>
            //             {
            //               let act = new Action(index,a.deviceId,a.dp,a.value,a.deviceName)
            //               acts.push(act)
            //             })
            //             let mood = new Mood(m.id,m.name,m.matchType,m.isEnabled,m.homeId,conds,acts)
            //             console.log("room "+r.RoomNumber+" mood "+m.name)
            //             r.moods.push(mood)
            //           })
            //     })
            //   })
            // })
          }
        })
      }
    }

    for (let i=0; i < this.SuitesList.length;i++) {
      this.Suites[i] = []
      for (let j=0; j<this.SuitesList[i].length;j++) {
        this.db.object("/"+localStorage.getItem("Hotel")+"/Rooms/B"+this.SuitesList[i][j].Building+"/F"+this.SuitesList[i][j].Floor+"/S"+this.SuitesList[i][j].SuiteNumber).valueChanges().subscribe((data)=>{
          let res = JSON.stringify(data)
          let obj = JSON.parse(res)
          this.Suites[i][j] = obj
          AppComponent.Suites = this.Suites
        })
      }
    }
  }

  controllerTimer:any = null
  controllersSub:any = null

  GetIsControllerWorking() {
    if (this.controllersSub != null) {
      this.controllersSub.unsubscribe()
    }
    this.controllersSub = this.db.list("/" + localStorage.getItem("Hotel") + "/ServerDevices/").valueChanges().subscribe(data => {
        for (let i=0;i<data.length;i++) {
          let x = JSON.stringify(data[i])
          let obj = JSON.parse(x)
          if (obj == null || obj.id === undefined) {
            continue
          }
          let id = obj.id
          let working = Number(obj.working)
          let found = false
          Controller.controllers.forEach((c) => {
            if (c.id == id) {
                c.working = working
                c.error = obj.lastError ? obj.lastError.message : ""
                c.errorTime = obj.lastError ? obj.lastError.time : 0
                c.listenersWorking = obj.listenersWorking === undefined ? true : obj.listenersWorking == 1
                found = true
            }
          })
          if (!found) {
            let controller:Controller = new Controller(obj.id,obj.name,obj.roomsIds,obj.status,obj.token,obj.working)
            controller.error = obj.lastError ? obj.lastError.message : ""
            controller.errorTime = obj.lastError ? obj.lastError.time : 0
            controller.listenersWorking = obj.listenersWorking === undefined ? true : obj.listenersWorking == 1
            Controller.controllers.push(controller)
          }
        }
        this.controllers = Controller.controllers
        // the state is worked out at every change of the time, not only at the next minute
        this.refreshControllersState()
      })
  }

  // a controller device is running when the time it wrote is not older than two minutes
  refreshControllersState() {
    let limit = Date.now() - (2 * 60 * 1000)
    Controller.controllers.forEach(controller => {
      controller.running = controller.working > 0 && controller.working >= limit
      this.alertController(controller)
    })
  }

  private alertState: { [id: number]: string } = {}
  private alertAt: { [id: number]: number } = {}

  // The reception is told (a notification of the browser) when a control device stops, when it cannot start, or when its devices are not connected, and when it is
  // back to normal. While the problem stays it is told again every half hour.
  alertController(c: Controller) {
    let state = !c.running ? 'stopped' : (c.error ? 'error' : (!c.listenersWorking ? 'devices' : 'ok'))
    let before = this.alertState[c.id] || 'ok'
    let now = Date.now()
    let again = state != 'ok' && now - (this.alertAt[c.id] || 0) > 30 * 60 * 1000
    if (state == before && !again) {
      return
    }
    this.alertState[c.id] = state
    this.alertAt[c.id] = now
    if (state == 'ok') {
      this.browserNotice('Control device ' + c.name, 'Back to normal')
    }
    else if (state == 'stopped') {
      this.browserNotice('Control device ' + c.name + ' stopped', 'It sent no signal for two minutes. Check the device and its power or network.')
    }
    else if (state == 'error') {
      this.browserNotice('Control device ' + c.name + ' has a problem', c.error)
    }
    else {
      this.browserNotice('Control device ' + c.name, 'It is running but the devices of the rooms are not connected.')
    }
  }

  private browserNotice(title: string, body: string) {
    try {
      if ('Notification' in window && Notification.permission == 'granted') {
        new Notification(title, { body: body })
      }
    }
    catch (e) {
    }
  }

  // checked every 15 seconds; the timer is stopped when the page is left (it was started again at every visit and never stopped)
  CheckControllerWorking() {
    if (this.controllerTimer != null) {
      clearInterval(this.controllerTimer)
    }
    this.controllerTimer = setInterval(() => this.refreshControllersState(), 15 * 1000)
  }

  getControllerOnline(controller:Controller) 
  {
    if (controller.running) 
    {
      // it works but the last start failed (for example the smart home account): orange until it starts well
      return (controller.error || !controller.listenersWorking) ? "orange" : "lightgreen"
    }
    else 
    {
      return "red"
    }
  }

  setDoorWarningNumber() {
    this.DoorsWarning = 0
    if (this.Rooms.length > 0) {
      for(let i=0;i<this.Rooms.length;i++) {
        for (let j=0;j<this.Rooms[i].length;j++) {
          if (this.Rooms[i][j].doorStatus > 1) {
            this.DoorsWarning++
          }
        }
      }
    }

  }

  setRoomOrderIcon(room:ROOMCLASS) {
    let GG = []
    if (room.DND > 0) {
      let dnd = { or: "DND", time: room.DND }
      GG.push(dnd)
    }
    if (room.Cleanup > 0) {
      let cn = { or: "Cleanup", time: room.Cleanup }
      GG.push(cn)
    }
    if (room.Laundry > 0) {
      let ln = { or: "Laundry", time: room.Laundry }
      GG.push(ln)
    }
    if (room.RoomService > 0) {
      let rs = { or: "RoomService", time: room.RoomService }
      GG.push(rs)
    }
    if (room.Restaurant > 0) {
      let res = { or: "Restaurant", time: room.Restaurant }
      GG.push(res)
    }
    if (room.Checkout > 0) {
      let ck = { or: "Checkout", time: room.Checkout }
      GG.push(ck)
    }
    if (GG.length > 0) {
      let index = 0
      for (let m = 0; m < GG.length; m++) {
        if (m + 1 != GG.length) {
          if (GG[m].time > GG[m + 1].time) {
            index = m
          }
          else {
            index = m + 1
          }
        }
      }
      room.dep = GG[index].or
    }
  }

  setDevicesListener () {
    this.db.list<any>("/" + localStorage.getItem("Hotel")+"/Devices")
    this.db.list<any>("/" + localStorage.getItem("Hotel")+"/Devices").valueChanges().subscribe(data => {
      for (let j=0;j<this.Devices.length;j++) {
        for (let i=0;i<data.length;i++) {
          if (data[i][this.Devices[j].RoomNumber+"AC"] != null) {
            this.Devices[j].ac.power = data[i][this.Devices[j].RoomNumber+"AC"].power
            this.Devices[j].ac.temp = data[i][this.Devices[j].RoomNumber+"AC"].temp
          }
          if (data[i][this.Devices[j].RoomNumber+"Power"] != null) {
            this.Devices[j].power.power =  data[i][this.Devices[j].RoomNumber+"Power"]["1"]
          }
          if (data[i][this.Devices[j].RoomNumber+"Curtain"] != null) {
            this.Devices[j].curtain.control =  data[i][this.Devices[j].RoomNumber+"Curtain"].control
          }
          if (data[i][this.Devices[j].RoomNumber+"Shutter1"] != null) {
            console.log(data[i][this.Devices[j].RoomNumber+"Shutter1"]["1"]+" "+data[i][this.Devices[j].RoomNumber+"Shutter1"]["2"])
            if (data[i][this.Devices[j].RoomNumber+"Shutter1"]["1"] == 1 || data[i][this.Devices[j].RoomNumber+"Shutter1"]["1"] == 3) {
              this.Devices[j].shutter.open = 1
            }
            else if (data[i][this.Devices[j].RoomNumber+"Shutter1"]["1"] == 0 || data[i][this.Devices[j].RoomNumber+"Shutter1"]["1"] == 2) {
              this.Devices[j].shutter.open = 0
            }
            if (data[i][this.Devices[j].RoomNumber+"Shutter1"]["2"] == 1 || data[i][this.Devices[j].RoomNumber+"Shutter1"]["2"] == 3) {
              this.Devices[j].shutter.close = 1
            }
            else if (data[i][this.Devices[j].RoomNumber+"Shutter1"]["2"] == 0 || data[i][this.Devices[j].RoomNumber+"Shutter1"]["2"] == 2) {
              this.Devices[j].shutter.close = 0
            }
          }
        }
      }
    })
  }

  setSelectedRoomDevices(room:ROOMCLASS) {
    for (let i = 0; i < this.Devices.length; i++) {
      if (this.Devices[i].RoomNumber == room.RoomNumber) {
        this.SelectedRoomDevices = this.Devices[i]
        break
      }
    }
  }

  goToBuildings() {
    this.router.navigate(['buildings']);
  }

  goToFloors() {
    this.router.navigate(['floors']);
  }

  goToRoomTypes() {
    this.router.navigate(['roomTypes']);
  }

  goToRooms() {
    this.router.navigate(['rooms']);
  }

  goToSuites() {
    this.router.navigate(['suites']);
  }

  getBuildingNumberAndName(id:any) {
    let res = 0;
    for (let i = 0; i < this.Buildings.length; i++) {
      if (this.Buildings[i].id == id) {
        res = this.Buildings[i].buildingNo;
      }
    }
    return res;
  }

  setDevicesStatus(status:any) {
    let text = "";
    if (status == 0) {
      text = "Off";
    }
    else if (status == 1) {
      text = "By Card";
    }
    else if (status > 1) {
      text = "On"
    }
    return text;
  }

  setShutterStatus(shutter:Shutter) {
    if (shutter.open == 1 && shutter.close == 0) {
      return "OPEN"
    }
    else if (shutter.open == 0 && shutter.close == 1) {
      return "CLOSE"
    }
    else {
      return ""
    }
  }

  setDoorSensorBattery(status:any) {
    let text = ""
    if (status == null || status == undefined || status == "") {
      text = ""
    }
    else {
      text = status + " %"
      if (status <= 30) {
        let div = document.getElementById("doorSensorBatteryDiv")
        if (div != null) {
          div.classList.add("warningClass")
        }
      }
      else {
        let div = document.getElementById("doorSensorBatteryDiv")
        if (div != null) {
          div.classList.remove("warningClass")
        }
      }
    }
    return text
  }

  setDoorSensorBatteryVisibility(status:any) {
    let result = "none"
    if (status == null || status == undefined || status == "") {
      result = "none"
    }
    else {
      result = "block"
    }
    return result
  }

  setLockBattery(status:any) {
    let text = ""
    if (status == null || status == undefined || status == "") {
      text = ""
    }
    else {
      text = status + " %"
      if (status <= 30) {
        let div = document.getElementById("lockBatteryDiv")
        if (div != null) {
          div.classList.add("warningClass")
        }
      }
      else {
        let div = document.getElementById("lockBatteryDiv")
        if (div != null) {
          div.classList.remove("warningClass")
        }
      }
    }
    return text
  }

  setlockBatteryVisibility(status:any) {
    let result = "none"
    if (status == null || status == undefined || status == "") {
      result = "none"
    }
    else {
      result = "block"
    }
    return result
  }

  setDoorStatus(status:any) {
    let text = ""
    if (status == 0) {
      text = "Closed"
    }
    else if (status == 1) {
      text = "Open"
    }
    else{
      text = "Closed"
    }
    return text
  }

  CheckOutDialog() {
    if (this.selectedRoom.roomStatus == 2) {
      let conf = new MatDialogConfig();
      conf.data = this.selectedRoom
      conf.width = '40%'
      this.dialog.open(CheckOutComponent, conf)
    }
    else {
      this.dialog.open(UserDialogComponent, { data: { title: "This Room Is Not Occupied", theMessage: "" } })
    }

  }

  closeCurtain() {
    let ROOM = this.selectedRoom
    let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
    if (ROOM.online == 0) {
      ROOM_MESSAGE_REF.set(this.translates.getTranslation("roomIsOffline",this.LANGUAGE))
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },1000*3)
      return
    }
    this.SelectedRoomDevices.curtain.closeCurtain(this.db.object("/"+localStorage.getItem("Hotel")+"/Devices/"+this.SelectedRoomDevices.RoomNumber+"/"+this.SelectedRoomDevices.RoomNumber+"Curtain/control"))
  }

  openCurtain() {
    let ROOM = this.selectedRoom
    let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
    if (ROOM.online == 0) {
      ROOM_MESSAGE_REF.set(this.translates.getTranslation("roomIsOffline",this.LANGUAGE))
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },1000*3)
      return
    }
    this.SelectedRoomDevices.curtain.openCurtain(this.db.object("/"+localStorage.getItem("Hotel")+"/Devices/"+this.SelectedRoomDevices.RoomNumber+"/"+this.SelectedRoomDevices.RoomNumber+"Curtain/control"))
  }

  async getFacilities() {
    let url = AppComponent.apiUrlFacilities + "getfacilitys"
    this.client.get<FACILITY[]>(url).subscribe(data => {
      this.Facilities = data
      AppComponent.Facilities = this.Facilities;
    });
  }

  addFacility() {
    let d = this.dialog.open(AddFacilityDialogComponent,{
      width : '40%',
    })
    d.afterClosed().subscribe(() => {
      this.getFacilities()
    })
  }

  addFacilityType() {
    this.dialog.open(AddFacilityTypeDialogComponent);
  }

  goToFacility(f:any) {
    if (f.TypeName == "Restaurant") {
      if (f.Control == 0 || f.Control == 2) {
        this.router.navigate(['restaurantManager'], f)
      }
      else if (f.Control == 1) {
        this.dialog.open(UserDialogComponent, { data: { title: "Access Denied", theMessage: "You Don't Have Permission To Control This Restaurant" } });
      }
    }
    else if (f.TypeName == "CoffeeShop") {
      if (f.Control == 0 || f.Control == 2) {
        this.router.navigate(['coffeeShop'], f)
      }
      else if (f.Control == 1) {
        this.dialog.open(UserDialogComponent, { data: { title: "Access Denied", theMessage: "You Don't Have Permission To Control This CoffeeShop" } });
      }
    }
    else if (f.TypeName == "Laundry") {
      if (f.Control == 0 || f.Control == 2) {
        this.router.navigate(['laundryManager'], f);
      }
      else if (f.Control == 1) {
        this.dialog.open(UserDialogComponent, { data: { title: "Access Denied", theMessage: "You Don't Have Permission To Control This Laundry" } });
      }
    }
  }

  goToControlDevices(){
    this.router.navigate(['controlDevices'])
  }

  goToDeviceMonitor(){
    this.router.navigate(['deviceMonitor'])
  }

  goToMaintenanceRequests(){
    this.router.navigate(['maintenanceRequests'])
  }

  searchByRoom() {
    this.router.navigate(['searchByRoom']);
  }

  searchBySuite() {
    this.router.navigate(['searchBySuite']);
  }

  searchByFloor() {
    this.router.navigate(['searchByFloor']);
  }

  searchByBuilding() {
    this.router.navigate(['searchByBuilding']);
  }

  searchByReservation() {
    this.router.navigate(['searchByReservation']);
  }

  searchByType() {
    this.router.navigate(['searchByType'])
  }

  searchByClient() {
    this.router.navigate(['searchByClient']);
  }

  searchByAll() {
    this.router.navigate(['orderssearch'])
  }

  async getProjectVariables() {
    let url = AppComponent.apiUrlRoomsManagement + "getProjectVariables"
    await IntroComponent.cl.get<PROJECTVARIABLES>(url).subscribe(data => {
        AppComponent.ProjectVariables = data
        this.TempreturSetpoint = AppComponent.ProjectVariables.Temp
        this.Interval = AppComponent.ProjectVariables.Interval
        this.DoorInterval = AppComponent.ProjectVariables.DoorWarning
        this.CheckInDuration = AppComponent.ProjectVariables.CheckInModeTime
        this.CheckOutDuration = AppComponent.ProjectVariables.CheckOutModeTime
        this.WelcomeMessage = AppComponent.ProjectVariables.WelcomeMessage
        AppComponent.WelcomeMessage = AppComponent.ProjectVariables.WelcomeMessage
        if (AppComponent.ProjectVariables.GuestApp == 1) {
          this.SMSHidden = true
        }
        else {
          this.SMSHidden = false
        }
        if (AppComponent.ProjectVariables.PowerSaver == 1) {
          this.powerSaver = true
        }
        else {
          this.powerSaver = false
        }
    })
  }

  openProjectSettings()
  {
    this.router.navigate(['setProjectSettings'])
  }

  openMoodsManager() 
  {
    this.router.navigate(['moodsManager'], {state: { rooms : this.Rooms }})
  }

  openTempSetPointDialog() {
    let conf = new MatDialogConfig()
    conf.data = this.TempreturSetpoint
    conf.width = '40%'
    let d = this.dialog.open(TempSetpointDialogComponent, conf)
    d.afterClosed().subscribe(data => {
      if (data != null && data != 0) {
        this.TempreturSetpoint = data
      }
    });
  }

  openTempSetPointIntervalDialog() {
    let conf = new MatDialogConfig()
    conf.data = this.Interval
    conf.width = '40%'
    let d = this.dialog.open(SetpointIntervalComponent, conf)
    d.afterClosed().subscribe(data => {
      if (data != null && data != 0) {
        this.Interval = data
      }
    });
  }

  openDoorWarningIntervalDialog() {
    let conf = new MatDialogConfig()
    conf.data = this.DoorInterval
    conf.width = '40%'
    let d = this.dialog.open(SetDoorWarningComponent, conf)
    d.afterClosed().subscribe(data => {
      if (data != null && data != 0) {
        this.DoorInterval = data
      }
    })
  }

  setCheckInMode() {
    let conf = new MatDialogConfig();
    conf.data = this.CheckInDuration;
    conf.width = '40%'
    let d = this.dialog.open(SetCheckinModeDurationComponent, conf);
    d.afterClosed().subscribe(data => {
      if (data != null && data != 0) {
        this.CheckInDuration = data;
      }
    });
  }

  setCheckOutMode() {
    let conf = new MatDialogConfig();
    conf.data = this.CheckOutDuration;
    conf.width = '40%'
    let d = this.dialog.open(SetCheckoutModeDurationComponent, conf);
    d.afterClosed().subscribe(data => {
      if (data != null && data != 0) {
        this.CheckOutDuration = data;
      }
    });
  }

  hideNotInstalledOptions() {
    let doors = 0
    let curtains = 0
    let locks = 0
    let laundry = 0
    let thermo = 0
    let restaurant = 0
    let batteryLock = 0
    let batterySensor = 0

    for (let i = 0; i < this.Rooms.length; i++) {
      for (let j = 0; j < this.Rooms[i].length; j++) {
        if (this.Rooms[i][j].CurtainSwitch > 0) {
          curtains++;
        }
        if (this.Rooms[i][j].DoorSensor > 0) {
          doors++
        }
        if (this.Rooms[i][j].lock > 0) {
          locks++;
        }
        if (this.Rooms[i][j].Thermostat > 0) {
          thermo++;
        }
        if(this.Rooms[i][j].DoorSensor>0){
          batterySensor++
        }
        if(this.Rooms[i][j].lockBattery>0){
          batteryLock++
        }
      }
    }
    for (let x = 0; x < this.Facilities.length; x++) {
      if (this.Facilities[x].TypeName === "Restaurant" || this.Facilities[x].TypeName === "CoffeeShop") {
        restaurant++;
      }
      if (this.Facilities[x].TypeName === "Laundry") {
        laundry++;
      }
    }
    if (curtains == 0) {
      this.curtainBtnHidden = false
    }
    else {
      this.curtainBtnHidden = true
    }
    if (doors == 0) {
      this.doorBtnHidden = false
    }
    else {
      this.doorBtnHidden = true
    }
    if (thermo == 0) {
      this.acHidden = false
    }
    else {
      this.acHidden = true
    }
    if (locks == 0) {
      this.lockBtnHidden = false
    }
    else {
      this.lockBtnHidden = true
    }
    if (laundry == 0) {
      this.laundryBtnHidden = false
    }
    else {
      this.laundryBtnHidden = true
    }
    if (restaurant == 0) {
      this.restaurantBtnHidden = false
    }
    else {
      this.restaurantBtnHidden = true
    }
    if (batterySensor == 0 && batteryLock == 0) {
      this.batteryHidden = false
    }
    else {
      this.batteryHidden = true
    }
  }

  AddInvoiceDialog() {
    let conf = new MatDialogConfig()
    if (this.selectedRoom != null || this.selectedRoom != undefined) {
      conf.data = this.selectedRoom
      conf.width = "40%"
      this.dialog.open(AddOtherInvoiceComponent, conf)
    }
    else {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Room First", theMessage: "" } });
    }
  }

  openThemeDialog() {
    this.dialog.open(ThemeDialogComponent);
  }

  UpdateLogo() {
    let d = this.dialog.open(ModifyLogoComponent,{
      width:'40%',
    });
    d.afterClosed().subscribe(data => {
      if (data != null && data != undefined) {
        IntroComponent.getLogo()
      }
    })
  }

  async SetRoomStatus() {
    if (this.selectedRoom == null || this.selectedRoom == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: 'Select Room', theMessage: 'Please Select Room' } })
      return
     }
     let ROOM = this.selectedRoom
     let url = AppComponent.apiUrlReservation + "setRoomOutOfService"
     let params = new FormData()
     params.append("room_id",ROOM.id)
     params.append("my_token",AppComponent.MyToken)
     let loading = this.dialog.open(LoadingDialogComponent)
     let result = await this.client.post<any>(url,params).toPromise()
     loading.close()
     if (result['result'] == "success") {
      this.dialog.open(UserDialogComponent, { data: { title: "Room "+ROOM.RoomNumber +" " +result["room "+ROOM.RoomNumber]  , theMessage: 'room '+ROOM.RoomNumber+' is '+result["room "+ROOM.RoomNumber]}})
     }
     else {
      this.dialog.open(UserDialogComponent, {data:{title: 'Failed', theMessage: result.error}});
     }
  }

  setRoomBodyColor() {
    let result: string=''
    if (this.selectedRoom != null) {
      if (this.selectedRoom.roomStatus == 1) {
        result = AppComponent.GreenColor
      }
      else if (this.selectedRoom.roomStatus == 2) {
        result = AppComponent.RedColor
      }
      else if (this.selectedRoom.roomStatus == 3) {
        result = AppComponent.BlueColor
      }
      else if (this.selectedRoom.roomStatus == 4) {
        result = AppComponent.GrayColor
      }
    }
    else {
      result = "#082B13"
    }
    return result
  }

  setRoomOrdersIcon(dep:any) {
    let icon: string = "";
    if (dep === "Checkout") {
      icon = "assets/image/checkout_on.png";
    }
    else if (dep === "RoomService") {
      icon = "assets/image/towels_on.png";
    }
    else if (dep === "SOS") {
      icon = "assets/image/sos_on.png";
    }
    else if (dep === "Laundry") {
      icon = "assets/image/laundry_btn_on.png";
    }
    else if (dep === "Cleanup") {
      icon = "assets/image/cleanup_btn_on.png";
    }
    else if (dep === "Restaurant") {
      icon = "assets/image/restaurant_on.png";
    }
    else if (dep === "DND") {
      icon = "assets/image/dnd_on.png";
    }
    else if (dep === 0) {
      icon = "assets/image/restaurant_btn.jpg";
    }
    return icon;
  }

  OpenWelcomeMessageDialog() {
    let conf = new MatDialogConfig();
    if (AppComponent.WelcomeMessage != null && AppComponent.WelcomeMessage != undefined && AppComponent.WelcomeMessage != "") {
      conf.data = AppComponent.WelcomeMessage
    }
    else {
      conf.data = "Welcome *G we wish you a wonder stay in our Hotel";
    }
    conf.width = '40%'
    let d = this.dialog.open(WelcomeMessageDialogComponent, conf);
    d.afterClosed().subscribe(data => {
      if (data != null && data != 0) {
        this.WelcomeMessage = data
      }
    });

  }

  SetPermissions() {
    this.permission = true
    if (AppComponent.theUser.department == null || AppComponent.theUser.department == undefined) {
      AppComponent.theUser.department = "Reception"
      this.permission = false
    }
    else {
      if (AppComponent.theUser.department == "Admin") {
        this.permission = true
      }
      else if (AppComponent.theUser.department == "Reception") {
        this.permission = false
      }
    }
  }

  showCustomNotification(Room : any) {
    let room = "SOS From Room " + Room
    let options = {
      body: 'SOS',
      icon: './assets/image/sos_on.png',
      badge: './assets/image/sos_on.png',
      image: './assets/image/soswarning.gif',
    }
    let notification: Notification = new Notification(room, options);
  }

  doorOpensByRoom() {
    this.router.navigate([("DoorOpensByRoom")]);
  }

  doorOpensByUser() {
    this.router.navigate([("DoorOpensByUser")]);
  }

  setTheSelectedRoom() {
    let OLD_ROOM = ROOMCLASS.searchRoom(this.Rooms, this.SelectedRooms[0].RoomNumber)
    let NEW_ROOM = ROOMCLASS.searchRoom(this.Rooms, this.SelectedRooms[1].RoomNumber)
    OLD_ROOM.selected = 0
    NEW_ROOM.selected = 1
  }

  SetLanguageArabic() {
    localStorage.setItem("Language", "2")
    this.LANGUAGE = Languages.ar
    let a = document.getElementById('arabic')
    a != null ? a.style.opacity = "0.5" : null
    let e = document.getElementById('english')
    e != null ? e.style.opacity = "1" : null
    this.setLanguage()
  }

  SetLanguageEnglish() {
    localStorage.setItem("Language", "1")
    this.LANGUAGE = Languages.en
    let a = document.getElementById('arabic')
    a != null ? a.style.opacity = "1" : null
    let e = document.getElementById('english')
    e != null ? e.style.opacity = "0.5" : null
    this.setLanguage()
  }

  setDefaultLanguage() {
    let l = localStorage.getItem("Language")
    if (l != null) {
      if (l == "1") {
        this.LANGUAGE = Languages.en
      }
      else if (l == "2") {
        this.LANGUAGE = Languages.ar
      }
      else {
        this.LANGUAGE = Languages.en
      }
    }
    else {
      this.LANGUAGE = Languages.en
    }
  }



  setLanguage() {
    let q = document.getElementById("generalSettings0")
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 1) : null
    let w = document.getElementById('doorWarning')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 2) : null
    let e = document.getElementById('setWelcomeMessage00')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 3) : null
    let r = document.getElementById('changeLogo')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 4) : null
    let t = document.getElementById('setCheckinModeDuration')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 5) : null
    let y = document.getElementById('setCheckoutModeDuration')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 6) : null
    let a = document.getElementById('setpointTempreture')
    a != null ? a.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 7) : null
    let s = document.getElementById('setpointTempretureInterval')
    s != null ? s.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 8) : null
    let d = document.getElementById('roomSettings11')
    d != null ? d.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 9) : null
    let f = document.getElementById('buildings')
    f != null ? f.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 10) : null
    let g = document.getElementById('floors')
    g != null ? g.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 11) : null
    let h = document.getElementById('roomTypes')
    h != null ? h.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 12) : null
    let q1 = document.getElementById('rooms')
    q1 != null ? q1.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 13) : null
    let w1 = document.getElementById('suites')
    w1 != null ? w1.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 14) : null
    let e1 = document.getElementById('users')
    e1 != null ? e1.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 15) : null
    let r1 = document.getElementById('addUser')
    r1 != null ? r1.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 16) : null
    let t1 = document.getElementById('deleteuser')
    t1 != null ? t1.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 17) : null
    let y1 = document.getElementById('showAllUsers')
    y1 != null ? y1.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 18) : null
    let a1 = document.getElementById('ChangePassword')
    a1 != null ? a1.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 19) : null
    let s1 = document.getElementById('addFacilityType')
    s1 != null ? s1.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 20) : null
    let d1 = document.getElementById('addFacility')
    d1 != null ? d1.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 21) : null
    let f1 = document.getElementById('facilities')
    f1 != null ? f1.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 22) : null
    let g1 = document.getElementById('orderReports')
    g1 != null ? g1.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 23) : null
    let h1 = document.getElementById('ordersByRoom')
    h1 != null ? h1.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 24) : null
    let q12 = document.getElementById('ordersBySuite')
    q12 != null ? q12.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 25) : null
    let w12 = document.getElementById('ordersByFloor')
    w12 != null ? w12.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 26) : null
    let e12 = document.getElementById('ordersByBuilding')
    e12 != null ? e12.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 27) : null
    let r12 = document.getElementById('ordersByReservation')
    r12 != null ? r12.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 28) : null
    let t12 = document.getElementById('ordersByClient')
    t12 != null ? t12.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 29) : null
    let y12 = document.getElementById('ordersByType')
    y12 != null ? y12.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 30) : null
    let a12 = document.getElementById('reports')
    a12 != null ? a12.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 32) : null
    let s12 = document.getElementById('dooropensByRoom')
    s12 != null ? s12.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 33) : null
    let d12 = document.getElementById('dooropensByUser')
    d12 != null ? d12.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 34) : null
    let f12 = document.getElementById('noOrders')
    f12 != null ? f12.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 35) : null
    let g12 = document.getElementById('guestInfo00')
    g12 != null ? g12.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 36) : null
    let h12 = document.getElementById('checkin')
    h12 != null ? h12.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 37) : null
    let f13 = document.getElementById('nights')
    f13 != null ? f13.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 38) : null
    let g13 = document.getElementById('checkout')
    g13 != null ? g13.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 39) : null
    let h13 = document.getElementById('roomNumber')
    h13 != null ? h13.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 40) : null
    let q123 = document.getElementById('additionalRooms')
    q123 != null ? q123.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 41) : null
    let w123 = document.getElementById('roomDevicesInfo')
    w123 != null ? w123.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 42) : null
    let e123 = document.getElementById('doorStatus')
    e123 != null ? e123.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 43) : null
    let t123 = document.getElementById('power')
    t123 != null ? t123.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 45) : null
    let y123 = document.getElementById('powerOff')
    y123 != null ? y123.innerText = this.MyTexts.getText(localStorage.getItem('Language'), 46) : null
    let a123 = document.getElementById('curtain')
    a123 != null ? a123.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 47) : null
    let s123 = document.getElementById('closeCurtain')
    s123 != null ? s123.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 48) : null
    let d123 = document.getElementById('temperature')
    d123 != null ? d123.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 49) : null
    let f123 = document.getElementById('sendMessageToRoom')
    f123 != null ? f123.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 50) : null
    let g123 = document.getElementById('sendMessage')
    g123 != null ? g123.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 51) : null
    let h123 = document.getElementById('setRoomOUtOfService')
    h123 != null ? h123.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 52) : null
    let t1234 = document.getElementById('addInvoice')
    t1234 != null ? t1234.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 53) : null
    let a1234 = document.getElementById('checkOut')
    a1234 != null ? a1234.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 55) : null
    let s1234 = document.getElementById('reservations')
    s1234 != null ? s1234.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 210) : null
    let d1234 = document.getElementById('rating')
    d1234 != null ? d1234.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 211) : null
    let f1234 = document.getElementById('powerOn')
    f1234 != null ? f1234.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 212) : null
    let g1234 = document.getElementById('addCleanupOrder')
    g1234 != null ? g1234.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 213) : null
    let h1234 = document.getElementById('powerOnByCard')
    h1234 != null ? h1234.innerText = this.MyTexts.getText(localStorage.getItem('Language'), 214) : null
    let h12345 = document.getElementById('checkin0000')
    h12345 != null ? h12345.innerText = this.MyTexts.getText(localStorage.getItem('Language'), 215) : null
    let rrtt = document.getElementById('setProjectSettings')
    rrtt != null ? rrtt.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 220) : null
    let rrtt0 = document.getElementById('moveRoom')
    rrtt0 != null ? rrtt0.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 221) : null
    let rrtt011 = document.getElementById('lockBattery123')
    rrtt011 != null ? rrtt011.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 222) : null
    let rrtt022 = document.getElementById('doorSensorBattery123')
    rrtt022 != null ? rrtt022.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 223) : null
    let ert = document.getElementById('sendClientSMS')
    ert != null ? ert.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 246):null
    let erts = document.getElementById('clients')
    erts != null ? erts.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 248):null
    let erts1 = document.getElementById('clients2')
    erts1!= null ? erts1.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 248):null
    let erts2 = document.getElementById('extendStay')
    erts2 != null ? erts2.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 249):null
  }

  getDoorOpenTranslation() {
    return this.MyTexts.getText(localStorage.getItem('Language'), 44)
  }

  translateAcPower() {
    if (this.SelectedRoomDevices.ac.power == 1 || this.SelectedRoomDevices.ac.power == 3) {
      return this.translates.getTranslation('off',this.LANGUAGE)
    }
    else if (this.SelectedRoomDevices.ac.power == 0 || this.SelectedRoomDevices.ac.power == 2) {
      return this.translates.getTranslation('on',this.LANGUAGE)
    }
    else {
      return this.translates.getTranslation('on',this.LANGUAGE)
    }
  }

  translateAcUp() {
    return this.translates.getTranslation('acUp',this.LANGUAGE)
  }

  translateAcDown() {
    return this.translates.getTranslation('acDown',this.LANGUAGE)
  }

  translateLockBattery() {
    return this.translates.getTranslation('lockBattery',this.LANGUAGE)
  }

  translateDoorStatus() {
    return this.translates.getTranslation('doorStatus',this.LANGUAGE)

  }

  translateReservationActions() {
    return this.translates.getTranslation('actions',this.LANGUAGE)
  }

  translateDoorSensorBattery() {
    return this.translates.getTranslation('doorSensorBattery',this.LANGUAGE)
  }

  translateOpenCurtain() {
    return this.translates.getTranslation('openCurtain',this.LANGUAGE)
  }

  translateCloseCurtain() {
    return this.translates.getTranslation('closeCurtain',this.LANGUAGE)
  }

  translateCurtainStatus() {
    return this.translates.getTranslation('curtainStatus',this.LANGUAGE)
  }

  translateSendClientMessage() {
    return this.translates.getTranslation('sendClientSMS',this.LANGUAGE)
  }

  translatePowerOff() {
    return this.translates.getTranslation('powerOff',this.LANGUAGE)
  }

  translatePowerByCard() {
    return this.translates.getTranslation('powerByCard',this.LANGUAGE)
  }

  translatePowerOn() {
    return this.translates.getTranslation('powerOn',this.LANGUAGE)
  }

  getTranslation(key: string): string 
  {
    return this.translates.getTranslation(key, this.LANGUAGE);
  }

  moveRoomGuest() {

  }

  onSelectBuilding($event:Event) {
    if (this.selectedBuilding != null && this.selectedBuilding != undefined) {
      if (this.selectedBuilding == 0) {
        for (let j = 0; j < this.Floors.length; j++) {
          let floor = document.getElementById('Floor' + j)
          floor != null ? floor.style.display = 'block' : null
          let checkoutFloor = document.getElementById('CheckoutFloor' + j)
          checkoutFloor != null ? checkoutFloor.style.display = 'block' : null
          let laundryFloor = document.getElementById('LaundryFloor' + j)
          laundryFloor != null ? laundryFloor.style.display = 'block' : null
          let cleanupFloor = document.getElementById('CleanupFloor' + j)
          cleanupFloor != null ? cleanupFloor.style.display = 'block' : null
          let rsFloor = document.getElementById('RoomserviceFloor' + j)
          rsFloor != null ? rsFloor.style.display = 'block' : null
          let restFloor = document.getElementById('RestaurantFloor' + j)
          restFloor != null ? restFloor.style.display = 'block' : null
          let sosFloor = document.getElementById('SOSFloor' + j)
          sosFloor != null ? sosFloor.style.display = 'block' : null
          let vFloor = document.getElementById('vacantFloor' + j)
          vFloor != null ? vFloor.style.display = 'block' : null
          let oFloor = document.getElementById('occupiedFloor' + j)
          oFloor != null ? oFloor.style.display = 'block' : null
          let oosFloor = document.getElementById('oosFloor' + j)
          oosFloor != null ? oosFloor.style.display = 'block' : null
          let vsFloor = document.getElementById('vsFloor' + j)
          vsFloor != null ? vsFloor.style.display = 'block' : null
          let pFloor = document.getElementById('powerFloor' + j)
          pFloor != null ? pFloor.style.display = 'block' : null
          let curFloor = document.getElementById('curtainFloor' + j)
          curFloor != null ? curFloor.style.display = 'block' : null
          let dFloor = document.getElementById('doorFloor' + j)
          dFloor != null ? dFloor.style.display = 'block' : null
        }
      }
      else {
        let index = this.selectedBuilding - 1
        for (let j = 0; j < this.Floors.length; j++) {
          if (this.Floors[j].building_id == this.Buildings[index].id) {
            let floor = document.getElementById('Floor' + j)
            floor != null ? floor.style.display = 'block' : null
            let checkoutFloor = document.getElementById('CheckoutFloor' + j)
            checkoutFloor != null ? checkoutFloor.style.display = 'block' : null
            let laundryFloor = document.getElementById('LaundryFloor' + j)
            laundryFloor != null ? laundryFloor.style.display = 'block' : null
            let cleanupFloor = document.getElementById('CleanupFloor' + j)
            cleanupFloor != null ? cleanupFloor.style.display = 'block' : null
            let rsFloor = document.getElementById('RoomserviceFloor' + j)
            rsFloor != null ? rsFloor.style.display = 'block' : null
            let restFloor = document.getElementById('RestaurantFloor' + j)
            restFloor != null ? restFloor.style.display = 'block' : null
            let sosFloor = document.getElementById('SOSFloor' + j)
            sosFloor != null ? sosFloor.style.display = 'block' : null
            let vFloor = document.getElementById('vacantFloor' + j)
            vFloor != null ? vFloor.style.display = 'block' : null
            let oFloor = document.getElementById('occupiedFloor' + j)
            oFloor != null ? oFloor.style.display = 'block' : null
            let oosFloor = document.getElementById('oosFloor' + j)
            oosFloor != null ? oosFloor.style.display = 'block' : null
            let vsFloor = document.getElementById('vsFloor' + j)
            vsFloor != null ? vsFloor.style.display = 'block' : null
            let pFloor = document.getElementById('powerFloor' + j)
            pFloor != null ? pFloor.style.display = 'block' : null
            let curFloor = document.getElementById('curtainFloor' + j)
            curFloor != null ? curFloor.style.display = 'block' : null
            let dFloor = document.getElementById('doorFloor' + j)
            dFloor != null ? dFloor.style.display = 'block' : null
          }
          else {
            let floor = document.getElementById('Floor' + j)
            floor != null ? floor.style.display = 'none' : null
            let checkoutFloor = document.getElementById('CheckoutFloor' + j)
            checkoutFloor != null ? checkoutFloor.style.display = 'none' : null
            let laundryFloor = document.getElementById('LaundryFloor' + j)
            laundryFloor != null ? laundryFloor.style.display = 'none' : null
            let cleanupFloor = document.getElementById('CleanupFloor' + j)
            cleanupFloor != null ? cleanupFloor.style.display = 'none' : null
            let rsFloor = document.getElementById('RoomserviceFloor' + j)
            rsFloor != null ? rsFloor.style.display = 'none' : null
            let restFloor = document.getElementById('RestaurantFloor' + j)
            restFloor != null ? restFloor.style.display = 'none' : null
            let sosFloor = document.getElementById('SOSFloor' + j)
            sosFloor != null ? sosFloor.style.display = 'none' : null
            let vFloor = document.getElementById('vacantFloor' + j)
            vFloor != null ? vFloor.style.display = 'none' : null
            let oFloor = document.getElementById('occupiedFloor' + j)
            oFloor != null ? oFloor.style.display = 'none' : null
            let oosFloor = document.getElementById('oosFloor' + j)
            oosFloor != null ? oosFloor.style.display = 'none' : null
            let vsFloor = document.getElementById('vsFloor' + j)
            vsFloor != null ? vsFloor.style.display = 'none' : null
            let pFloor = document.getElementById('powerFloor' + j)
            pFloor != null ? pFloor.style.display = 'none' : null
            let curFloor = document.getElementById('curtainFloor' + j)
            curFloor != null ? curFloor.style.display = 'none' : null
            let dFloor = document.getElementById('doorFloor' + j)
            dFloor != null ? dFloor.style.display = 'none' : null
          }
        }
      }

      this.selectedFloor0 = this.AllFloors[0]
    }
  }

  onSelectFloor($event:Event) {
    if (this.selectedFloor0 != null && this.selectedFloor0 != undefined) {
      if (this.selectedFloor0 == "all") {
        if (this.selectedBuilding == 0) {
          for (let i = 0; i < this.Floors.length; i++) {
            let floor = document.getElementById('Floor' + i)
          floor != null ? floor.style.display = 'block' : null
          let checkoutFloor = document.getElementById('CheckoutFloor' + i)
          checkoutFloor != null ? checkoutFloor.style.display = 'block' : null
          let laundryFloor = document.getElementById('LaundryFloor' + i)
          laundryFloor != null ? laundryFloor.style.display = 'block' : null
          let cleanupFloor = document.getElementById('CleanupFloor' + i)
          cleanupFloor != null ? cleanupFloor.style.display = 'block' : null
          let rsFloor = document.getElementById('RoomserviceFloor' + i)
          rsFloor != null ? rsFloor.style.display = 'block' : null
          let restFloor = document.getElementById('RestaurantFloor' + i)
          restFloor != null ? restFloor.style.display = 'block' : null
          let sosFloor = document.getElementById('SOSFloor' + i)
          sosFloor != null ? sosFloor.style.display = 'block' : null
          let vFloor = document.getElementById('vacantFloor' + i)
          vFloor != null ? vFloor.style.display = 'block' : null
          let oFloor = document.getElementById('occupiedFloor' + i)
          oFloor != null ? oFloor.style.display = 'block' : null
          let oosFloor = document.getElementById('oosFloor' + i)
          oosFloor != null ? oosFloor.style.display = 'block' : null
          let vsFloor = document.getElementById('vsFloor' + i)
          vsFloor != null ? vsFloor.style.display = 'block' : null
          let pFloor = document.getElementById('powerFloor' + i)
          pFloor != null ? pFloor.style.display = 'block' : null
          let curFloor = document.getElementById('curtainFloor' + i)
          curFloor != null ? curFloor.style.display = 'block' : null
          let dFloor = document.getElementById('doorFloor' + i)
          dFloor != null ? dFloor.style.display = 'block' : null
          }
        }
        else {
          for (let i = 0; i < this.Floors.length; i++) {
            if (this.Floors[i].building_id == this.Buildings[(this.selectedBuilding - 1)].id) {
              let floor = document.getElementById('Floor' + i)
              floor != null ? floor.style.display = 'block' : null
              let checkoutFloor = document.getElementById('CheckoutFloor' + i)
              checkoutFloor != null ? checkoutFloor.style.display = 'block' : null
              let laundryFloor = document.getElementById('LaundryFloor' + i)
              laundryFloor != null ? laundryFloor.style.display = 'block' : null
              let cleanupFloor = document.getElementById('CleanupFloor' + i)
              cleanupFloor != null ? cleanupFloor.style.display = 'block' : null
              let rsFloor = document.getElementById('RoomserviceFloor' + i)
              rsFloor != null ? rsFloor.style.display = 'block' : null
              let restFloor = document.getElementById('RestaurantFloor' + i)
              restFloor != null ? restFloor.style.display = 'block' : null
              let sosFloor = document.getElementById('SOSFloor' + i)
              sosFloor != null ? sosFloor.style.display = 'block' : null
              let vFloor = document.getElementById('vacantFloor' + i)
              vFloor != null ? vFloor.style.display = 'block' : null
              let oFloor = document.getElementById('occupiedFloor' + i)
              oFloor != null ? oFloor.style.display = 'block' : null
              let oosFloor = document.getElementById('oosFloor' + i)
              oosFloor != null ? oosFloor.style.display = 'block' : null
              let vsFloor = document.getElementById('vsFloor' + i)
              vsFloor != null ? vsFloor.style.display = 'block' : null
              let pFloor = document.getElementById('powerFloor' + i)
              pFloor != null ? pFloor.style.display = 'block' : null
              let curFloor = document.getElementById('curtainFloor' + i)
              curFloor != null ? curFloor.style.display = 'block' : null
              let dFloor = document.getElementById('doorFloor' + i)
              dFloor != null ? dFloor.style.display = 'block' : null
            }
            else {
              let floor = document.getElementById('Floor' + i)
              floor != null ? floor.style.display = 'none' : null
              let checkoutFloor = document.getElementById('CheckoutFloor' + i)
              checkoutFloor != null ? checkoutFloor.style.display = 'none' : null
              let laundryFloor = document.getElementById('LaundryFloor' + i)
              laundryFloor != null ? laundryFloor.style.display = 'none' : null
              let cleanupFloor = document.getElementById('CleanupFloor' + i)
              cleanupFloor != null ? cleanupFloor.style.display = 'none' : null
              let rsFloor = document.getElementById('RoomserviceFloor' + i)
              rsFloor != null ? rsFloor.style.display = 'none' : null
              let restFloor = document.getElementById('RestaurantFloor' + i)
              restFloor != null ? restFloor.style.display = 'none' : null
              let sosFloor = document.getElementById('SOSFloor' + i)
              sosFloor != null ? sosFloor.style.display = 'none' : null
              let vFloor = document.getElementById('vacantFloor' + i)
              vFloor != null ? vFloor.style.display = 'none' : null
              let oFloor = document.getElementById('occupiedFloor' + i)
              oFloor != null ? oFloor.style.display = 'none' : null
              let oosFloor = document.getElementById('oosFloor' + i)
              oosFloor != null ? oosFloor.style.display = 'none' : null
              let vsFloor = document.getElementById('vsFloor' + i)
              vsFloor != null ? vsFloor.style.display = 'none' : null
              let pFloor = document.getElementById('powerFloor' + i)
              pFloor != null ? pFloor.style.display = 'none' : null
              let curFloor = document.getElementById('curtainFloor' + i)
              curFloor != null ? curFloor.style.display = 'none' : null
              let dFloor = document.getElementById('doorFloor' + i)
              dFloor != null ? dFloor.style.display = 'none' : null
            }

          }
        }

      }
      else {

        if (this.selectedBuilding == 0) {
          for (let i = 0; i < this.Floors.length; i++) {
            if (this.Floors[i].floorNumber == this.selectedFloor0) {
              let floor = document.getElementById('Floor' + i)
              floor != null ? floor.style.display = 'block' : null
              let checkoutFloor = document.getElementById('CheckoutFloor' + i)
              checkoutFloor != null ? checkoutFloor.style.display = 'block' : null
              let laundryFloor = document.getElementById('LaundryFloor' + i)
              laundryFloor != null ? laundryFloor.style.display = 'block' : null
              let cleanupFloor = document.getElementById('CleanupFloor' + i)
              cleanupFloor != null ? cleanupFloor.style.display = 'block' : null
              let rsFloor = document.getElementById('RoomserviceFloor' + i)
              rsFloor != null ? rsFloor.style.display = 'block' : null
              let restFloor = document.getElementById('RestaurantFloor' + i)
              restFloor != null ? restFloor.style.display = 'block' : null
              let sosFloor = document.getElementById('SOSFloor' + i)
              sosFloor != null ? sosFloor.style.display = 'block' : null
              let vFloor = document.getElementById('vacantFloor' + i)
              vFloor != null ? vFloor.style.display = 'block' : null
              let oFloor = document.getElementById('occupiedFloor' + i)
              oFloor != null ? oFloor.style.display = 'block' : null
              let oosFloor = document.getElementById('oosFloor' + i)
              oosFloor != null ? oosFloor.style.display = 'block' : null
              let vsFloor = document.getElementById('vsFloor' + i)
              vsFloor != null ? vsFloor.style.display = 'block' : null
              let pFloor = document.getElementById('powerFloor' + i)
              pFloor != null ? pFloor.style.display = 'block' : null
              let curFloor = document.getElementById('curtainFloor' + i)
              curFloor != null ? curFloor.style.display = 'block' : null
              let dFloor = document.getElementById('doorFloor' + i)
              dFloor != null ? dFloor.style.display = 'block' : null
            }
            else {
              let floor = document.getElementById('Floor' + i)
              floor != null ? floor.style.display = 'none' : null
              let checkoutFloor = document.getElementById('CheckoutFloor' + i)
              checkoutFloor != null ? checkoutFloor.style.display = 'none' : null
              let laundryFloor = document.getElementById('LaundryFloor' + i)
              laundryFloor != null ? laundryFloor.style.display = 'none' : null
              let cleanupFloor = document.getElementById('CleanupFloor' + i)
              cleanupFloor != null ? cleanupFloor.style.display = 'none' : null
              let rsFloor = document.getElementById('RoomserviceFloor' + i)
              rsFloor != null ? rsFloor.style.display = 'none' : null
              let restFloor = document.getElementById('RestaurantFloor' + i)
              restFloor != null ? restFloor.style.display = 'none' : null
              let sosFloor = document.getElementById('SOSFloor' + i)
              sosFloor != null ? sosFloor.style.display = 'none' : null
              let vFloor = document.getElementById('vacantFloor' + i)
              vFloor != null ? vFloor.style.display = 'none' : null
              let oFloor = document.getElementById('occupiedFloor' + i)
              oFloor != null ? oFloor.style.display = 'none' : null
              let oosFloor = document.getElementById('oosFloor' + i)
              oosFloor != null ? oosFloor.style.display = 'none' : null
              let vsFloor = document.getElementById('vsFloor' + i)
              vsFloor != null ? vsFloor.style.display = 'none' : null
              let pFloor = document.getElementById('powerFloor' + i)
              pFloor != null ? pFloor.style.display = 'none' : null
              let curFloor = document.getElementById('curtainFloor' + i)
              curFloor != null ? curFloor.style.display = 'none' : null
              let dFloor = document.getElementById('doorFloor' + i)
              dFloor != null ? dFloor.style.display = 'none' : null
            }
          }
        }
        else {
          for (let i = 0; i < this.Floors.length; i++) {
            if (this.Floors[i].floorNumber == this.selectedFloor0 && this.Floors[i].building_id == this.Buildings[(this.selectedBuilding - 1)].id) {
              let floor = document.getElementById('Floor' + i)
              floor != null ? floor.style.display = 'block' : null
              let checkoutFloor = document.getElementById('CheckoutFloor' + i)
              checkoutFloor != null ? checkoutFloor.style.display = 'block' : null
              let laundryFloor = document.getElementById('LaundryFloor' + i)
              laundryFloor != null ? laundryFloor.style.display = 'block' : null
              let cleanupFloor = document.getElementById('CleanupFloor' + i)
              cleanupFloor != null ? cleanupFloor.style.display = 'block' : null
              let rsFloor = document.getElementById('RoomserviceFloor' + i)
              rsFloor != null ? rsFloor.style.display = 'block' : null
              let restFloor = document.getElementById('RestaurantFloor' + i)
              restFloor != null ? restFloor.style.display = 'block' : null
              let sosFloor = document.getElementById('SOSFloor' + i)
              sosFloor != null ? sosFloor.style.display = 'block' : null
              let vFloor = document.getElementById('vacantFloor' + i)
              vFloor != null ? vFloor.style.display = 'block' : null
              let oFloor = document.getElementById('occupiedFloor' + i)
              oFloor != null ? oFloor.style.display = 'block' : null
              let oosFloor = document.getElementById('oosFloor' + i)
              oosFloor != null ? oosFloor.style.display = 'block' : null
              let vsFloor = document.getElementById('vsFloor' + i)
              vsFloor != null ? vsFloor.style.display = 'block' : null
              let pFloor = document.getElementById('powerFloor' + i)
              pFloor != null ? pFloor.style.display = 'block' : null
              let curFloor = document.getElementById('curtainFloor' + i)
              curFloor != null ? curFloor.style.display = 'block' : null
              let dFloor = document.getElementById('doorFloor' + i)
              dFloor != null ? dFloor.style.display = 'block' : null
            }
            else {
              let floor = document.getElementById('Floor' + i)
              floor != null ? floor.style.display = 'none' : null
              let checkoutFloor = document.getElementById('CheckoutFloor' + i)
              checkoutFloor != null ? checkoutFloor.style.display = 'none' : null
              let laundryFloor = document.getElementById('LaundryFloor' + i)
              laundryFloor != null ? laundryFloor.style.display = 'none' : null
              let cleanupFloor = document.getElementById('CleanupFloor' + i)
              cleanupFloor != null ? cleanupFloor.style.display = 'none' : null
              let rsFloor = document.getElementById('RoomserviceFloor' + i)
              rsFloor != null ? rsFloor.style.display = 'none' : null
              let restFloor = document.getElementById('RestaurantFloor' + i)
              restFloor != null ? restFloor.style.display = 'none' : null
              let sosFloor = document.getElementById('SOSFloor' + i)
              sosFloor != null ? sosFloor.style.display = 'none' : null
              let vFloor = document.getElementById('vacantFloor' + i)
              vFloor != null ? vFloor.style.display = 'none' : null
              let oFloor = document.getElementById('occupiedFloor' + i)
              oFloor != null ? oFloor.style.display = 'none' : null
              let oosFloor = document.getElementById('oosFloor' + i)
              oosFloor != null ? oosFloor.style.display = 'none' : null
              let vsFloor = document.getElementById('vsFloor' + i)
              vsFloor != null ? vsFloor.style.display = 'none' : null
              let pFloor = document.getElementById('powerFloor' + i)
              pFloor != null ? pFloor.style.display = 'none' : null
              let curFloor = document.getElementById('curtainFloor' + i)
              curFloor != null ? curFloor.style.display = 'none' : null
              let dFloor = document.getElementById('doorFloor' + i)
              dFloor != null ? dFloor.style.display = 'none' : null
            }
          }
        }
      }

    }
  }

  setThemeMode() {
    let Body = document.querySelector('body')
    if (Body != null ) {
      if (localStorage.getItem('CurrentMode') == "0") {
        Body.style.backgroundColor = "black"
        localStorage.setItem('CurrentMode', "1")
      }
      else if (localStorage.getItem('CurrentMode') == "1") {
        Body.style.backgroundColor = "white"
        localStorage.setItem('CurrentMode', "0")
      }
    }
  }

  reservations() {
    this.router.navigate(['reservations'])
  }

  floorClicked(i:number) {
    if (this.FloorsVisible[i]) {
      this.FloorsVisible[i] = false
      let image = document.getElementById("DropImage"+i) as HTMLImageElement
      if (image != null) {
        image.src = "../assets/image/drop_down.png"
      }
    }
    else {
      this.FloorsVisible[i] = true
      let image = document.getElementById("DropImage"+i) as HTMLImageElement
      if (image != null) {
        image.src = "../assets/image/pull_up.png"
      }
    }
  }

  resendLinkSMSToClientMobile() {
    if (this.selectedRoom == null || this.selectedRoom == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select room", theMessage: "no room selected please select room" } })
      return
    }
    if (this.selectedRoom.roomStatus != 2) {
      this.dialog.open(UserDialogComponent, { data: { title: "Room Unreserved", theMessage: "this room is unreserved" } })
      return
    }
    if (this.selectedRoom.ReservationNumber == 0) {
      this.dialog.open(UserDialogComponent, { data: { title: "Room Unreserved", theMessage: "this room is unreserved" } })
      return
    }
    if (this.SelectedRoomReservation == null || this.SelectedRoomReservation == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "no reservation", theMessage: "no reservation for this room" } })
      return
    }
    let conf = new MatDialogConfig()
    conf.width = "60%"
    conf.data = {"reservation":this.SelectedRoomReservation,"error":""}
    this.dialog.open(SendMessageDialogComponent,conf)
  }

  getLocation() {
    var options = {maximumAge:2000} //timeout:60000,
    navigator.geolocation.watchPosition((position)=>{
      var latitude = position.coords.latitude
      var longitude = position.coords.longitude
      console.log("location "+latitude+" "+longitude)
    },(error)=>{
      console.log("location "+error)
    })
  }

  goToClients() {
    this.router.navigate(['clients'])
  }

  // the open restaurant order of the selected room is cancelled (what is served can not be): the charge at the PMS, if any, is voided by the server
  cancelRestaurantOrder() {
    let room = this.selectedRoom
    if (room == null || !(room.Restaurant > 0)) {
      this.dialog.open(UserDialogComponent, { data: { title: "No order", theMessage: "this room has no open restaurant order" } })
      return
    }
    let find = new FormData()
    find.append("facility_id", room.Facility)
    find.append("room_number", room.RoomNumber)
    find.append("my_token", AppComponent.MyToken)
    AppComponent.httpCaler.post<any>(AppComponent.apiUrlFacilities + "getRestOrder", find).subscribe({next:(found)=>{
      if (found.result != "success" || !found.order) {
        this.dialog.open(UserDialogComponent, { data: { title: "No order", theMessage: "there is no open restaurant order for this room" } })
        return
      }
      if (!window.confirm("Cancel the restaurant order " + found.order.id + " of room " + room.RoomNumber + " (total " + found.order.total + ")?")) {
        return
      }
      let cancel = new FormData()
      cancel.append("order_id", found.order.id)
      cancel.append("my_token", AppComponent.MyToken)
      AppComponent.httpCaler.post<any>(AppComponent.apiUrlFacilities + "cancelRestOrder", cancel).subscribe({next:(done)=>{
        if (done.result == "success") {
          this.dialog.open(UserDialogComponent, { data: { title: "Done", theMessage: "the order was cancelled" } })
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: "Not cancelled", theMessage: done.error } })
        }
      }, error:(e)=>{
        this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: String(e.message ?? e) } })
      }})
    }, error:(e)=>{
      this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: String(e.message ?? e) } })
    }})
  }

  extendStay() {
    if (this.selectedRoom == null) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select room", theMessage: "no room selected please select room" } })
      return
    }
    if (this.selectedRoom.roomStatus != 2) {
      this.dialog.open(UserDialogComponent, { data: { title: "Room Unreserved", theMessage: "this room is unreserved" } })
      return
    }
    if (this.selectedRoom.ReservationNumber == 0) {
      this.dialog.open(UserDialogComponent, { data: { title: "Room Unreserved", theMessage: "this room is unreserved" } })
      return
    }
    if (this.SelectedRoomReservation == null || this.SelectedRoomReservation == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "no reservation", theMessage: "no reservation for this room" } })
      return
    }
    let conf = new MatDialogConfig()
    conf.width = "60%"
    conf.data = this.SelectedRoomReservation
    let d = this.dialog.open(ExtendStayComponent,conf)
    d.afterClosed().subscribe((result)=>{
      console.log(result)
      if (result != null) {
        this.SelectedRoomReservation = result
        this.SelectedRoomReservation.EndDate = result.EndDate
        console.log(this.SelectedRoomReservation)
      }
    })
  }

  setRoomTempVisibility(room:ROOMCLASS) {
    if (room.temp == 0) {
      return false
    }
    return true
  }

  getTempTranslation() {
    let d123 = document.getElementById('temperature')
    d123 != null ? d123.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 49) : null
  }

  getAdditionalRooms(rooms:string) {
    if (rooms == "0") {
      return "No"
    }
    return rooms
  }

  setGuestInfoTranslation() {
    let g12 = document.getElementById('guestInfo00')
    g12 != null ? g12.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 36) : null
  }

  issueCard() 
  {
    if (this.selectedRoom == null || this.selectedRoom == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select room", theMessage: "no room selected please select room" } })
      return
    }
    if (this.selectedRoom.roomStatus != 2) {
      this.dialog.open(UserDialogComponent, { data: { title: "Room Unreserved", theMessage: "this room is unreserved" } })
      return
    }
    if (this.SelectedRoomReservation == null || this.SelectedRoomReservation == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "no reservation", theMessage: "no reservation for this room" } })
      return
    }
    console.log("issue card "+this.SelectedRoomReservation.EndDate+" "+AppComponent.ProjectVariables.CheckoutTime)
    if (this.cardIssuer != null) 
    {
        this.cardIssuer.issueCard(new Card(CardIssuer.NoneAction, "5", this.SelectedRoomReservation.StartDate, this.SelectedRoomReservation.EndDate+" "+AppComponent.ProjectVariables.CheckoutTime,this.cardIssuer.getLockNumber(this.selectedRoom),""))
    }
    else 
    {
      this.dialog.open(UserDialogComponent, { data: { title: "card issuer null", theMessage: "card issuer is not selected" } })
      return
    }
  }

  cancelCard() 
  {
    if (this.cardIssuer != null) 
    {
      this.cardIssuer.cancelCard()
    }
    else 
    {
      this.dialog.open(UserDialogComponent, { data: { title: "card issuer null", theMessage: "card issuer is not selected" } })
      return
    }
  }

  readCard() 
  {
    console.log(this.cardIssuer)
    if (this.cardIssuer != null) 
    {
      this.cardIssuer.readCard(this.dialog)
    }
    else 
    {
      this.dialog.open(UserDialogComponent, { data: { title: "card issuer null", theMessage: "card issuer is not selected" } })
      return
    }
  }

  getCardIssuers() 
  {
    let savedIssuer = localStorage.getItem('CardIssuer')
    let x = this.issuersRef.valueChanges().subscribe( async (issuers:any) => {
        issuers.forEach((issuer:any) => {
          this.cardIssuers.push(new CardIssuer(issuer.name,"",true, issuer.active, issuer.card_type, this.db))
        })
        AppComponent.cardIssuers = this.cardIssuers
        if (this.cardIssuers.length > 0) 
        {
          this.cardIssuersVisibility = true
        }
        else 
        {
          this.cardIssuersVisibility = false
        }
        x.unsubscribe()
        if (this.cardIssuers.length > 0) 
        {
          if (savedIssuer == null) 
          {
            let config = new MatDialogConfig()
            config.width = "60%"
            config.data = this.cardIssuers
            let d = this.dialog.open(SelectMyCardIssuerComponent, config)
            d.afterClosed().subscribe((result:any) => {
              console.log("selected issuer "+result)
              console.log(result)
              if (result != null) 
              {
                this.cardIssuer = new CardIssuer(result.name,"",true, result.active, result.card_type, this.db)
                localStorage.setItem('CardIssuer', this.cardIssuer.name)
                this.cardIssuer.freeCard()
                this.cardIssuer.setIssuerListener(this.db)
              }
            })
          }
          else 
          {
            this.cardIssuers.forEach((issuer:CardIssuer) => {
              if (issuer.name == savedIssuer) 
              {
                this.cardIssuer = issuer
                this.cardIssuer.freeCard()
                this.cardIssuer.setIssuerListener(this.db)
              }
            })
          }
        }
    })
  }

  getLoading(issuer:CardIssuer|null) 
  {
    if (issuer != null) 
    {
      if (issuer.currentAction == CardIssuer.NoneAction) 
      {
        return false
      }
      else 
      {
        return true
      }
    }
    else 
    {
      return false
    }
  }

  getActionResult() 
  {
    if (this.cardIssuer.action_result) 
    {
      return ""
    }
    else 
    {
      return "failed"
    }
  }

}
