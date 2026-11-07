import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { BUILDING } from '../BUILDING';
import { FLOOR } from '../FLOOR';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { ROOMCLASS } from '../ROOMCLASS';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-add-room',
  templateUrl: './add-room.component.html',
  styleUrls: ['./add-room.component.css']
})
export class AddRoomComponent implements OnInit {
  Buildings: BUILDING[] = [];
  Floors: FLOOR[] = [];
  RoomTypes: any[] = [];
  MyTexts: Texts
  newRoomNumber : any
  newRoomType : any
  DarkColor:string
  SelectedBuilding:string
  SelectedFloor:number|null
  SELECTEDBUILDING:BUILDING|null=null
  SELECTEDFLOOR:FLOOR|null=null
  

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private dialogRef: MatDialogRef<AddRoomComponent>,
  ) {
    this.Buildings.push(new BUILDING(0,0,0,"",0))
    this.Buildings = this.Buildings.concat(AppComponent.Buildings)
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
    this.RoomTypes = AppComponent.RoomTypes
    this.SelectedBuilding = ""
    this.SelectedFloor = null
  }

  ngOnInit() {
    this.setLanguage()
  }

  onSelectBuilding() {
    this.SELECTEDBUILDING = this.getBuildingByName(this.SelectedBuilding)
    this.Floors = []
    if (this.SELECTEDBUILDING != null) {
      for (let i = 0; i < AppComponent.Floors.length; i++) {
        if (AppComponent.Floors[i].building_id == this.SELECTEDBUILDING.id) {
          this.Floors.push(AppComponent.Floors[i])
        }
      }
    }
    this.SELECTEDFLOOR = this.Floors[0]
  }

  onSelectFloor() {
    this.SELECTEDFLOOR = this.getFloorByNumber(this.SelectedFloor)
  }

  closeDialog() {
    this.dialogRef.close()
  }

  async goAddRoom() {
    if (this.SELECTEDBUILDING == null || this.SELECTEDBUILDING == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Building", theMessage: "Please Select Building"}})
    }
    else if (this.SELECTEDFLOOR == null || this.SELECTEDFLOOR == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Floor", theMessage: "Please Select Floor"}})
    }
    else if (this.newRoomNumber == null || this.newRoomNumber == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter RoomNumber", theMessage: "Please Enter RoomNumber"}})
    }
    else {
      let loading = this.dialog.open(LoadingDialogComponent)
      let params = new FormData()
      params.append("building_id",this.SELECTEDBUILDING.id.toString())
      params.append("floor_id", this.SELECTEDFLOOR.id.toString())
      params.append("room_number", this.newRoomNumber)
      params.append("my_token", AppComponent.MyToken)
      let url = AppComponent.apiUrlRoomsManagement + "addOneRoom"
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        loading.close()
        if (result.result == "success") {
          let d = this.dialog.open(UserDialogComponent, { data: { title: "Done", theMessage: "room added successfuly"}})
          let room:ROOMCLASS = result.insertedRow
          d.afterClosed().subscribe(()=>{
            this.dialogRef.close(room)
          })
        }
        else {
          if (typeof result.error == "object") {
            this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "room add failed "+result.error}})
          }
          else {
            this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "room add failed "+result.error}})
          }
        }
      },error:(e)=>{
        loading.close()
        this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "room add failed "+e}})
      }})
    }
  }

  setLanguage() {
    let q = document.getElementById('addRoom')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 120) : null 
    let w = document.getElementById('selectBuilding')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 121) : null
    let e = document.getElementById('selectFloor')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 122) : null
    let r = document.getElementById('enterNewRoomNumber')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 123) : null
    let u = document.getElementById('selectRoomType')
    u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 124) : null
    let t = document.getElementById('cancel') 
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let y = document.getElementById('add')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 84) : null
  }

  getBuildingByName(name:string) {
    for (let i=0;i<AppComponent.Buildings.length;i++) {
      if (AppComponent.Buildings[i].buildingName == name) {
        return AppComponent.Buildings[i]
      }
    }
    return null
  }

  getFloorByNumber(number:number|null) {
    for (let i=0;i<AppComponent.Floors.length;i++) {
      if (AppComponent.Floors[i].building_id == this.SELECTEDBUILDING?.id && AppComponent.Floors[i].floorNumber == number) {
         return AppComponent.Floors[i]
      }
    }
    return null
  }
}
