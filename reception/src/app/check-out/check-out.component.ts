import { HttpClient, HttpHeaders } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { Console } from 'console';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { LoginPageComponent } from '../Pages/login-page/login-page.component';
import { OTHER_INVOICE } from '../OTHER_INVOICE';
import { Reservation } from '../Reservation';
import { RESTAURANT_INVOICE } from '../RESTAURANT_INVOICE';
import { ROOMCLASS } from '../ROOMCLASS';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import { SUITECLASS } from '../SUITECLASS';

@Component({
  selector: 'app-check-out',
  templateUrl: './check-out.component.html',
  styleUrls: ['./check-out.component.css']
})
export class CheckOutComponent implements OnInit {
  Reservation:Reservation
  Room:ROOMCLASS
  RestaurantInvoices:RESTAURANT_INVOICE[] = []
  LaundryInvoices: any[] = []
  OtherInvoices: OTHER_INVOICE[] = []
  AdditionalRooms: any[] = []
  SuiteRooms: any[] = []
  restinvhidden = false
  lauinvhidden = true
  othinvhidden = false
  suiteRoomsHidden = false
  additionalRoomsHidden = false
  InvoicesTotal: number = 0
  loadingDialogStatus = []
  MyTexts: Texts
  DarkColor:string
  loading:any
  isOrderSent = false

  constructor
    (
      private ref: MatDialogRef<CheckOutComponent,LoadingDialogComponent>,
      private client: HttpClient,
      private dialog: MatDialog,
      private db: AngularFireDatabase,
      @Inject(MAT_DIALOG_DATA) public data : any
  ) {
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
    this.Reservation = new Reservation(0,0,0,0,0,0,"","","",0,"",0,0,0,"","","",0,0,"",0)
    this.Room = data
  }

  async ngOnInit() {
    this.setLanguage()
    this.Reservation.RoomOrSuite = 0
    this.loading = this.dialog.open(LoadingDialogComponent)
    if (this.Room.SuiteStatus == 2) {
      for (let i=0;i<AppComponent.Suites.length;i++) {
        for (let j=0;j<AppComponent.Suites[i].length;j++) {
          if (AppComponent.Suites[i][j].id == this.Room.SuiteId) {
            this.getSuiteReservation(AppComponent.Suites[i][j], this.Room)
            break
          }
        }
      }
    }
    else {
      this.getRoomReservation()
    }
  }

  async getRoomReservation() 
  {
    let url = AppComponent.apiUrlReservation + "getRoomReservation"
    let params = new FormData()
    params.append("room_number", this.Room.RoomNumber)
    params.append("reservation_id", this.Room.ReservationNumber)
    let res = await AppComponent.httpCaler.post<any>(url,params).toPromise()
    if (res.result = "success") {
      this.Reservation = res.reservation
      this.setLanguage()
    }
    this.getAdditionalRooms()
    this.getRestaurantInvoices()
    this.getOtherInvoices()
    this.loading.close()
  }

  async getSuiteReservation(suite:SUITECLASS,room:ROOMCLASS) {
    console.log("suite reservation")
    let url = AppComponent.apiUrlReservation + "getSuiteReservation"
    let params = new FormData()
    params.append("suite_number", suite.SuiteNumber.toString())
    params.append("reservation_id", room.ReservationNumber)
    let res = await AppComponent.httpCaler.post<any>(url,params).toPromise()
    console.log(res)
    if (res.result = "success") {
      this.Reservation = res.reservation
      this.getAdditionalRooms()
      this.getRestaurantInvoices()
      this.getOtherInvoices()
      this.loading.close()
    }
    else {
      this.dialog.open(UserDialogComponent, { data: { title: 'Error', theMessage: 'error getting suite reservation ' + res.error } })
    }
  }

  convertMillisToDateAndTime(x : any) {
    let y = parseInt(x)
    var date = new Date(y)
    let sdate = date.toLocaleString()
    return sdate
  }

  getFacility(facilityId : number) {
    let Name = "";
    for (let i = 0; i < AppComponent.Facilities.length; i++) {
      if (AppComponent.Facilities[i].id == facilityId) {
        Name = AppComponent.Facilities[i].Name + " " + AppComponent.Facilities[i].TypeName;
      }
    }
    return Name;
  }

  getAdditionalRooms() {
    if (this.Reservation.MultiRooms == 1) {
      let reemsString: string = this.Reservation.AddRoomId
      let rooms = reemsString.split("-")
      for (let u = 0; u < rooms.length; u++) {
        for (let i = 0; i < AppComponent.Rooms.length; i++) {
          for (let j = 0; j < AppComponent.Rooms[i].length; j++) {
            if (AppComponent.Rooms[i][j].id == rooms[u]) {
              this.AdditionalRooms.push(AppComponent.Rooms[i][j])
            }
          }
        }
      }

      if (this.AdditionalRooms.length > 0) {
        this.additionalRoomsHidden = true
      }
      else {
        this.additionalRoomsHidden = false
      }
    }
    if (this.Reservation.RoomOrSuite == 2) {
      let Suite
      for (let i = 0; i < AppComponent.Suites.length; i++) {
        for (let j = 0; j < AppComponent.Suites[i].length; j++) {
          if (AppComponent.Suites[i][j].id == this.Room.SuiteId) {
            Suite = AppComponent.Suites[i][j];
          }
        }
      }
      let reemsString:string = ""
      Suite != null ? reemsString= Suite.RoomsId:null
      let rooms = reemsString.split("-");
      for (let u = 0; u < rooms.length; u++) {
        for (let i = 0; i < AppComponent.Rooms.length; i++) {
          for (let j = 0; j < AppComponent.Rooms[i].length; j++) {
            if (AppComponent.Rooms[i][j].id == rooms[u]) {
              this.SuiteRooms.push(AppComponent.Rooms[i][j]);
            }
          }
        }
      }
      if (this.SuiteRooms.length > 0) {
        this.suiteRoomsHidden = true
      }
      else {
        this.suiteRoomsHidden = false
      }
    }
  }

  async getRestaurantInvoices() {
    this.RestaurantInvoices = []
    this.restinvhidden = false
    let url = AppComponent.apiUrlFacilities + "getFacilityInvoices"
    let loading = this.dialog.open(LoadingDialogComponent)
    let params = new FormData()
    params.append("room_number", this.Room.RoomNumber)
    params.append("reservation_id", this.Room.ReservationNumber)
    params.append("my_token", AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        if (result.invoices) {
          this.RestaurantInvoices = result.invoices
          this.restinvhidden = true
          let x = 0 
          for (let i=0;i<this.RestaurantInvoices.length;i++) {
            x = x + this.RestaurantInvoices[i].total
          }
          this.InvoicesTotal = this.InvoicesTotal + x
        }
        else {
          this.RestaurantInvoices = []
          this.restinvhidden = false
        }
      }
      else {
        this.RestaurantInvoices = []
        this.restinvhidden = false
      }
    },error:(e)=>{
      loading.close()
      this.RestaurantInvoices = []
      this.restinvhidden = false
    }})
  }

  // an invoice that was added by mistake (or for any other reason) is cancelled: it leaves the list and the total, and its charge at the PMS is voided by the server
  cancelInvoice(invoice: any) {
    if (typeof window !== 'undefined' && !window.confirm('Cancel the invoice ' + invoice.InvoiceNumber + ' (' + invoice.InvoiceType + ', ' + invoice.Total + ')?')) {
      return
    }
    let reason = typeof window !== 'undefined' ? window.prompt('The reason (it is kept with the cancelled invoice):', '') : ''
    let params = new FormData()
    params.append("invoice_id", invoice.id)
    if (reason) {
      params.append("reason", reason)
    }
    params.append("my_token", AppComponent.MyToken)
    this.client.post<any>(AppComponent.apiUrlFacilities + "cancelOtherInvoice", params).subscribe({next:(result)=>{
      if (result.result == "success") {
        this.OtherInvoices = this.OtherInvoices.filter(o => o.id != invoice.id)
        this.InvoicesTotal = this.InvoicesTotal - invoice.Total
        if (this.OtherInvoices.length == 0) {
          this.othinvhidden = false
        }
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: 'Not cancelled', theMessage: result.error } })
      }
    }, error:(e)=>{
      this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: String(e.message ?? e) } })
    }})
  }

  async getOtherInvoices() {
    this.othinvhidden = false
    this.OtherInvoices = []
    let url = AppComponent.apiUrlFacilities + "getOtherInvoices"
    let loading = this.dialog.open(LoadingDialogComponent)
    let params = new FormData()
    params.append("room_number",this.Room.RoomNumber)
    params.append("reservation_id",this.Room.ReservationNumber)
    params.append("my_token",AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        if (result.invoices) {
          this.OtherInvoices = result.invoices
          this.othinvhidden = true
          let x = 0 
          for (let i=0;i<this.OtherInvoices.length;i++) {
            x = x + this.OtherInvoices[i].Total
          }
          this.InvoicesTotal = this.InvoicesTotal + x
        }
        else {
          this.OtherInvoices = []
          this.othinvhidden = false
        }
      }
      else {
        this.OtherInvoices = []
        this.othinvhidden = false
      }
    },error:(e)=>{
      loading.close()
      this.OtherInvoices = []
      this.othinvhidden = false
    }})
  }

  setRoomOrSuite(rrr:any) {
    let text = "";
    if (rrr == 1) {
      text = "Room Number " + this.Reservation.RoomNumber;
    }
    else if (rrr == 2) {
      text = "Suite Number " + this.Reservation.RoomNumber;
    }
    return text
  }

  closeDialog() {
    this.ref.close()
  }

  async checkOutRoom() {
    if (this.Room.roomStatus != 2) {
      this.dialog.open(UserDialogComponent, { data: { title: " This Room Is Not Occupied", theMessage: "" } });
    }
    else {
        if (!this.isOrderSent) {
          this.isOrderSent = true
          let url = AppComponent.apiUrlReservation + "checkoutReservation"
          let params = new FormData()
          params.append("reservation_id",this.Reservation.id.toString())
          params.append("my_token", AppComponent.MyToken)
          let load = this.dialog.open(LoadingDialogComponent)
          let result = await this.client.post<any>(url,params).toPromise()
          console.log(result)
          load.close()
          if (result.result == "success") {
            let d = this.dialog.open(UserDialogComponent, { data: { title: 'checkout done', theMessage: 'Room ' + this.Room.RoomNumber + ' checked out' } })
            d.afterClosed().subscribe(()=>{
              this.ref.close()
            })
          }
          else {
            this.isOrderSent = false
            this.dialog.open(UserDialogComponent, { data: { title: 'failed..', theMessage: 'Room ' + this.Room.RoomNumber + ' check out failed ' + result.error } })
          }
        }
    }
  }

  setLanguage() {
    let q = document.getElementById('checkOu')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 39) : null
    let e = document.getElementById('guestIn')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 36) : null
    let r = document.getElementById('suiteRooms')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 158) : null 
    let t = document.getElementById('additionalRooms')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 41) : null
    let y = document.getElementById('restaurantOrders')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 159) : null
    let u = document.getElementById('laundryOrders')
    u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 160) : null
    let o = document.getElementById('otherOrders')
    o != null ? o.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 162) : null
    let p = document.getElementById('invoiceTotal')
    p != null ? p.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 163) : null
    let a = document.getElementById('cancel')
    a != null ? a.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let s = document.getElementById('checkO')
    s != null ? s.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 39) : null
  }

}
