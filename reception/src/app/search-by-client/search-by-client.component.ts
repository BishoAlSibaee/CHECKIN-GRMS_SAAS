import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { CLIENT } from '../CLIENT';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { USER } from '../USER';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-search-by-client',
  templateUrl: './search-by-client.component.html',
  styleUrls: ['./search-by-client.component.css']
})
export class SearchByClientComponent implements OnInit {
  selectedStartDate:any
  selectedEndDate:any
  RoomOrderStatus = 0
  CLients: any[] = []
  FacilitiesOrders: any[] = []
  Orders: any[] = []
  serviceordershidden = false
  TotalOrders:any
  facilityordershidden = false
  noOrders = false
  TotalFacilitiesOrders:any
  searchMode:any
  Search:any
  isDisabled = false
  ClientIndex:any
  THECLIENT :CLIENT|any
  StartDate: Date|any
  startTime:any
  EndDate: Date|any
  endTime:any
  electedEndDate:any
  Reservations: any[] = []
  DarkColor
  users:any
  MyTexts: Texts
  START:any
  END:any
  forPrint = false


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
    this.getUsers()
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  onModeChange($event:any) {
    this.isDisabled = false
    this.Search = ""
    this.CLients = []
  }

  onSelectClient() {
    this.THECLIENT = this.CLients.at(this.ClientIndex)
  }

  async getClients() {
    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlReservation + "searchClient"
    let params = new FormData() 
    params.append("mode", this.searchMode)
    params.append("word", this.Search)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        let res = JSON.stringify(result.clients)
        let arr: CLIENT[] = JSON.parse(res)
        this.CLients = arr
      }
    },error:(e)=>{
      loading.close()
    }})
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

  async getOrdersByClient() {
    this.Orders = []
    this.FacilitiesOrders = []
    this.StartDate = new Date(this.selectedStartDate);
    this.startTime = this.StartDate.getTime();
    this.EndDate = new Date(this.selectedEndDate);
    this.endTime = this.EndDate.getTime() + (24 * 60 * 60 * 1000);
    this.START = this.StartDate.getFullYear() + "-" + (this.StartDate.getMonth() + 1) + "-" + this.StartDate.getDate()
    this.END = this.EndDate.getFullYear() + "-" + (this.EndDate.getMonth() + 1) + "-" + this.EndDate.getDate()
    if (this.StartDate > this.EndDate) {
      this.dialog.open(UserDialogComponent, { data: { title: "Wrong Dates", theMessage: "Please Make Sure That End Date Is Greater Than Start Date" } })
      return
    }
    let url = AppComponent.apiUrlReservation + "getServiceOrdersByClient"
    let furl = AppComponent.apiUrlReservation + "getFacilityOrdersByClient"
    let loading = this.dialog.open(LoadingDialogComponent)
    let params = new FormData() 
    params.append("client_id",this.THECLIENT.id)
    params.append("start_date",this.startTime)
    params.append("end_date",this.endTime)
    params.append("status",this.RoomOrderStatus.toString())
    params.append("my_token",AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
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
          else{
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
    },error:(e)=>{
      loading.close()
    }})
    this.client.post<any>(furl,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
          if (result.orders) {
            let s = JSON.stringify(result.orders)
            let arr = JSON.parse(s)
            this.FacilitiesOrders = arr
            this.facilityordershidden = true
            this.noOrders = false
            this.forPrint = true
            this.TotalFacilitiesOrders = this.Orders.length
          }
          else{
            this.facilityordershidden = false
            if (this.Orders == undefined || this.Orders.length == 0) {
              this.noOrders = true
              this.forPrint = false
            }
          }
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: result.error } })
      }
    },error:(e)=>{
      loading.close()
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
    let q = document.getElementById('searchOrdersByClient')
    q != null ? q.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 199) : null
    let w = document.getElementById('searchMode')
    w != null ? w.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 200) : null
    let e = document.getElementById('enterSearchField')
    e != null ? e.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 139) : null
    let r = document.getElementById('selectClient')
    r != null ? r.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 141) : null
  }


}
