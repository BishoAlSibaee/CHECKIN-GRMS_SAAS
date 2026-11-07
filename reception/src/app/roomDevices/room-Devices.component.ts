import { Input } from '@angular/core';
import { Component, OnInit } from '@angular/core';

@Component({
  selector: 'app-room-Devices',
  templateUrl: './room-Devices.component.html',
  styleUrls: ['./room-Devices.component.css']
})
export class RoomDevicesComponent implements OnInit {

  @Input() data:any

  Rooms: any = [];

  constructor() { }

  ngOnInit() {
    this.Rooms = this.data;
  }

  setRoomIcon(status: number) {
    let icon: string = "";

    if (status == 0) {
      icon = "assets/image/off0.png";
    }
    else if (status == 1) {
      icon = "assets/image/power_saver.png";
    }
    else if (status == 2) {
      icon = "assets/image/on0.png";
    }

    return icon;
  }

  setIconNoActionRoom(dep: string) {
    let icon: string = "";
    if (dep === null) {
      icon = "none";
    }
    else {
      icon = "block";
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
