import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { USER } from '../USER';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-search-orders-by-order-type',
  templateUrl: './search-orders-by-order-type.component.html',
  styleUrls: ['./search-orders-by-order-type.component.css']
})
export class SearchOrdersByOrderTypeComponent implements OnInit {

  orderTypes:any
  selectedStartDate:any
  selectedEndDate:any
  OrderType:any
  RoomOrderStatus = 0
  noOrders = false
  serviceordershidden = false
  TotalOrders:any
  Orders: any[] = [];
  StartDate:any
  startTime:any
  EndDate:any
  endTime:any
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
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
    this.orderTypes = ["Checkout", "Laundry", "RoomService", "Cleanup", "SOS", "Restaurant"]
    this.getUsers()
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

  goback() {
    this.router.navigate(['mainPage'])
  }

  async getOrdersByType() {
    this.Orders = []
    this.StartDate = new Date(this.selectedStartDate)
    this.startTime = this.StartDate.getTime()
    this.EndDate = new Date(this.selectedEndDate)
    this.endTime = this.EndDate.getTime() + (24 * 60 * 60 * 1000)
    this.START = this.StartDate.getFullYear() + "-" + (this.StartDate.getMonth() + 1) + "-" + this.StartDate.getDate()
    this.END = this.EndDate.getFullYear() + "-" + (this.EndDate.getMonth() + 1) + "-" + this.EndDate.getDate()
    if (this.StartDate == null || this.StartDate == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Start date .?", theMessage: "please select start date" } })
      return
    }
    if (this.EndDate == null || this.EndDate == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "End date .?", theMessage: "please select end date" } })
      return
    }
    if (this.StartDate > this.EndDate) {
      this.dialog.open(UserDialogComponent, { data: { title: "Wrong Dates", theMessage: "Please Make Sure That End Date Is Greater Than Start Date" } })
      return
    }
    if (this.OrderType == null || this.OrderType == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Ordertype .?", theMessage: "please select order type" } })
      return
    }
    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlReservation + "getServiceOrdersByOrderType"
    let params = new FormData()
    params.append("order_type", this.OrderType)
    params.append("start_date", this.startTime)
    params.append("end_date", this.endTime)
    params.append("my_token", AppComponent.MyToken)
    params.append("status", this.RoomOrderStatus.toString())
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
        if (result.result == "success") {
          if (result.orders != false) {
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
            this.noOrders = true
            this.forPrint = false
          }
        }
    },error:(e)=>{

    }})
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
    let name = undefined
    if (u == 0) {
      name = "Pending.."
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
    let q = document.getElementById('searchOrdersByOrderType')
    q != null ? q.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 205) : null
    let w = document.getElementById('selectOrderType')
    w != null ? w.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 196) : null
  }


}
