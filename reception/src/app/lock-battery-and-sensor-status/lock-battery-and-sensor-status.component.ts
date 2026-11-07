import { Input } from '@angular/core';
import { Component, OnInit } from '@angular/core';

@Component({
  selector: 'app-lock-battery-and-sensor-status',
  templateUrl: './lock-battery-and-sensor-status.component.html',
  styleUrls: ['./lock-battery-and-sensor-status.component.css']
})
export class LockBatteryAndSensorStatusComponent implements OnInit {
  @Input() data: any

  Rooms: any = [];
  hiddenDivDoorSensor = false;
  hiddenDivLock = false;

  constructor() { }

  ngOnInit() {
    this.Rooms = this.data;
    this.hiddenDoorSensor();
    this.hiddenLock();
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

  changeColor(status: any) {
    let color;
    if (status <= 30) {
      color = 'red';
    } else {
      color = 'green';
    }
    return color;
  }

  hiddenDoorSensor() {
    if (this.Rooms.doorSensorBattery > 1) {
      this.hiddenDivDoorSensor = true;
    }
    else {
      this.hiddenDivDoorSensor = false;
    }
  }

  hiddenLock() {
    if (this.Rooms.lockBattery > 1) {
      this.hiddenDivLock = true;
    }
    else {
      this.hiddenDivLock = false;
    }
  }
}
