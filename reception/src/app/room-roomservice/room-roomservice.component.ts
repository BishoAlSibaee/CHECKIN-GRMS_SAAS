import { Component, Input, OnInit } from '@angular/core';
import { AppComponent } from '../app.component';

@Component({
  selector: 'app-room-roomservice',
  templateUrl: './room-roomservice.component.html',
  styleUrls: ['./room-roomservice.component.css']
})
export class RoomRoomserviceComponent implements OnInit {

  @Input() data:any

  Rooms: any = [];

  constructor() { }

  ngOnInit() {
    this.Rooms = this.data;
  }


  private ar() { return localStorage.getItem("Language") == "2" }

  serviceIcon() { return "room_service" }
  serviceLabel() { return this.ar() ? "خدمة غرف" : "Room service" }

  guestText(clientIn: number) {
    if (clientIn == 1) { return this.ar() ? "النزيل بالداخل" : "Guest in" }
    return this.ar() ? "النزيل بالخارج" : "Guest out"
  }

  statusClass(status: number) {
    if (status == 2) { return "occupied" }
    if (status == 3) { return "prep" }
    if (status == 4) { return "oos" }
    return "vacant"
  }

  statusLabel(status: number) {
    const ar = localStorage.getItem("Language") == "2"
    if (status == 2) { return ar ? "مشغولة" : "Occupied" }
    if (status == 3) { return ar ? "تحتاج تحضير" : "Needs prep" }
    if (status == 4) { return ar ? "خارج الخدمة" : "Out of service" }
    return ar ? "شاغرة" : "Vacant"
  }

  setRoomColor(status: number) {
    let roomColor: string = "";

    if (status == 1) {
      roomColor = AppComponent.GreenColor;
    }
    else if (status == 2) {
      roomColor = AppComponent.RedColor;
    }
    else if (status == 3) {
      roomColor = AppComponent.BlueColor;
    }
    else {
      roomColor = AppComponent.GrayColor;
    }

    return roomColor;
  }
  setBodyColor(status: number) {
    let roomColor: string = "";

    if (status == 4) {
      roomColor = "grey";
    }
    else {
      roomColor = "inhirit";
    }
    return roomColor;
  }
  setRoomIcon(dep:any) {
    let icon: string = "assets/image/room_service_btn.png";
    /*if (dep === "Checkout")
    {
      icon = "assets/image/checkout_btn.jpg";
    }
    else if (dep === "RoomService")
    {
      icon = "assets/image/roomservice_btn.jpg";
    }
    else if (dep === "SOS")
    {
      icon = "assets/image/sos_btn.jpg";
    }
    else if (dep === "Laundry")
    {
      icon = "assets/image/laundry_btn.jpg"; 
    }
    else if (dep === "Cleanup")
    {
      icon = "assets/image/cleanup_btn.jpg"; 
    }
    else if (dep === "Restaurant")
    {
      icon = "assets/image/restaurant_btn.jpg"; 
    }
    else if (dep === 0 )
    {
      icon = "assets/image/restaurant_btn.jpg"; 
    }*/
    return icon;
  }
  setIconNoActionRoom(dep:any) {
    let icon: string = "";
    if (dep === 0) {
      icon = "none";
    }
    else {
      icon = "block";
    }
    return icon;
  }

  setroomDisplay(roomservice:any) {
    let r: string;
    if (roomservice > 0) {

      r = "block";
    }
    else {
      r = "none";
    }
    return r;
  }
  setSosWarning(sos:any) {
    let res = ""
    if (sos > 0) {

      res = "block"
    }
    else if (sos == 0) {
      res = "none"

    }
    return res
  }

}
