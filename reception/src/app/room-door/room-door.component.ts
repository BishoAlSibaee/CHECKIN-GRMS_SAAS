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
