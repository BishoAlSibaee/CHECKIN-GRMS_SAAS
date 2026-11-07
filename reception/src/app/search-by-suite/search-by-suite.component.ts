import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { ROOMCLASS } from '../ROOMCLASS';
import { SUITECLASS } from '../SUITECLASS';
import { Texts } from '../texts';
import { USER } from '../USER';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-search-by-suite',
  templateUrl: './search-by-suite.component.html',
  styleUrls: ['./search-by-suite.component.css']
})
export class SearchBySuiteComponent implements OnInit {

  selectedStartDate:any
  electedEndDate:any
  Suites:any[] = []
  Suite:any
  RoomOrderStatus:any
  Orders:any[] = []
  FacilitiesOrders:any[]= []
  StartDate: Date|any
  EndDate: Date|any
  startTime:any
  endTime:any
  noOrders = false
  TotalOrders:any
  TotalFacilitiesOrders:any
  serviceordershidden = false
  facilityordershidden = false
  DarkColor
  users:any
  MyTexts: Texts
  START:any
  END:any
  forPrint = false
  SUITE:SUITECLASS|any

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private router: Router,
  ) {
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
    for (let i = 0; i < AppComponent.Suites.length; i++) {
      for (let j = 0; j < AppComponent.Suites[i].length; j++) {
        this.Suites.push(AppComponent.Suites[i][j])
      }
    }
    if (this.Suites != null && this.Suites.length > 0) {
      this.SUITE = this.Suites[0]
    }
    
  }

  ngOnInit() {
    this.setLanguage()
    this.getUsers()
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  async getOrdersBySuite() {
    this.Orders = []
    this.FacilitiesOrders = [];
    this.StartDate = new Date(this.selectedStartDate);
    this.startTime = this.StartDate.getTime();
    this.EndDate = new Date(this.electedEndDate);
    this.endTime = this.EndDate.getTime() + (24 * 60 * 60 * 1000);
    this.START = this.StartDate.getFullYear() + "-" + (this.StartDate.getMonth() + 1) + "-" + this.StartDate.getDate()
    this.END = this.EndDate.getFullYear() + "-" + (this.EndDate.getMonth() + 1) + "-" + this.EndDate.getDate()
    if (this.StartDate > this.EndDate) {
      this.dialog.open(UserDialogComponent, { data: { title: "Wrong Dates", theMessage: "Please Make Sure That End Date Is Greater Than Start Date" } })
      return
    }
    if (this.SUITE == null || this.SUITE == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "SUite .?", theMessage: "please select suite" } })
      return
    }
    let url = AppComponent.apiUrlReservation + "getServiceOrdersBySuite"
    let furl = AppComponent.apiUrlReservation + "getFacilityOrdersBySuite"
    let loading = this.dialog.open(LoadingDialogComponent)
    let params = new FormData()
    params.append("suite_id", this.SUITE.id)
    params.append("start_date", this.startTime)
    params.append("end_date", this.endTime)
    params.append("status", this.RoomOrderStatus)
    params.append("my_token", AppComponent.MyToken)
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
          if (this.FacilitiesOrders == undefined || this.FacilitiesOrders.length == 0) {
            this.noOrders = true
            this.forPrint = false
          }
        }
      }
    },error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent, { data: { title: "Failed?", theMessage: "getting orders failed" } })
    }})
    this.client.post<any>(furl,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        if (result.orders != false) {
          let s = JSON.stringify(result.orders)
          let arr = JSON.parse(s)
          this.FacilitiesOrders = arr
          this.facilityordershidden = true
          this.noOrders = false
          this.forPrint = true
          this.TotalFacilitiesOrders = this.FacilitiesOrders.length
        }
        else {
          this.facilityordershidden = false
          if (this.Orders == undefined || this.Orders.length == 0) {
            this.noOrders = true
            this.forPrint = false
          }
        }
      }
    },error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent, { data: { title: "Failed?", theMessage: "getting orders failed" } })
    }})
  }

  onSelectSuite(){
    for (let i=0;i<this.Suites.length;i++) {
      if (this.Suite == this.Suites[i]) {
        this.SUITE = this.Suites[i]
      }
    }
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
          name = this.users[i].name;
        }
      }
    }
    return name;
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
    let q = document.getElementById('searchOrdersBySuite')
    q != null ? q.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 201) : null
    let w = document.getElementById('selectSuite')
    w != null ? w.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 202) : null
  }


}
