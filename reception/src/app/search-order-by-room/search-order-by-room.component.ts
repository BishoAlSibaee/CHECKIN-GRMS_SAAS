import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { BUILDING } from '../BUILDING';
import { FLOOR } from '../FLOOR';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { ROOMCLASS } from '../ROOMCLASS';
import { ServiceOrder } from '../ServiceOrder';
import { Texts } from '../texts';
import { USER } from '../USER';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-search-order-by-room',
  templateUrl: './search-order-by-room.component.html',
  styleUrls: ['./search-order-by-room.component.css']
})
export class SearchOrderByRoomComponent implements OnInit {

  RoomselectedStartDate:any
  RoomselectedEndDate:any
  RoomBuilding:any
  RoomFloor:any
  RoomRoom:ROOMCLASS|any
  RoomOrderStatus:any
  TotalFacilitiesOrders:any
  Buildings:BUILDING[] = []
  RoomFloors:FLOOR[] = []
  Rooms:ROOMCLASS[] = []
  TotalOrders:any
  StartDate: Date|any
  EndDate: Date|any
  startTime:any
  endTime:any
  Orders:ServiceOrder[] = []
  FacilitiesOrders: any[] = []
  serviceordershidden = false
  facilityordershidden = false
  noOrders = true
  users:USER[]=[]
  DarkColor
  MyTexts: Texts
  START:any
  END:any
  forPrint = false
  BUILDING:BUILDING|any
  FLOOR:FLOOR|any
  ROOM:ROOMCLASS|any

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private router: Router,
  ) {
    this.MyTexts = new Texts()
    this.Buildings = AppComponent.Buildings;
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
    this.getUsers()
  }

  onSelectBuilding_Room() {
    for (let i=0;i<this.Buildings.length;i++) {
      if (this.Buildings[i].buildingName == this.RoomBuilding) {
        this.BUILDING = this.Buildings[i]
      }
    }
    this.getBuildingFloors()
    this.getFloorRooms()
  }

  onSelectFloor_Room() {
    for (let i=0;i<this.RoomFloors.length;i++) {
      if (this.RoomFloors[i].floorNumber == this.RoomFloor) {
        this.FLOOR = this.RoomFloors[i]
      }
    }
    this.getFloorRooms()
  }

  onSelectRoom() {
    for (let i=0;i<AppComponent.Rooms.length;i++) {
      for (let j=0;j<AppComponent.Rooms[i].length;j++) {
        if (this.RoomRoom == AppComponent.Rooms[i][j].RoomNumber) {
          this.ROOM = AppComponent.Rooms[i][j]
        }
      }
    }
  }

  getFloorRooms() {
    this.Rooms = []
      for (let i = 0; i < AppComponent.Rooms.length; i++) {
        for (let j = 0; j < AppComponent.Rooms[i].length; j++) {
          if (AppComponent.Rooms[i][j].floor_id == this.FLOOR.id) {
            this.Rooms.push(AppComponent.Rooms[i][j]);
          }
        }
      }
      if (this.Rooms.length > 0) {
        this.ROOM = this.Rooms[0]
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

  async getOrdersByRoom() {
      this.Orders = []
      this.FacilitiesOrders = []
      this.StartDate = new Date(this.RoomselectedStartDate)
      this.startTime = this.StartDate.getTime()
      this.EndDate = new Date(this.RoomselectedEndDate)
      this.endTime = this.EndDate.getTime() + (24 * 60 * 60 * 1000)
      this.START = this.StartDate.getFullYear() + "-" + (this.StartDate.getMonth() + 1) + "-" + this.StartDate.getDate()
      this.END = this.EndDate.getFullYear() + "-" + (this.EndDate.getMonth() + 1) + "-" + this.EndDate.getDate()
      if (this.StartDate > this.EndDate) {
        this.dialog.open(UserDialogComponent, { data: { title: "Wrong Dates", theMessage: "Please Make Sure That End Date Is Greater Than Start Date"}})
        return
      }
      if (this.ROOM == undefined || this.ROOM == null) {
        this.dialog.open(UserDialogComponent, { data: { title: "Room .?", theMessage: "please select room "}})
        return
      }
      let loading = this.dialog.open(LoadingDialogComponent)
      let url = AppComponent.apiUrlReservation + "getServiceOrdersByRoom"
      let furl = AppComponent.apiUrlReservation + "getFacilityOrdersByRoom"
      let params = new FormData()
      params.append("room_id", this.ROOM.id)
      params.append("start_date",this.startTime)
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
            this.noOrders = true
            this.forPrint = true
            this.TotalOrders = this.Orders.length
          }
          else {
            this.serviceordershidden = false
            if (this.FacilitiesOrders == undefined || this.FacilitiesOrders.length == 0) {
              this.noOrders = false
              this.forPrint = false
            }
          }
        }
      },error:(e)=>{
        loading.close()
        this.serviceordershidden = false
      }})
      this.client.post<any>(furl,params).subscribe({next:(result)=>{
        loading.close()
        if (result.result == "success") {
          if (result.orders != false) {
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
            if(this.Orders == undefined ||  this.Orders.length == 0 ) {
              this.noOrders = false
              this.forPrint = false
            }
          }
        }
      },error:(e)=>{

      }})
  }

  goback() {
    this.router.navigate(['mainPage'])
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
    if (name == undefined) {
        name = "unknoun users"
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
    let q = document.getElementById('searchOrdersByRoom')
    q != null ? q.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 195) : null
    let w = document.getElementById('selectBuilding')
    w != null ? w.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 121) : null
    let e = document.getElementById('selectFloor')
    e != null ? e.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 122) : null
    let r = document.getElementById('selectRoom')
    r != null ? r.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 173) : null
  }

}
