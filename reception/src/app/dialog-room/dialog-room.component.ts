import { Component, Input, OnInit } from '@angular/core';
import { AppComponent } from '../app.component';

@Component({
  selector: 'app-dialog-room',
  templateUrl: './dialog-room.component.html',
  styleUrls: ['./dialog-room.component.css']
})
export class DialogRoomComponent implements OnInit {

  @Input() data : any

  Rooms: any = [];

  constructor() {
    this.Rooms = { roomStatus: "" }
  }

  ngOnInit() {
    this.Rooms = this.data;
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
      roomColor = "#454545";
    }
    else {
      roomColor = "inhirit";
    }
    return roomColor;
  }
  setRoomIcon(dep : string) {
    let icon: string = "";
    if (dep === "Checkout") {
      icon = "assets/image/checkout.png";
    }
    else if (dep === "RoomService") {
      icon = "assets/image/room_service_btn.png";
    }
    else if (dep === "SOS") {
      icon = "assets/image/sos_btn.png";
    }
    else if (dep === "Laundry") {
      icon = "assets/image/laundry_btn.png";
    }
    else if (dep === "Cleanup") {
      icon = "assets/image/cleanup_btn.png";
    }
    else if (dep === "Restaurant") {
      icon = "assets/image/restaurant_btn.png";
    }
    else if (dep === "DND") {
      icon = "assets/image/dnd_on.png";
    }
    else if (dep === '0') {
      icon = "assets/image/restaurant_btn.jpg";
    }
    return icon;
  }

  setIconNoActionRoom(dep : string) {
    let icon: string = "";
    if (dep == "0") {
      icon = "none";
    }
    else {
      icon = "block";
    }
    return icon;

  }

  setroomDisplay(status : number) {
    let r: string;
    if (status == 2) {
      r = "none";
    }
    else {
      r = "block";
    }
    return r;
  }

  setDoorIcon(room : any) {
    let res = ""
    if (room.doorStatus > 0) {
      res = "block"
    }
    else if (room.doorStatus == 0) {
      res = "none"
    }
    return res
  }

  setPowerIcon(room:any) {

    let res = ""
    if (room.powerStatus > 0) {
      res = "block"
    }
    if (room.powerStatus == 0) {
      res = "none"
    }
    return res

  }
  setScreen(room:any) {
    let res = ""
    if (room.Status > 0) {
      res = "block"
    }
    if (room.Status == 0) {
      res = "none"
    }
    return res
  }

  setLightColorGradient(room:any) {

    let res = ""
    if (room.roomStatus == 1) {
      res = AppComponent.LightGreen
    }
    else if (room.roomStatus == 2) {
      res = AppComponent.LightRed
    }
    else if (room.roomStatus == 3) {
      res = AppComponent.LightBlue
    }
    else if (room.roomStatus == 4) {
      res = AppComponent.LightGray
    }
    return res
  }

  setLightColorGradientBottom(room:any) {

    let res = ""
    if (room.roomStatus == 1) {
      res = AppComponent.GreenColor
    }
    else if (room.roomStatus == 2) {
      res = AppComponent.RedColor
    }
    else if (room.roomStatus == 3) {
      res = AppComponent.BlueColor
    }
    else if (room.roomStatus == 4) {
      res = AppComponent.GrayColor
    }
    return res
  }

  setDarkColorGradient(room:any) {

    let res = ""
    if (room.roomStatus == 1) {
      res = AppComponent.GreenColor
    }
    else if (room.roomStatus == 2) {
      res = AppComponent.RedColor
    }
    else if (room.roomStatus == 3) {
      res = AppComponent.BlueColor
    }
    else if (room.roomStatus == 4) {
      res = AppComponent.GrayColor
    }
    return res
  }

  setDarkColorGradientBottom(room:any) {

    let res = ""
    if (room.roomStatus == 1) {
      res = AppComponent.DarkGreen
    }
    else if (room.roomStatus == 2) {
      res = AppComponent.DarkRed
    }
    else if (room.roomStatus == 3) {
      res = AppComponent.DarkBlue
    }
    else if (room.roomStatus == 4) {
      res = AppComponent.DarkGray
    }
    return res
  }

  setGradient(room:any) {
    let res = ""
    res = "linear-gradient(" + this.setLightColorGradient(room) + "," + this.setDarkColorGradient(room) + ")"
    return res
  }
  setLowerGradient(room:any) {
    let res = ""
    res = "linear-gradient( to right ," + this.setDarkColorGradientBottom(room) + "," + this.setLightColorGradientBottom(room) + ")"
    return res
  }

  setSosWarning(sos:number) {
    let res = ""
    if (sos > 0) {

      res = "block"
    }
    else if (sos == 0) {
      res = "none"

    }
    return res
  }

  setSelected(Selected:number) {
    let res = ""
    if (Selected == 0) {
      res = "0px 0px 0px 0px rgba(0, 0, 0, 0.932)"
    }
    else {
      res = "0px 0px 4px 4px rgba(14, 34, 59, 0.8)"
    }
    return res
  }

}
