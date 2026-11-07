import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { BUILDING } from '../BUILDING';
import { FLOOR } from '../FLOOR';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { ROOMCLASS } from '../ROOMCLASS';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-door-opens-by-room',
  templateUrl: './door-opens-by-room.component.html',
  styleUrls: ['./door-opens-by-room.component.css']
})
export class DoorOpensByRoomComponent implements OnInit {

  RoomFloors:FLOOR[]=[]
  Rooms:ROOMCLASS[]=[]
  Buildings:BUILDING[]=[]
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
  RoomRoom:ROOMCLASS|any
  DarkColor
  MyTexts: Texts
  forPrint = false
  BUILDING:BUILDING|any
  FLOOR:FLOOR|any

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private router: Router,
  ) {
    this.Buildings = AppComponent.Buildings;
    this.DarkColor = AppComponent.DarkColor
    this.MyTexts = new Texts()
    this.EndDate = null
    this.StartDate = null
  }

  ngOnInit() {
    this.setLanguage()
  }

  onSelectBuilding_Room() {
    this.getBuildingFloors()
  }

  onSelectFloor_Room() {
    this.getFloorRooms()
  }

  async getFloorRooms() {
    this.Rooms = []
      for (let i = 0; i < AppComponent.Rooms.length; i++) {
        for (let j = 0; j < AppComponent.Rooms[i].length; j++) {
          if (AppComponent.Rooms[i][j].floor_id == this.FLOOR.id) {
            this.Rooms.push(AppComponent.Rooms[i][j])
          }
        }
      }
      if (this.Rooms.length > 0) {
        this.RoomRoom = this.Rooms[0]
      }
  }

  getBuildingFloors() {
    for (let i = 0; i < AppComponent.Floors.length; i++) {
      if (this.BUILDING.id == AppComponent.Floors[i].building_id) {
        this.RoomFloors.push(AppComponent.Floors[i])
      }
    }
    if (this.RoomFloors.length > 0) {
      this.FLOOR = this.RoomFloors[0]
      this.getFloorRooms()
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

  async getDoorOpensByRoom() {
      this.Opens = []
      this.StartDate = new Date(this.RoomselectedStartDate);
      this.startTime = this.StartDate.getFullYear() + "-" + (this.StartDate.getMonth() + 1) + "-" + this.StartDate.getDate();
      this.EndDate = new Date(this.RoomselectedEndDate);
      this.endTime = this.EndDate.getFullYear() + "-" + (this.EndDate.getMonth() + 1) + "-" + this.EndDate.getDate();
      if (this.StartDate > this.EndDate) {
        this.dialog.open(UserDialogComponent, { data: { title: "Wrong Dates", theMessage: "Please Make Sure That End Date Is Greater Than Start Date" } })
        return
      }
      let loading = this.dialog.open(LoadingDialogComponent)
      let url = AppComponent.apiUrlReservation + "getDoorOpensByRoom"
      let params = new FormData()
      params.append("room_number",this.RoomRoom.RoomNumber)
      params.append("start_date",this.startTime)
      params.append("end_date",this.endTime)
      params.append("my_token",AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        loading.close()
        if (result.result == "success") {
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
          this.TotalOpens = 0
          this.forPrint = false
        }
      },error:(e)=>{
        loading.close()
      }})
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  setLanguage() {
    let q = document.getElementById('searchDoorOpensByRoom')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 170) : null 
    let w = document.getElementById('selectBuilding')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 121) : null 
    let e = document.getElementById('selectFloor')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 122) : null
    let r = document.getElementById('selectRoom')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 173) : null
    let i = document.getElementById('get')
    i != null ? i.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 174) : null
  }

}
