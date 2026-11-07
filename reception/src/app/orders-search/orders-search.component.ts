import { HttpClient } from '@angular/common/http';
import { OrdersSearchService } from '../orders-search.service';
import { Component, OnInit } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';


@Component({
  selector: 'app-orders-search',
  templateUrl: './orders-search.component.html',
  styleUrls: ['./orders-search.component.css']
})
export class OrdersSearchComponent implements OnInit {
  searchType:any[] = []
  selectedType:any
  roomNumber = true;
  selectDate = true;
  noOrders = true;
  thedate:any
  orderTypes: any[] = []
  Orders: any[] = []
  FacilitiesOrders: any[] = [];
  users: any[]=[]
  RoomselectedStartDate:any
  RoomselectedEndDate:any
  RoomBuilding:any
  RoomFloor:any
  RoomRoom:any
  RoomOrderStatus = 2;
  RoomFloors: any[] = [];
  RoomRooms: any[] = [];
  selectedStartDate:any
  selectedEndDate:any
  StartDate: Date|null = null
  EndDate: Date|null = null
  Buildings: any[] = [];
  Floors: any[] = [];
  Rooms: any[] = [];
  Building:any
  Floor:any
  Room:any
  startTime:any
  endTime:any
  OrderType:any
  BuildingId:any
  FloorId:any
  TYPE:any
  Status:any
  THEROOMS: any[] = [];
  ordersHidden = true;
  facilityordershidden = true;
  TotalOrders:any
  TotalFacilitiesOrders:any
  DarkColor
  MyTexts: Texts
  forPrint = true
  START:any
  END:any


  constructor
    (
      private client: HttpClient,
      private search: OrdersSearchService,
      private router: Router,
      private dialog: MatDialog,
  ) {
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
    this.Buildings = AppComponent.Buildings;
    this.Buildings.unshift({ "id": 0, "projectId": " ", "buildingNo": 0, "buildingName": " ", "floorsNumber": 0 })
    this.getUsers();
    this.orderTypes = [" ", "Checkout", "Laundry", "RoomService", "Cleanup", "SOS", "Restaurant"]
  }

  onSelectBuilding_Room($event:Event) {
    this.RoomFloors = [];
    this.RoomFloors.push(" ");
    this.BuildingId = this.Buildings[this.RoomBuilding].id;
    for (let i = 0; i < AppComponent.Floors.length; i++) {
      if (this.BuildingId == AppComponent.Floors[i].building_id) {
        this.RoomFloors.push(AppComponent.Floors[i]);
      }
    }
  }

  onSelectFloor_Room($event:Event) {
    this.Rooms = [];
    try {
      this.FloorId = this.RoomFloors[this.RoomFloor].id;
      for (let i = 0; i < AppComponent.Rooms.length; i++) {
        for (let j = 0; j < AppComponent.Rooms[i].length; j++) {
          if (AppComponent.Rooms[i][j].floor_id == this.FloorId) {
            this.Rooms.push(AppComponent.Rooms[i][j]);
          }
        }
      }
      this.Rooms.unshift({ "RoomNumber": " " });
    }
    catch (error) {
    }
  }

  convertMillisToDateAndTime(x:any) {
    let sdate;
    if (x == 0) {
      sdate = "Pending.."
    }
    else {
      let y = parseInt(x);
      var date = new Date(y);
      sdate = date.toLocaleString();
    }
    return sdate;
  }

  goback() {
    this.router.navigate(['mainPage']);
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
    this.users = await this.search.users();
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

  async getOrdersByAll() {
    this.Orders = [];
    this.FacilitiesOrders = [];
    this.TotalFacilitiesOrders = 0;
    this.TotalOrders = 0;
    this.StartDate = new Date(this.selectedStartDate);
    this.startTime = this.StartDate.getTime();
    this.EndDate = new Date(this.selectedEndDate);
    this.endTime = this.EndDate.getTime() + (24 * 60 * 60 * 1000);
    this.START = this.StartDate.getFullYear() + "-" + (this.StartDate.getMonth() + 1) + "-" + this.StartDate.getDate()
    this.END = this.EndDate.getFullYear() + "-" + (this.EndDate.getMonth() + 1) + "-" + this.EndDate.getDate()
    if (this.selectedStartDate == null || this.selectedStartDate == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Start Date envalid", theMessage: "Please Select Start Date" } });
    }
    else if (this.selectedEndDate == null || this.selectedEndDate == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "End Date envalid", theMessage: "Please Select End Date" } });
    }
    else if (this.StartDate > this.EndDate) {
      this.dialog.open(UserDialogComponent, { data: { title: "Wrong Dates", theMessage: "Please Make Sure That End Date Is Greater Than Start Date" } });
    }
    else {
      let dd = this.dialog.open(LoadingDialogComponent);
      this.THEROOMS = [];

      if (this.RoomBuilding == null || this.RoomBuilding == undefined || this.RoomBuilding == 0) {
        this.BuildingId = 0;
      }
      else {
        this.BuildingId = this.Buildings[this.RoomBuilding].id;
      }
      if (this.RoomFloor == null || this.RoomFloor == undefined || this.RoomFloor == 0) {
        this.FloorId = 0;
      }
      else {
        this.FloorId = this.RoomFloors[this.RoomFloor].id;
      }
      if (this.RoomRoom == null || this.RoomRoom == undefined || this.RoomRoom == " ") {
        this.Room = 0;
      }
      else {
        this.Room = this.RoomRoom;
      }
      if (this.OrderType == null || this.OrderType == undefined || this.OrderType == " ") {
        this.TYPE = 0;
      }
      else {
        this.TYPE = this.OrderType;
      }
      if (this.RoomOrderStatus == null || this.RoomOrderStatus == undefined) {
        this.Status = 2;
      }
      else {
        this.Status = this.RoomOrderStatus;
      }
      // the server finds the rooms: the most precise filter the user gave (a room, a floor, a building) and the kind of order
      let filter: any = {};
      if (this.Room != 0) {
        for (let i = 0; i < AppComponent.Rooms.length; i++) {
          for (let j = 0; j < AppComponent.Rooms[i].length; j++) {
            if (AppComponent.Rooms[i][j].RoomNumber == this.Room) {
              filter.room_id = AppComponent.Rooms[i][j].id;
            }
          }
        }
      }
      if (this.FloorId != 0) {
        filter.floor_id = this.FloorId;
      }
      if (this.BuildingId != 0) {
        filter.building_id = this.BuildingId;
      }
      if (this.TYPE != 0 && this.TYPE != "Restaurant") {
        filter.order_type = this.TYPE;
      }
      try {
        let found = await this.search.search(filter, this.startTime, this.endTime, this.Status, this.OrderType == "Restaurant" ? 'facility' : 'service');
        this.Orders = found.orders;
        this.FacilitiesOrders = found.facilityOrders;
        this.TotalOrders = this.Orders.length;
        this.TotalFacilitiesOrders = this.FacilitiesOrders.length;
        this.ordersHidden = this.OrderType == "Restaurant";
        this.facilityordershidden = this.OrderType != "Restaurant";
      } catch (error: any) {
        this.dialog.open(UserDialogComponent, { data: { title: "Search failed", theMessage: error && error.message ? error.message : "" } });
      }
      if (this.TotalOrders > 0 || this.TotalFacilitiesOrders > 0) {
        this.noOrders = true;
      }
      else {
        this.noOrders = false;
        this.facilityordershidden = true;
        this.ordersHidden = true;
      }
      dd.close();
    }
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

    // document.getElementById('searchOrdersByRoom').textContent = this.MyTexts.getText(localStorage.getItem('Language'), 195)
    // document.getElementById('selectBuilding').textContent = this.MyTexts.getText(localStorage.getItem('Language'), 121)
    // document.getElementById('selectFloor').textContent = this.MyTexts.getText(localStorage.getItem('Language'), 122)
    // document.getElementById('selectRoom').textContent = this.MyTexts.getText(localStorage.getItem('Language'), 173)
    // document.getElementById('selectOrderType').textContent = this.MyTexts.getText(localStorage.getItem('Language'), 196)
    // document.getElementById('get').textContent = this.MyTexts.getText(localStorage.getItem('Language'), 174)

  }

}
