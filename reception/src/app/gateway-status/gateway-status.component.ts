import { Input } from '@angular/core';
import { Component, OnInit } from '@angular/core';

@Component({
  selector: 'app-gateway-status',
  templateUrl: './gateway-status.component.html',
  styleUrls: ['./gateway-status.component.css']
})
export class GatewayStatusComponent implements OnInit {
  @Input() data: any

  Rooms: any = [];

  constructor() {}

  ngOnInit() {
    this.Rooms = this.data;
  }

  setSosWarning(online: any) {
    let res = ""
    if (online > 0) {

      res = "block"
    }
    else if (online == 0) {
      res = "none"

    }
    return res
  }

  setRoomIcon(status: number) {
    let icon: string = "";

    if (status == 0) {
      icon = "assets/image/Offline.png";
      // ./assets/image/off0.png
    }
    else if (status == 1) {
      icon = "assets/image/Online.png";
    }

    return icon;
  }
}
