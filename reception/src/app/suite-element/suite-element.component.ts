import { Component, Input, OnInit } from '@angular/core';
import { AppComponent } from '../app.component';
import { ROOMCLASS } from '../ROOMCLASS';

@Component({
  selector: 'app-suite-element',
  templateUrl:'./suite-element.component.html',
  styleUrls: ['./suite-element.component.css']
})
export class SuiteElementComponent implements OnInit 
{
  @Input() data:any
  suite : any
  rooms:ROOMCLASS[]
  DarkColor:string

  constructor
  () 
  { 
    this.DarkColor = AppComponent.DarkColor
    this.rooms = []
  }

  ngOnInit() {
    this.suite = this.data
    let rrr :string = this.suite.Rooms
    let ids = this.suite.RoomsId.split("-")
    for (let k=0;k<ids.length;k++) {
      for (let i=0;i<AppComponent.Rooms.length;i++) {
        for (let j=0;j<AppComponent.Rooms[i].length;j++) {
          if (AppComponent.Rooms[i][j].id == ids[k]) {
            this.rooms.push(AppComponent.Rooms[i][j])
          }
        }
      }
    }
  }

  private ar() { return localStorage.getItem("Language") == "2" }

  suiteTitle() { return this.ar() ? "جناح" : "Suite" }

  statusClass(status: number) { return status == 2 ? "occupied" : status == 3 ? "prep" : status == 4 ? "oos" : "vacant" }

  statusLabel(status: number) {
    if (status == 2) { return this.ar() ? "مشغولة" : "Occupied" }
    if (status == 3) { return this.ar() ? "تحتاج تحضير" : "Needs prep" }
    if (status == 4) { return this.ar() ? "خارج الخدمة" : "Out of service" }
    return this.ar() ? "شاغرة" : "Vacant"
  }

  // the state of the suite: from its rooms (an alarm first, then occupied, out of service, needs prep)
  private suiteState() {
    if (this.rooms.some((r: any) => r.SOS > 0)) { return "sos" }
    if (this.rooms.some((r: any) => r.roomStatus == 2)) { return "occupied" }
    if (this.rooms.some((r: any) => r.roomStatus == 4)) { return "oos" }
    if (this.rooms.some((r: any) => r.roomStatus == 3)) { return "prep" }
    return "vacant"
  }

  suiteClass() { return this.suiteState() }

  suiteLabel() {
    const s = this.suiteState()
    if (s == "sos") { return this.ar() ? "نداء استغاثة" : "SOS" }
    return this.statusLabel(s == "occupied" ? 2 : s == "prep" ? 3 : s == "oos" ? 4 : 1)
  }

  setSuiteVisibility(status : number) {
    let d:string = ''
    if ( status == 0 ) {
        d = "none"
    } 
    else if (status == 1) {
      d = "block"
    } 
    return d 
  }

}
