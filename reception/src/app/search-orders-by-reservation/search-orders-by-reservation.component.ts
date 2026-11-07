import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Reservation } from '../Reservation';
import { Texts } from '../texts';
import { USER } from '../USER';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-search-orders-by-reservation',
  templateUrl: './search-orders-by-reservation.component.html',
  styleUrls: ['./search-orders-by-reservation.component.css']
})
export class SearchOrdersByReservationComponent implements OnInit {

  selectedStartDate:any
  selectedEndDate:any
  Reservations:Reservation[] = []
  StartDate: Date|any
  startTime:any
  EndDate: Date|any
  endTime:any
  serviceordershidden = false
  facilityordershidden = false
  noOrders = false
  Reserv: Reservation|any
  SelectedReservation: any = {}
  RelatedRooms: any[] = []
  RoomOrderStatus = 0
  Orders: any[] = []
  FacilitiesOrders: any[] = []
  TotalOrders:any
  TotalFacilitiesOrders:any
  DarkColor
  users:any
  MyTexts: Texts
  forPrint = false
  START:any
  END:any

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private router: Router,
  ) {
    this.MyTexts = new Texts()
    this.SelectedReservation.id = 0;
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
    this.getUsers()
  }

  getReservations() {
    if (this.selectedStartDate == null || this.selectedStartDate == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Start Date", theMessage: "" } })
      return
    }
    if (this.selectedEndDate == null || this.selectedEndDate == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select End Date", theMessage: "" } })
      return
    }
    this.StartDate = new Date(this.selectedStartDate)
    this.startTime = this.StartDate.getTime()
    this.EndDate = new Date(this.selectedEndDate)
    this.endTime = this.EndDate.getTime() + (24 * 60 * 60 * 1000)
    this.START = this.StartDate.getFullYear() + "-" + (this.StartDate.getMonth() + 1) + "-" + this.StartDate.getDate()
    this.END = this.EndDate.getFullYear() + "-" + (this.EndDate.getMonth() + 1) + "-" + this.EndDate.getDate()
    if (this.StartDate > this.EndDate) {
      this.dialog.open(UserDialogComponent, { data: { title: "Wrong Dates", theMessage: "Please Make Sure That End Date Is Greater Than Start Date" } })
      return
    }
    this.Reservations = []
    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlReservation + "searchReservationsByDate"
    let params = new FormData()
    params.append("start_date",this.START)
    params.append("end_date",this.END)
    params.append("my_token",AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        if (result.reservations != false) {
          this.Reservations = result.reservations
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "no reservations in this period" } })
        }
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: result.error } })
      }
    },error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: e } })
    }})
  }

  onSelectReservation() {
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  convertMillisToDateAndTime(x:any) {
    let sdate;
    if (x == 0) {
      sdate = " "
    }
    else {
      let y = parseInt(x);
      var date = new Date(y);
      sdate = date.toLocaleString();
    }
    return sdate;
  }

  makeStatus(status:any) {
    let res = "";
    if (status == 1) {
      res = "Done";
    }
    else {
      res = "Pending"
    }
    return res;
  }

  async getOrdersByReservation() {
    this.Orders = []
    this.FacilitiesOrders = []
    if (this.selectedStartDate == null || this.selectedStartDate == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Start Date", theMessage: "" } })
      return
    }
    if (this.selectedEndDate == null || this.selectedEndDate == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select End Date", theMessage: "" } })
      return
    }
    this.StartDate = new Date(this.selectedStartDate)
    this.startTime = this.StartDate.getTime()
    this.EndDate = new Date(this.selectedEndDate)
    this.endTime = this.EndDate.getTime() + (24 * 60 * 60 * 1000)
    this.START = this.StartDate.getFullYear() + "-" + (this.StartDate.getMonth() + 1) + "-" + this.StartDate.getDate()
    this.END = this.EndDate.getFullYear() + "-" + (this.EndDate.getMonth() + 1) + "-" + this.EndDate.getDate()
    if (this.StartDate > this.EndDate) {
      this.dialog.open(UserDialogComponent, { data: { title: "Wrong Dates", theMessage: "Please Make Sure That End Date Is Greater Than Start Date" } })
      return
    }
    if (this.Reserv == null || this.Reserv == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Make Sure You Selected Reservation", theMessage: "" } })
      return
    }
    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlReservation + "getServiceOrdersByReservation"
    let furl = AppComponent.apiUrlReservation + "getFacilityOrdersByReservation"
    let params = new FormData()
    params.append("reservation_id", this.Reserv.id)
    params.append("start_date",this.startTime)
    params.append("end_date",this.endTime)
    params.append("status",this.RoomOrderStatus.toString())
    params.append("my_token", AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({
      next: (result)=>{
        loading.close()
        if (result.result == "success") {
          if (result.orders) {
            let s = JSON.stringify(result.orders)
            let arr = JSON.parse(s)
            this.Orders = arr
            this.serviceordershidden = true
            this.noOrders = false
            this.forPrint = true
            this.TotalOrders = this.Orders.length
          }
          else {
            this.serviceordershidden = false
            if (this.FacilitiesOrders == undefined || this.FacilitiesOrders.length == 0) {
              this.noOrders = true
              this.forPrint = false
            }
          }
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: result.error } })
        }
      }
      ,
      error: (e)=>{
        loading.close()
        this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: e } })
      }
    })
    this.client.post<any>(furl,params).subscribe({
      next: (result)=>{
        loading.close()
        if (result.result == "success") {
          if (result.orders) {
            let s = JSON.stringify(result.orders)
            let arr = JSON.parse(s)
            this.FacilitiesOrders = arr
            this.facilityordershidden = true
            this.noOrders = true
            this.forPrint = true
            this.TotalFacilitiesOrders = this.FacilitiesOrders.length
          }
          else {
            this.facilityordershidden = false
            if (this.Orders == undefined || this.Orders.length == 0) {
              this.noOrders = false
              this.forPrint = false
            }
          }
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: result.error } })
        }
      }
      ,
      error: (e)=>{
        loading.close()
        this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: e } })
      }
    })
  }

  async getUsers() {
    let url = AppComponent.apiUrlUsers + "getAllUsers"
    this.client.get<USER[]>(url).subscribe({next:(result)=>{
      if (result != null) {
        this.users = result
      }
    },error:(e)=>{
    }})
  }

  getTheUser(u:any) {
    let name = undefined;
    if (u == 0) {
      name = "Pending..";
    }
    else {
      for (let i = 0; i < this.users.length; i++) {
        if (this.users[i].jobNumber == u) {
          name = this.users[i].name
        }
      }
    }
    return name
  }

  setBorderColor(status:any) {
    let B: string;
    if (status == 0) {
      B = "DarkRed";
    }
    else if (status == 1) {
      B = "Teal";
    }
    else {
      B = "white";
    }
    return B;
  }

  setLanguage() {
    let q = document.getElementById('searchOrdersByReservation')
    q != null ? q.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 206) : null
    let w = document.getElementById('selectReservation')
    w != null ? w.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 206) : null
  }


}
