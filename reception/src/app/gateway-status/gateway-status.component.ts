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

  private ar() { return localStorage.getItem("Language") == "2" }

  // gateway of the room: 1 online, 0 offline
  gatewayClass(online: number) { return online == 1 ? "open" : "closed" }
  gatewayIcon(online: number) { return online == 1 ? "router" : "wifi_off" }
  gatewayLabel(online: number) {
    if (online == 1) { return this.ar() ? "متصل" : "Online" }
    return this.ar() ? "غير متصل" : "Offline"
  }

  guestText(clientIn: number) {
    if (clientIn == 1) { return this.ar() ? "النزيل بالداخل" : "Guest in" }
    return this.ar() ? "النزيل بالخارج" : "Guest out"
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
