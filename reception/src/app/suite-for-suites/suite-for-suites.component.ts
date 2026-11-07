import { Component, Input, OnInit } from '@angular/core';
import { AppComponent } from '../app.component';

@Component({
  selector: 'app-suite-for-suites',
  templateUrl: './suite-for-suites.component.html',
  styleUrls: ['./suite-for-suites.component.css']
})
export class SuiteForSuitesComponent implements OnInit 
{

  @Input() data:any

  suite:any
  DarkColor:String
  rooms:any[]=[]

  constructor() { 
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() 
  {
    this.suite = this.data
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

  

}
