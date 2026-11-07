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
  selector: 'app-door-opens-by-user',
  templateUrl: './door-opens-by-user.component.html',
  styleUrls: ['./door-opens-by-user.component.css']
})
export class DoorOpensByUserComponent implements OnInit {

  Opens:any
  TotalOpens:any
  StartDate: Date | null
  startTime:any
  RoomselectedStartDate:any
  EndDate: Date | null
  endTime:any
  RoomselectedEndDate:any
  serviceordershidden = false
  getFacilityOrdersUrl = ""
  noOrders = false
  DarkColor
  Users:USER|any
  User:any
  MyTexts: Texts
  forPrint = false

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private router: Router,
  ) {
    this.DarkColor = AppComponent.DarkColor
    this.MyTexts = new Texts()
    this.StartDate = null
    this.EndDate = null
  }

  ngOnInit() {
    this.setLanguage()
    this.getUsers()
  }

  async getUsers() {
    let url = AppComponent.apiUrlUsers + "getAllUsers"
    this.client.get<USER[]>(url).subscribe({next:(result)=>{
      if (result != null) {
        this.Users = result
      }
    },error:(e)=>{
    }})
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  async getDoorOpensByUser() {
      this.Opens = []
      this.StartDate = new Date(this.RoomselectedStartDate);
      this.startTime = this.StartDate.getFullYear() + "-" + (this.StartDate.getMonth() + 1) + "-" + this.StartDate.getDate()
      this.EndDate = new Date(this.RoomselectedEndDate)
      this.endTime = this.EndDate.getFullYear() + "-" + (this.EndDate.getMonth() + 1) + "-" + this.EndDate.getDate()
      if (this.StartDate > this.EndDate) {
        this.dialog.open(UserDialogComponent, { data: { title: "Wrong Dates", theMessage: "Please Make Sure That End Date Is Greater Than Start Date" } })
        return
      }
      if (this.User == null || this.User == undefined) {
        this.dialog.open(UserDialogComponent, { data: { title: "user .?", theMessage: "Please select user" } })
        return
      }
      let loading = this.dialog.open(LoadingDialogComponent)
      let url = AppComponent.apiUrlReservation + "getDoorOpensByUser"
      let params = new FormData()
      params.append("user_jobnumber",this.User.jobNumber)
      params.append("start_date",this.startTime)
      params.append("end_date",this.endTime)
      params.append("my_token",AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        loading.close()
        if (result.result == "success") {
          if (result.doors) {
            let res = JSON.stringify(result.doors)
            let arr = JSON.parse(res)
            this.Opens = arr
            this.serviceordershidden = true
            this.noOrders = false
            this.TotalOpens = this.Opens.length
            this.forPrint = true
          }
          else {
            this.serviceordershidden = false
            this.noOrders = true
            this.TotalOpens = this.Opens.length
            this.forPrint = false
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

  setLanguage() {
    let q = document.getElementById('searchDoorOpensByUser')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 175) : null
    let w = document.getElementById('selectUser')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 176) : null
    let e = document.getElementById('get')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 174) : null 
  }

}
