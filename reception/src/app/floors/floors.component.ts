import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import { MatDialog, MatDialogConfig } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AddFloorRoomsComponent } from '../add-floor-rooms/add-floor-rooms.component';
import { AddFloorComponent } from '../add-floor/add-floor.component';
import { AppComponent } from '../app.component';
import { BUILDING } from '../BUILDING';
import { ConfermationDialogComponent } from '../Dialogs/confermation-dialog/confermation-dialog.component';
import { FLOOR } from '../FLOOR';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-floors',
  templateUrl: './floors.component.html',
  styleUrls: ['./floors.component.css']
})
export class FloorsComponent implements OnInit {
  addSingleFloor = "";
  floorsUrl = "";
  Buildings: any[] = [];
  Floors: FLOOR[] = []
  selectedBuilding:string
  MyTexts: Texts
  DarkColor

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private router: Router,
      public db: AngularFireDatabase,
  ) {
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
    this.selectedBuilding = ''
  }

  ngOnInit() {
    this.setLanguage()
    this.Buildings = AppComponent.Buildings
  }

  goback() {
    this.router.navigate(["mainPage"])
  }

  async getFloors(b:BUILDING) {
    this.Floors = []
    for (let i=0;i<AppComponent.Floors.length;i++) {
      if (AppComponent.Floors[i].building_id == b.id) {
        this.Floors.push(AppComponent.Floors[i])
      }
    }
    this.setLanguage()
  }

  onSelectBuilding() {
    let x = this.getFullBuildingObject(this.selectedBuilding)
    if (x != null) {
      this.getFloors(x)
    }
  }

  getFullBuildingObject(b:string){
    let x = null
    for (let i=0;i<AppComponent.Buildings.length;i++) {
      if (AppComponent.Buildings[i].buildingNo.toString() == this.selectedBuilding){

        x = AppComponent.Buildings[i]
        break
      }
    }
    if (x != null) {
      return x
    }
    else {
      return null 
    }
  }

  addRoomsDialog(floor:FLOOR) {
    if (this.selectedBuilding == null || this.selectedBuilding == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Building", theMessage: "Please Select Building First" } })
      return
    }

    let confeg = new MatDialogConfig()
    confeg.width = '40%'
    confeg.data = floor
    let d = this.dialog.open(AddFloorRoomsComponent, confeg)
    d.afterClosed().subscribe((data)=>{
      if (data > 0) {
        floor.rooms = floor.rooms + data
        localStorage.setItem('RoomsChanged', '1')
      }
    })
  }

  async deleteFloor(f:FLOOR) {
    const conf = new MatDialogConfig();
    conf.autoFocus = true;
    conf.disableClose = true;
    conf.closeOnNavigation = true;
    let d = this.dialog.open(ConfermationDialogComponent, conf)
    d.afterClosed().subscribe(async data => {
      if (data == 1) {
        let loading = this.dialog.open(LoadingDialogComponent)
        let params = new FormData()
        params.append("floor_id", f.id.toString())
        params.append("my_token", AppComponent.MyToken)
        let url = AppComponent.apiUrlRoomsManagement + "deletefloorandrooms"
        let result = await this.client.post<any>(url,params).toPromise()
        loading.close()
        if (result.result == "success") {
          let d = this.dialog.open(UserDialogComponent,{data:{title: "Done", theMessage: "floor and rooms belongs to are deleted Successfully"}})
          d.afterClosed().subscribe(()=>{
            localStorage.setItem("RoomsChanged", "1")
            for (let i=0;i<this.Floors.length;i++) {
              if (this.Floors[i] == f) {
                this.Floors.splice(i,1)
              }
            }
          })
        }
        else {
          if (typeof result.error == "object") {
            this.dialog.open(UserDialogComponent,{data:{title: "Failed", theMessage: "floor delete failed "+result.error}})
          }
          else {
            this.dialog.open(UserDialogComponent,{data:{title: "Failed", theMessage: "floor delete failed "+result.error}})
          }
        }
      }
    });
  }

  addFloor() {
    if (this.selectedBuilding == null || this.selectedBuilding == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Building", theMessage: "Please Select Building First" } })
      return
    }
    else {
      let x: any[] = this.selectedBuilding.split(" ");
      let Building = x[0];
      let BuildingId = 0;
      for (let j = 0; j < this.Buildings.length; j++) {
        if (this.Buildings[j].buildingNo == Building) {
          BuildingId = this.Buildings[j].id
        }
      }
      
      let confeg = new MatDialogConfig()
      let xx = this.getFullBuildingObject(this.selectedBuilding)
      confeg.data = xx
      confeg.autoFocus = true
      confeg.disableClose = true
      confeg.closeOnNavigation = true
      confeg.width = '40%'
      let d = this.dialog.open(AddFloorComponent, confeg);
      d.afterClosed().subscribe(data => {
        if (data != null) {
          this.Floors.push(data)
          localStorage.setItem("RoomsChanged", "1")
          let x = this.getFullBuildingObject(this.selectedBuilding)
          x != null ? this.getFloors(x) : null
        }
      });
    }

  }

  setLanguage() {
    let q = document.getElementById('floors')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 11) : null 
    let w = document.getElementById('selectBuildig')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 121) : null 
    let e = document.getElementById('addFloor')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 85) : null
    let r = document.getElementById('allBuildingFloors')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 166) : null
    let a = document.getElementById('floorNumber')
    a != null ? a.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 167) : null 
    let s = document.getElementById('rooms')
    s != null ? s.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 13) : null 
    let d = document.getElementById('addRooms')
    d != null ? d.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 135) : null
    let f = document.getElementById('delete')
    f != null ? f.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 156) : null
  }

}
