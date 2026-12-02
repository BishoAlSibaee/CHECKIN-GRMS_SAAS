import { Input } from '@angular/core';
import { Component, OnInit } from '@angular/core';
import { AppComponent } from '../app.component';
import { MainPageComponent } from '../Pages/main-page/main-page.component';
import { MessagesText } from '../MessagesText';
import { ROOMCLASS } from '../ROOMCLASS';
import { MessagesColor } from '../MessagesColor';

@Component({
  selector: 'app-room',
  templateUrl: './room.component.html',
  styleUrls: ['./room.component.css']
})
export class RoomComponent implements OnInit {

  @Input() data:any

  Rooms: any = []
  message:any
  MC:MessagesColor

  constructor() {
    this.Rooms = { roomStatus: "", id : "" }
    this.message = ""
    this.MC = new MessagesColor()

  }

  ngOnInit() {
    this.Rooms=this.data
  }

  setRoomColor(status: number) {
    let roomColor: string = ""

    if (status == 1) {
      roomColor = AppComponent.GreenColor
    }
    else if (status == 2) {
      roomColor = AppComponent.RedColor
    }
    else if (status == 3) {
      roomColor = AppComponent.BlueColor
    }
    else if (status == 4) {
      roomColor = AppComponent.GrayColor
    }
    else {
      roomColor = AppComponent.GreenColor
    }

    return roomColor;
  }

  // the card shows the state of the room by a class (the colours are in the css)
  statusClass(status: number) {
    if (status == 2) {
      return "occupied"
    }
    if (status == 3) {
      return "prep"
    }
    if (status == 4) {
      return "oos"
    }
    return "vacant"
  }

  // an icon for the state of the room (the word is its tooltip)
  statusIcon(status: number) {
    if (status == 2) { return "person" }
    if (status == 3) { return "cleaning_services" }
    if (status == 4) { return "build" }
    return "check_circle"
  }

  statusLabel(status: number) {
    const ar = localStorage.getItem("Language") == "2"
    if (status == 2) {
      return ar ? "مشغولة" : "Occupied"
    }
    if (status == 3) {
      return ar ? "تحتاج تحضير" : "Needs prep"
    }
    if (status == 4) {
      return ar ? "خارج الخدمة" : "Out of service"
    }
    return ar ? "شاغرة" : "Vacant"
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

  setRoomIcon(dep:any) {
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
    else if (dep === 0) {
      icon = "assets/image/restaurant_btn.jpg";
    }
    return icon;
  }

  setPowerIconImage(room:ROOMCLASS) {
    let icon: string = ""
    if (room.powerStatus == 1) {
      icon = "assets/image/card.png"
    }
    else if (room.powerStatus == 2) {
      icon = "assets/image/power.png"
    }
    else {
      icon = ""
    }
    return icon
  }

  setIconNoActionRoom(dep:any) {
    let icon: string = "";
    if (dep == "0" || dep == null || dep == undefined) {
      icon = "none";
    }
    else {
      icon = "block";
    }
    return icon;

  }

  setroomDisplay(status:any) {
    let r: string;
    if (status == 2) {
      r = "none";
    }
    else {
      r = "block";
    }
    return r;
  }

  setDoorIcon(room:any) {
    let res = ""
    if (room.doorStatus > 0) {
      res = "block"
    }
    else if (room.doorStatus == 0) {
      res = "none"
    }
    else {
      res = "none"
    }
    return res
  }

  setPowerIcon(room:ROOMCLASS) {
    let res = "block"
    if (room.powerStatus > 0) {
      res = "block"
    }
    else if (room.powerStatus == 0) {
      res = "none"
    }
    else {
      res = "none"
    }
    return res
  }

  setScreen(room:any) {
    let res = ""
    if (room.Status > 0) {
      res = "block"
    }
    else if (room.Status == 0) {
      res = "none"
    }
    else {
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
    else {
      res = AppComponent.LightGreen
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
    else {
      res = AppComponent.GreenColor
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
    else {
      res = AppComponent.GreenColor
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
    else {
      res = AppComponent.DarkGreen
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

  setSosWarning(sos:any) {
    let res = ""
    if (sos > 0) {
      res = "block"
    }
    else if (sos == 0) {
      res = "none"
    }
    else {
      res = "none"
    }
    return res
  }

  setSelected(Selected:any) {
    let res = ""
    if (Selected == 0) {
      res = "0px 0px 0px 0px rgba(0, 0, 0, 0.932)"
    }
    else if (Selected > 0) {
      res = "0px 0px 4px 4px rgba(14, 34, 59, 0.8)"
    }
    else {
      res = "0px 0px 0px 0px rgba(0, 0, 0, 0.932)"
    }
    return res
  }

  setRoomOnline(online:number) {
      if (online != null && online != undefined) {
        if (online == 1) {
          return "online"
        }
        return "offline"
      }
      return "offline"
  }

  setOnlineTextColor(online:number) {
    if (online != null && online != undefined) {
      if (online == 1) {
        return "white"
      }
      return "#91919186"
    }
    return "#91919186"
  }

  setLoadingHidden(room:ROOMCLASS) {
    if (room.loading == 1) {
      return "block"
    }
    return "none"
  }

  showMessageOnRoom(room:ROOMCLASS) {
  }

  hideOrShowMessage(room:ROOMCLASS) {
    this.message = room.message
    if(this.Rooms.message == "" || this.Rooms.message == undefined || this.Rooms.message == null) {
      return false
    }
    else {
      return true
    }
  }

  messageColor(message:string) {
    if (this.MC.isRed(message)) {
        return "red"
    }
    else if (this.MC.isGreen(message)) {
      return "green"
    }
    else {
      return "black"
    }
  }

  setMessageIcon(message:string) {
    if (this.MC.isRed(message)) {
      return "assets/image/error.png"
  }
  else if (this.MC.isGreen(message)) {
    return "assets/image/ok.png"
  }
  else {
    return ""
  }
  }

  hideOrShowMessageIcon(room:ROOMCLASS) {
    this.message = room.message
    if(this.Rooms.message == "") {
      return "none"
    }
    else {
      return "block"
    }
  }

  setClientIcIcon(room:ROOMCLASS) {
    let icon: string = ""
    if (room.ClientIn == 1) {
      icon = localStorage.getItem("Language") == "2" ? "النزيل بالداخل" : "Guest in"
    }
    else if (room.ClientIn == 0) {
      icon = localStorage.getItem("Language") == "2" ? "النزيل بالخارج" : "Guest out"
    }
    else {
      icon = ""
    }
    return icon
  }

  setClientinTextColor(room:ROOMCLASS){
    if (room.ClientIn != null && room.ClientIn != undefined) {
      if (room.ClientIn == 1) {
        return "white"
      }
      return "rgb(68, 68, 68)"
    }
    return ""
  }

  setGuestInVisible(room:ROOMCLASS){
    if (room.roomStatus == 2) {
      return "block"
    }
    return "none"
  }

  setBatteryVisibility(room:ROOMCLASS) {
    let text = ""
    if ((room.doorSensorBattery == null || room.doorSensorBattery == undefined || room.doorSensorBattery == "") && (room.lockBattery == null || room.lockBattery == undefined || room.lockBattery == "")) {
      text = "none"
    }
    else if (room.doorSensorBattery == null || room.doorSensorBattery == undefined || room.doorSensorBattery == "") {
        if (room.lockBattery <= 30) {
          text = "block"
        }
        else {
          text = "none"
        }
    }
    else if (room.lockBattery == null || room.lockBattery == undefined || room.lockBattery == "") {
        if (room.doorSensorBattery <= 30) {
          text = "block"
        }
        else {
          text = "none"
        }
    }
    else {
      if (room.lockBattery <= 30 || room.doorSensorBattery <= 30) {
        text = "block"
      }
      else {
        text = "none"
      }
    }
    return text
  }
}
