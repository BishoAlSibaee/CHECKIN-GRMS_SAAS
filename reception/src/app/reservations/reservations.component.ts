import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { stat } from 'fs';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Reservation } from '../Reservation';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-reservations',
  templateUrl: './reservations.component.html',
  styleUrls: ['./reservations.component.css']
})
export class ReservationsComponent implements OnInit {

  selectedStartDate:any
  selectedEndDate:any
  Reservations:any
  StartDate: Date|null =null
  EndDate: Date|null = null
  startTime:any
  endTime:any
  forPrint = false
  serviceordershidden = false
  facilityordershidden = false
  noOrders = false
  DarkColor
  TotalReservations = 0
  START:any
  END:any

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private router: Router,
  ) {
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  async getReservations() {
    this.Reservations = []
    this.StartDate = new Date(this.selectedStartDate)
    this.startTime = this.StartDate.getTime()
    this.EndDate = new Date(this.selectedEndDate)
    this.endTime = this.EndDate.getTime() + (24 * 60 * 60 * 1000)
    this.START = this.StartDate.getFullYear() + "-" + (this.StartDate.getMonth() + 1) + "-" + this.StartDate.getDate()
    this.END = this.EndDate.getFullYear() + "-" + (this.EndDate.getMonth() + 1) + "-" + this.EndDate.getDate()
    if (this.selectedStartDate == null || this.selectedStartDate == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Start Date", theMessage: "" } })
      return
    }
    else if (this.selectedEndDate == null || this.selectedEndDate == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select End Date", theMessage: "" } })
      return
    }
    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlReservation + "searchReservationsByDate"
    let params = new FormData()
    params.append("start_date", this.START)
    params.append("end_date", this.END)
    params.append("my_token", AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        if (result.reservations) {
          let res = JSON.stringify(result.reservations)
          let arr:Reservation[]= JSON.parse(res)
          this.Reservations = arr
          this.forPrint = true
          this.serviceordershidden = true
          this.noOrders = false
          this.TotalReservations = this.Reservations.length
        }
        else {
          this.forPrint = false
          this.serviceordershidden = false
          this.noOrders = true
          this.TotalReservations = this.Reservations.length
        }
      }
      
    },error:(e)=>{
      loading.close()
    }})
  }

  setRoomOrSuite(status:any) {
    let res = ""
    if (status == 1) {
      res = "Room"
    }
    else if (status == 2) {
      res = "Suite"
    }
    return res
  }

  setMultiRooms(status:any) {
    let res = ""
    if (status == 0) {
      res = "No"
    }
    else if (status == 1) {
      res = "MultiRooms"
    }
    return res
  }


}
