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
