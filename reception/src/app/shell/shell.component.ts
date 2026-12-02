import { Component, OnDestroy, OnInit } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { MatDialog } from '@angular/material/dialog';
import { NavigationEnd, Router } from '@angular/router';
import { Subject, Subscription } from 'rxjs';
import { filter } from 'rxjs/operators';
import { AppComponent } from '../app.component';
import { SessionService } from '../session.service';
import { Translates } from '../Translates';
import { Languages } from '../Languages';
import { FACILITY } from '../FACILITY';
import { AddFacilityDialogComponent } from '../Dialogs/add-facility-dialog/add-facility-dialog.component';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import { ChangePasswordComponent } from '../change-password/change-password.component';
import { ModifyLogoComponent } from '../modify-logo/modify-logo.component';
import { IntroComponent } from '../Components/intro/intro.component';
import { WelcomeMessageDialogComponent } from '../welcome-message-dialog/welcome-message-dialog.component';

// the frame of every page after the login: the side menu stays, the page changes inside it
@Component({
  selector: 'app-shell',
  templateUrl: './shell.component.html',
  styleUrls: ['./shell.component.css']
})
export class ShellComponent implements OnInit, OnDestroy {

  // the reception page tells the menu its numbers, and listens to "Room map" when it is the open page
  static badgeRooms = 0
  static badgeOrders = 0
  static roomMapClicked = new Subject<void>()

  translates = new Translates()
  navOpen = 'rooms'
  url = ''
  hideSuites = true
  QRCodeUrl: any
  private sub: Subscription | null = null

  constructor(
    private router: Router,
    private dialog: MatDialog,
    private client: HttpClient,
    private session: SessionService,
  ) { }

  ngOnInit(): void {
    this.url = this.router.url
    this.openGroupOfUrl()
    this.sub = this.router.events.pipe(filter(e => e instanceof NavigationEnd)).subscribe(() => {
      this.url = this.router.url
      this.openGroupOfUrl()
    })
    let vvv = encodeURIComponent("https://checkin-grms.com/apps/HouseKeeping.apk")
    this.QRCodeUrl = AppComponent.qrCodeUrl + vvv + "&size=120x120"
    if (AppComponent.Facilities == null || AppComponent.Facilities.length == 0) {
      this.loadFacilities()
    }
  }

  ngOnDestroy(): void {
    this.sub?.unsubscribe()
  }

  get badgeRooms() { return ShellComponent.badgeRooms }
  get badgeOrders() { return ShellComponent.badgeOrders }
  get Facilities(): FACILITY[] { return AppComponent.Facilities as FACILITY[] }
  get pmsLinked(): boolean {
    return !!(AppComponent.ProjectVariables && AppComponent.ProjectVariables.pms_linked)
  }
  get permission(): boolean {
    const u = AppComponent.theUser
    return !(u == null || u.department == null || u.department == undefined || u.department == "Reception")
  }

  isRtl() { return localStorage.getItem("Language") == "2" }
  t(key: string) { return this.translates.getTranslation(key, this.isRtl() ? Languages.ar : Languages.en) }

  is(path: string) { return this.url.split('?')[0] == path }

  toggleNav(group: string) { this.navOpen = this.navOpen == group ? '' : group }

  private openGroupOfUrl() {
    const p = this.url.split('?')[0].replace('/', '')
    let g = 'settings'
    if (p == 'mainPage' || p == 'maintenanceRequests') { g = 'rooms' }
    else if (p == 'reservations' || p == 'upcomingReservations' || p == 'pmsReview') { g = 'bookings' }
    else if (p == 'clients' || p == 'guestsRating') { g = 'guests' }
    else if (p == 'restaurantManager' || p == 'coffeeShop' || p == 'laundryManager') { g = 'services' }
    else if (p.startsWith('searchBy') || p == 'orderssearch' || p.startsWith('DoorOpens')) { g = 'reports' }
    else if (['buildings', 'floors', 'roomTypes', 'rooms', 'suites'].indexOf(p) >= 0) { g = 'roomsSetup' }
    else if (p == 'allUsers' || p == 'changepassword' || p == 'addUser' || p == 'removeUser') { g = 'users' }
    this.navOpen = g
  }

  go(path: string) { this.router.navigate([path]) }

  roomMap() {
    if (this.is('/mainPage')) { ShellComponent.roomMapClicked.next() }
    else { this.router.navigate(['mainPage']) }
  }

  changePassword() { this.dialog.open(ChangePasswordComponent, { width: '40%' }) }

  openWelcomeMessage() {
    let data: any = "Welcome *G we wish you a wonder stay in our Hotel"
    if (AppComponent.WelcomeMessage != null && AppComponent.WelcomeMessage != undefined && AppComponent.WelcomeMessage != "") {
      data = AppComponent.WelcomeMessage
    }
    this.dialog.open(WelcomeMessageDialogComponent, { data: data, width: '40%' })
  }

  updateLogo() {
    this.dialog.open(ModifyLogoComponent, { width: '40%' }).afterClosed().subscribe(data => {
      if (data != null && data != undefined) { IntroComponent.getLogo() }
    })
  }

  loadFacilities() {
    this.client.get<FACILITY[]>(AppComponent.apiUrlFacilities + "getfacilitys").subscribe(data => {
      AppComponent.Facilities = data
    })
  }

  addFacility() {
    this.dialog.open(AddFacilityDialogComponent, { width: '40%' }).afterClosed().subscribe(() => this.loadFacilities())
  }

  goToFacility(f: any) {
    const pages: any = { "Restaurant": ["restaurantManager", "Restaurant"], "CoffeeShop": ["coffeeShop", "CoffeeShop"], "Laundry": ["laundryManager", "Laundry"] }
    const page = pages[f.TypeName]
    if (page == undefined) { return }
    if (f.Control == 0 || f.Control == 2) {
      this.router.navigate([page[0]], f)
    }
    else if (f.Control == 1) {
      this.dialog.open(UserDialogComponent, { data: { title: "Access Denied", theMessage: "You Don't Have Permission To Control This " + page[1] } })
    }
  }

  signOut() {
    localStorage.setItem("refresh", "1")
    this.session.end(true)
    this.router.navigate(['login'])
  }
}
