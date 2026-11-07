import { Input } from '@angular/core';
import { Component, OnInit } from '@angular/core';

@Component({
  selector: 'app-room-curtain',
  templateUrl: './room-curtain.component.html',
  styleUrls: ['./room-curtain.component.css']
})
export class RoomCurtainComponent implements OnInit {

  @Input() data:any

  Rooms: any = [];

  constructor() { }

  ngOnInit() {
    this.Rooms = this.data;
  }

  setRoomIcon(status: number) {
    let icon: string = "";

    if (status == 0) {
      icon = "assets/image/closedCurtain.png";
    }
    else if (status == 1) {
      icon = "assets/image/openCurtain.png";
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
