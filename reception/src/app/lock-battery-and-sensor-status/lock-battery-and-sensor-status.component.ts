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

  private ar() { return localStorage.getItem("Language") == "2" }

  // the card is red when a battery (lock or door sensor) is at 30% or less
  private low() {
    return (this.hiddenDivLock && this.Rooms.lockBattery <= 30) || (this.hiddenDivDoorSensor && this.Rooms.doorSensorBattery <= 30)
  }
  pct(v: any) { const n = Number(v); return isNaN(n) ? 0 : Math.max(0, Math.min(100, n)) }

  batteryClass() { return this.low() ? "open" : "closed" }
  batteryIcon() { return this.low() ? "battery_alert" : "battery_full" }
  batteryLabel() {
    if (this.low()) { return this.ar() ? "بطارية منخفضة" : "Low battery" }
    if (!this.hiddenDivLock && !this.hiddenDivDoorSensor) { return "" }
    return this.ar() ? "البطارية جيدة" : "Battery ok"
  }
  noDataText() { return this.ar() ? "لا توجد بيانات" : "No data" }
  lockText() { return this.ar() ? "القفل" : "Lock" }
  sensorText() { return this.ar() ? "حساس الباب" : "Door sensor" }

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
