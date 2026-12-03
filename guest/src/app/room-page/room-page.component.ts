import { Component, OnDestroy, signal } from '@angular/core';
import { AppComponent } from '../app.component';
import { NavigationEnd, Router } from '@angular/router';
import { HttpClient } from '@angular/common/http';
import { MessageDialogComponent } from '../message-dialog/message-dialog.component';
import { MatDialog, MatDialogConfig, MatDialogRef } from '@angular/material/dialog';
import { ROOMCLASS } from '../ROOMCLASS';
import { MatTabsModule, MatTabGroup, MatTabChangeEvent, MatTab } from '@angular/material/tabs';
import { PROJECTVARIABLES } from '../PROJECTVARIABLES';
import { ThemePalette } from '@angular/material/core';
import { SERVICE_SWITCH } from '../SERVICE_SWITCH';
import { FACILITY } from '../FACILITY';
import { filter, fromEvent } from 'rxjs';
import { NoInternetComponent } from '../no-internet/no-internet.component';
import { ReservationExpiredComponent } from '../reservation-expired/reservation-expired.component';
import { Texts } from '../Texts';
import { RoomComponent } from '../room/room.component';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import { CommonModule } from '@angular/common';
import { AngularFireModule } from '@angular/fire/compat';
import { ShareLinkComponent } from '../share-link/share-link.component';
import { Building } from '../Building';
import { Reservation } from '../Reservation';
import { SUITECLASS } from '../Classes/SUITECLASS';
import { SessionService } from '../session.service';
import { RateStayDialogComponent } from '../rate-stay-dialog/rate-stay-dialog.component';
import { NavService, Section } from '../nav.service';

@Component({
  selector: 'app-room-page',
  templateUrl: './room-page.component.html',
  styleUrls: ['./room-page.component.css'],
  standalone: true,
  imports: [CommonModule, MatTabGroup, MatTab, RoomComponent, AngularFireModule, MatTabsModule]
})


export class RoomPageComponent implements OnDestroy {
  RoomNumber:any
  ProjectName
  ReservationNumber = 0
  ROOMs: ROOMCLASS[] = []
  GuestName:any
  Checkin:any
  Checkout:any
  tabColor: ThemePalette = 'primary'
  xxx: ThemePalette = 'accent'
  loading = 0
  d: MatDialogRef<NoInternetComponent> | null = null
  static reservationExpiredDialog: MatDialogRef<ReservationExpiredComponent> | null = null
  welcomeText: string = ""
  welcome = ""
  reservationNumber = ""
  checkin = ""
  checkout = ""
  texts
  _room = ""
  LOGO = AppComponent.LOGO
  HotelName = ""
  private focusListener = () => this.revalidateSessionOnFocus()
  // 'upcoming': only the data of the reservation is shown; the page asks again every minute until the stay is active
  stage = AppComponent.stage
  activatesAt = AppComponent.activatesAt
  private upcomingTimer: any = null
  logoFailed = false
  // the bottom navigation: what the guest looks at (the room that is on the screen shows it)
  section = signal<Section>('room')

  constructor(private router: Router, public dialog: MatDialog, public client: HttpClient, public child: RoomComponent, private db: AngularFireDatabase, private session: SessionService, private nav: NavService) {
    if (!AppComponent.MyToken) {
      this.session.restore()
    }
    this.HotelName = AppComponent.HotelName
    this.texts = new Texts()
    this.setLanguage()

    let pn: string | null = ""
    if (typeof localStorage !== 'undefined') {
      pn = window.localStorage.getItem("ProjectName")
    }
    if (pn != null) {
      this.ProjectName = pn
    }
    
    fromEvent(window, 'online').subscribe(e => {
      if (this.d != null) {
        this.d.close()
      }
    })
    fromEvent(window, 'offline').subscribe(e => {
      let dialogconf = new MatDialogConfig
      dialogconf.disableClose = true
      dialogconf.data = { "title": "No Internet", "message": "No Internet .. check your internet connection" }
      this.d = dialog.open(NoInternetComponent, dialogconf)
    })

    window.addEventListener("focus", this.focusListener)
    this.router.events.pipe(filter((rs): rs is NavigationEnd => rs instanceof NavigationEnd)).subscribe(event => {
      if (event.id === 1 && event.url === event.urlAfterRedirects) {
      }
    })

    this.getProjectVariables()
  }

  ngOnInit() {
    history.pushState(null, '');

  }

  ngOnDestroy() {
    window.removeEventListener("focus", this.focusListener)
    if (this.upcomingTimer) {
      clearInterval(this.upcomingTimer)
    }
  }

  // a text of the page in the language of the guest
  t(key: string): string { return this.texts.getText(key, this.lang()) }

  go(section: Section) {
    this.section.set(section)
    this.nav.go(section)
  }

  concierge() {
    this.nav.openConcierge()
  }

  hasDining(): boolean {
    return !!AppComponent.restaurantVisible && !!AppComponent.Restaurants && AppComponent.Restaurants.length > 0
  }

  hasConcierge(): boolean {
    return (AppComponent.ProjectVariables as any)?.AssistantActive == 1
  }

  revalidateSessionOnFocus() {
    let reservationId = typeof localStorage !== 'undefined' ? localStorage.getItem("ReservationId") : null
    if (reservationId == null) {
      return
    }
    let url = AppComponent.apiUrlReservation + "checkReservationValidity"
    let params = new FormData()
    params.append("reservation_id", reservationId)

    this.client.post<any>(url, params).subscribe({
      next: (result) => {
        if (!(result && result.code === 1)) {
          window.removeEventListener("focus", this.focusListener)
          this.router.navigate(['loginError'], { state: { error: result?.error } })
        }
      }, error: (error) => {
        // 401: the interceptor ends the session and goes to the login; the rest is most likely the network
        console.log("the check of the stay failed (ignored, likely a transient network issue): ", error)
      }
    })
  }

  // getTheRooms() {
  //   let url = AppComponent.apiUrlRoomsManagement + "getReservationRooms"
  //   let params = new FormData()
  //   params.append("reservation_id", this.ReservationNumber.toString())
  //   this.loading = 1.0
  //   this.client.post<any>(url, params).subscribe({
  //     next: (result) => {
  //       this.loading = 0
  //       let r = JSON.stringify(result)
  //       let x = JSON.parse(r)
  //       if (x.result == "success") {
  //         let rr = JSON.stringify(x.rooms)
  //         let xx = JSON.parse(rr)
  //         if (xx != null) {
  //           this.ROOMs = xx
  //           if (this.ROOMs.length == 1) {
  //             AppComponent.Selected_ROOM = this.ROOMs[0]
  //           }
  //         }
          
  //         if (x.suite != null) {
  //           let ss = JSON.stringify(x.suite)
  //           let sss = JSON.parse(ss)
  //           let suiteRoom = new ROOMCLASS()
  //           suiteRoom.Building = sss.Building
  //           suiteRoom.RoomNumber = sss.SuiteNumber
  //           suiteRoom.SuiteId = sss.id
  //           suiteRoom.building_id = sss.BuildingId
  //           suiteRoom.Floor = sss.Floor
  //           suiteRoom.floor_id = sss.FloorId
  //           suiteRoom.id = sss.id
  //           suiteRoom.hotel = sss.Hotel
  //           suiteRoom.RoomType = this.ROOMs[0].RoomType
  //           suiteRoom.SuiteStatus = this.ROOMs[0].SuiteStatus
  //           suiteRoom.Status = this.ROOMs[0].Status
  //           suiteRoom.online = this.ROOMs[0].online
  //           suiteRoom.token = this.ROOMs[0].token
  //           suiteRoom.selected = this.ROOMs[0].selected
  //           suiteRoom.loading = this.ROOMs[0].loading
  //           suiteRoom.message = this.ROOMs[0].message
  //           suiteRoom.CheckInModeTime = this.ROOMs[0].CheckInModeTime
  //           suiteRoom.CheckOutModeTime = this.ROOMs[0].CheckOutModeTime
  //           suiteRoom.ReservationNumber = this.ROOMs[0].ReservationNumber
  //           suiteRoom.Checkout = 0
  //           suiteRoom.RoomServiceText = ""
  //           suiteRoom.RoomService = 0
  //           suiteRoom.Cleanup = 0
  //           suiteRoom.DND = 0
  //           suiteRoom.Laundry = 0
  //           suiteRoom.SOS = 0
  //           suiteRoom.CurtainSwitch = this.ROOMs[0].CurtainSwitch
  //           suiteRoom.DoorSensor = this.ROOMs[0].DoorSensor
  //           suiteRoom.DoorWarning = this.ROOMs[0].DoorWarning
  //           suiteRoom.Facility = this.ROOMs[0].Facility
  //           suiteRoom.LockGateway = this.ROOMs[0].LockGateway
  //           suiteRoom.LockName = this.ROOMs[0].LockName
  //           suiteRoom.Logo = this.ROOMs[0].Logo
  //           suiteRoom.MiniBarCheck = this.ROOMs[0].MiniBarCheck
  //           suiteRoom.MotionSensor = this.ROOMs[0].MotionSensor
  //           suiteRoom.PowerSwitch = this.ROOMs[0].PowerSwitch
  //           suiteRoom.ReservationNumber = sss.ReservationNumber
  //           suiteRoom.Restaurant = 0
  //           suiteRoom.ServiceSwitch = this.ROOMs[0].ServiceSwitch
  //           suiteRoom.SetPointInterval = this.ROOMs[0].SetPointInterval
  //           suiteRoom.Status = this.ROOMs[0].Status
  //           suiteRoom.Tablet = this.ROOMs[0].Tablet
  //           suiteRoom.TempSetPoint = this.ROOMs[0].TempSetPoint
  //           suiteRoom.Thermostat = this.ROOMs[0].Thermostat
  //           suiteRoom.WelcomeMessage = this.ROOMs[0].WelcomeMessage
  //           suiteRoom.ZBGateway = this.ROOMs[0].ZBGateway
  //           suiteRoom.created_at = sss.created_at
  //           suiteRoom.curtainStatus = this.ROOMs[0].curtainStatus
  //           suiteRoom.dep = this.ROOMs[0].dep
  //           suiteRoom.doorStatus = this.ROOMs[0].doorStatus
  //           suiteRoom.guestIs = this.ROOMs[0].guestIs
  //           suiteRoom.hotel = this.ROOMs[0].hotel
  //           suiteRoom.id = this.ROOMs[0].id
  //           suiteRoom.lock = this.ROOMs[0].lock
  //           suiteRoom.online = this.ROOMs[0].online
  //           suiteRoom.powerStatus = this.ROOMs[0].powerStatus
  //           suiteRoom.roomStatus = sss.roomStatus
  //           this.ROOMs.push(suiteRoom)
  //         }
  //       }
  //       else {
  //         this.dialog.open(MessageDialogComponent, { data: { title: "Failed to get Reservation Rooms", Message: x.error } })
  //       }
  //     }, error: (error) => {
  //       this.loading = 0
  //       this.dialog.open(MessageDialogComponent, { data: { title: "Failed to get Reservation Rooms", Message: error } })
  //     }
  //   })
  // }

  checkReservation() {
      if (typeof localStorage === 'undefined') {
        return
      }
      let reservationId = localStorage.getItem("ReservationId")
      if (reservationId) {
        let url = AppComponent.apiUrlReservation + "checkReservationValidity"
        let params = new FormData()
        params.append("reservation_id", reservationId)
        this.client.post<any>(url, params).subscribe({
          next: async (result) => {
            if (result.code == 1) {
              this.stage = AppComponent.stage = result.stage || 'active'
              this.activatesAt = AppComponent.activatesAt = result.activates_at || ''
              if (this.stage == 'upcoming') {
                this.showUpcoming(result)
                return
              }
              try {
                await this.session.ensureFirebase()
              } catch (e) {
                this.dialog.open(MessageDialogComponent, { data: { title: 'Warning', message: 'The room control is not available now' } })
              }
              // the buildings (lifts, parkings) are for a stay that is on
              this.getProjectDetailes()
              AppComponent.Reservation = new Reservation(result.reservation.id, result.reservation.RoomNumber, result.reservation.ClientId, result.reservation.Status, result.reservation.RoomOrSuite, result.reservation.MultiRooms, result.reservation.AddRoomNumber, result.reservation.AddRoomId, result.reservation.StartDate, result.reservation.Nights, result.reservation.EndDate, result.reservation.Hotel, result.reservation.BuildingNo, result.reservation.Floor, result.reservation.ClientFirstName, result.reservation.ClientLastName, result.reservation.IdType, result.reservation.IdNumber, result.reservation.MobileNumber, result.reservation.Email, result.reservation.Rating)
              AppComponent.ROOM = new ROOMCLASS()
              AppComponent.rooms = result.rooms
              AppComponent.rooms.forEach((room: any) => {
                if (room.RoomNumber == AppComponent.Reservation.RoomNumber) {
                  AppComponent.ROOM = room
                }
              })
              if (this.upcomingTimer) {
                clearInterval(this.upcomingTimer)
                this.upcomingTimer = null
              }
              this.ROOMs = AppComponent.rooms
              AppComponent.Selected_ROOM = AppComponent.ROOM
              this.Checkin = AppComponent.Reservation.StartDate
              this.Checkout = AppComponent.Reservation.EndDate
              this.GuestName = AppComponent.Reservation.ClientFirstName + " " + AppComponent.Reservation.ClientLastName
              this.RoomNumber = AppComponent.Reservation.RoomNumber
              this.ReservationNumber = AppComponent.Reservation.id
              this.ProjectName = AppComponent.ProjectVariables.projectName
              this.LOGO = AppComponent.ProjectVariables.Logo || AppComponent.LOGO
              this.setLanguage()
              if (result.suite != null) {
                  AppComponent.suite = new SUITECLASS(result.suite.id, result.suite.SuiteNumber, result.suite.Building, result.suite.BuildingId, result.suite.Floor, result.suite.FloorId, result.suite.Hotel, result.suite.Rooms, result.suite.RoomsId, result.suite.Status)
              }
              if (AppComponent.suite != null) {
                  this.ROOMs = [] 
                  this.ROOMs.push(AppComponent.suite.convertSuiteToRoom())
                  AppComponent.rooms.forEach((room: any) => {
                      this.ROOMs.push(room)
                  })
              }
              // the room that is shown first is the selected one until the guest changes the tab
              AppComponent.Selected_ROOM = this.ROOMs[0]
            }
            else {
              // the login stays: a refusal that is not 401 (the stay has not started, a mistake of the network...) must not send the guest out, he can try again
              this.dialog.open(MessageDialogComponent, {
                data: { title: 'Warning', message: result.error }
              });
            }
          }, error: (error) => {
            this.dialog.open(MessageDialogComponent, {
                data: { title: 'Warning', message: error }
            });
          }
        })
      }
  }

  // a reservation that waits for its day: the data of the reservation, no rooms to control; the page asks again every minute
  showUpcoming(result: any) {
    let r = result.reservation
    this.ROOMs = []
    this.Checkin = r.StartDate
    this.Checkout = r.EndDate
    this.GuestName = r.ClientFirstName + " " + r.ClientLastName
    this.ReservationNumber = r.id
    this.RoomNumber = r.RoomNumber
    this.upcomingRooms = (result.rooms || []).map((room: any) => room.RoomNumber).join(", ")
    this.activatesText = this.activatesAt ? new Date(this.activatesAt).toLocaleString(AppComponent.language == 'ar' ? 'ar' : 'en') : ''
    if (this.upcomingTimer == null) {
      this.upcomingTimer = setInterval(() => {
        this.checkReservation()
      }, 60000)
    }
  }

  upcomingRooms = ""
  activatesText = ""

  getFacilities() {
    let url = AppComponent.apiUrlFacility + "getfacilitys"
    this.loading = 1.0
    this.client.get<FACILITY[]>(url).subscribe({
      next: (result) => {
        this.loading = 0
        if (result != null) {
          AppComponent.Facilities = result
          AppComponent.Restaurants = []
          AppComponent.Laundries = []
          AppComponent.Facilities.forEach(fac => {
            if (fac.TypeName == "Restaurant" || fac.TypeName == "CoffeeShop") {
              AppComponent.restaurantVisible = true
              AppComponent.Restaurants.push(fac)
            }
            else if (fac.TypeName == "Laundry") {
              AppComponent.Laundries.push(fac)
            }
          });
          this.checkReservation()
        }
      }, error: (error) => {
        this.loading = 0
        this.dialog.open(MessageDialogComponent, { data: { title: "facilities error", Message: "error getting facilities \n" + error.message } })
      }
    })
  }

  getProjectVariables() {
    let url = AppComponent.apiUrlRoomsManagement + "getProjectVariables"
    this.loading = 1.0
    this.client.get<PROJECTVARIABLES>(url).subscribe({
      next: (data) => {
        this.loading = 0
        AppComponent.ProjectVariables = data
        this.LOGO = AppComponent.ProjectVariables.Logo || AppComponent.LOGO
        this.HotelName = AppComponent.HotelName = AppComponent.ProjectVariables.projectName || AppComponent.HotelName
        this.setServiceSwitchButtons(AppComponent.ProjectVariables.ServiceSwitchButtons)
        this.getFacilities()
      }, error: (error) => {
        this.loading = 0
        this.dialog.open(MessageDialogComponent, { data: { title: "project variables error", Message: "error getting project variables \n" + error.message } })
      }
    });
  }

  setServiceSwitchButtons(btns: string) {
    // a new hotel has no buttons set yet (empty text): the services show without a switch
    let y: SERVICE_SWITCH
    try {
      y = JSON.parse(btns)
    } catch (e) {
      y = new SERVICE_SWITCH("", "", "", "", "")
    }
    AppComponent.ServiceSwitch = y
  }

  roomTabClick(tabChangeEvent: MatTabChangeEvent) {
    if (tabChangeEvent.index != null) {
      AppComponent.Selected_ROOM = this.ROOMs[tabChangeEvent.index]
    }
  }

  setLanguageEnglish() {
    console.log("english")
    window.localStorage.setItem("language", "en")
    AppComponent.language = "en"
    this.setLanguage()
    this.child.setLanguageXX()
  }

  setLanguageArabic() {
    console.log("arabic")
    window.localStorage.setItem("language", "ar")
    AppComponent.language = "ar"
    this.setLanguage()
    this.child.setLanguageXX()
  }

  setLanguage() {
    this.welcomeText = this.texts.getText("welcomeTo", AppComponent.language)
    this.welcome = this.texts.getText("welcome", AppComponent.language)
    this.reservationNumber = this.texts.getText("reservationNumber", AppComponent.language)
    this.checkin = this.texts.getText("checkin", AppComponent.language)
    this.checkout = this.texts.getText("checkout", AppComponent.language)
    this._room = this.texts.getText("room", AppComponent.language)
  }

  lang() {
    return AppComponent.language
  }

  rateStay() {
    this.dialog.open(RateStayDialogComponent)
  }

  shareLink() {
    this.dialog.open(ShareLinkComponent)
  }

  getProjectDetailes() {
    AppComponent.Elevators = []
    AppComponent.Parkings = []
    let getProjectVariables = AppComponent.apiUrlRoomsManagement + "getbuildings";
    this.client.get<Building[]>(getProjectVariables).subscribe({
      next: (data) => {
        AppComponent.Buildings = data
        for (let b of AppComponent.Buildings) {
          for (let e of b.elevators) {
            AppComponent.Elevators.push(e)
          }
          for (let p of b.parkings) {
            p.buildingNumber = b.buildingNo
            AppComponent.Parkings.push(p)
          }
        }
      }, error: (error) => {
        this.dialog.open(MessageDialogComponent, { data: { title: "project detailes error", Message: "error getting project detailes \n" + error.message } })
      }
    });
  }

}
