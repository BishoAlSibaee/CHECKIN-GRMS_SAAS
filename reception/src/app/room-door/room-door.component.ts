import { Input } from '@angular/core';
import { Component, OnInit } from '@angular/core';

@Component({
  selector: 'app-room-door',
  templateUrl: './room-door.component.html',
  styleUrls: ['./room-door.component.css']
})
export class RoomDoorComponent implements OnInit {

  @Input() data:any

  Rooms: any = [];

  constructor() { }

  ngOnInit() {
    this.Rooms = this.data;
  }

  private ar() { return localStorage.getItem("Language") == "2" }

  // door: 0 closed, 1 open, more than 1 open for a long time (warning)
  doorClass(status: number) { return status > 1 ? "warn" : status == 1 ? "open" : "closed" }

  doorIcon(status: number) { return status > 1 ? "warning" : status == 1 ? "meeting_room" : "door_front" }

  doorLabel(status: number) {
    if (status > 1) { return this.ar() ? "مفتوح لفترة طويلة" : "Open too long" }
    if (status == 1) { return this.ar() ? "مفتوح" : "Open" }
    return this.ar() ? "مغلق" : "Closed"
  }

  guestText(clientIn: number) {
    if (clientIn == 1) { return this.ar() ? "النزيل بالداخل" : "Guest in" }
    return this.ar() ? "النزيل بالخارج" : "Guest out"
  }

  setRoomIcon(status: number) {
    let icon: string = "";

    if (status == 0) {
      icon = "assets/image/Closedoor.png";
    }
    else if (status == 1) {
      icon = "assets/image/Opendoor.png";
    }
    else if (status > 1) {
      icon = "assets/image/Opendoorwarning.png";
    }

    return icon;
  }
  setRoomColor(status:any) {
    let icon: string = "";

    if (status == 0) {
      icon = "gray";
    }
    else if (status == 1) {
      icon = "wheat";
    }

    return icon;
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
