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
  selector: 'app-add-suite',
  templateUrl: './add-suite.component.html',
  styleUrls: ['./add-suite.component.css']
})
export class AddSuiteComponent implements OnInit {
  Buildings
  Floors:any[]=[]
  Rooms : ROOMCLASS[]=[];
  MyTexts: Texts
  Building:any
  BUILDING:any|BUILDING
  FLOOR:any|FLOOR
  Floor:any
  newSuiteNumber : any
  SelectedRooms: any[] = [];
  SelectedRoomsText
  SelectedRoomsIds:any
  DarkColor:string

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private dialogRef: MatDialogRef<AddSuiteComponent>,
  ) {
    this.Buildings = AppComponent.Buildings;
    this.SelectedRoomsText = " ";
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
  }
 
  ngOnInit() {
    this.setLanguage()
  }

  onSelectBuilding() {
    for (let i = 0; i < AppComponent.Buildings.length; i++) {
      if (AppComponent.Buildings[i].buildingName == this.Building) {
        this.BUILDING = AppComponent.Buildings[i]
        break
      }
    }
    for (let i = 0; i < AppComponent.Floors.length; i++) {
      if (AppComponent.Floors[i].building_id == this.BUILDING.id) {
        this.Floors.push(AppComponent.Floors[i])
      }
    }
    if (this.Floors.length > 0) {
      this.FLOOR = this.Floors[0]
      this.onSelectFloor()
    }
  }

  onSelectFloor() {
    this.Rooms = []
    for (let i = 0; i < this.Floors.length; i++) {
      if (this.Floors[i].floorNumber == this.Floor) {
        this.FLOOR = this.Floors[i]
      }
    }
    for (let i = 0; i < AppComponent.Rooms.length; i++) {
      for (let j = 0; j < AppComponent.Rooms[i].length; j++) {
        if (AppComponent.Rooms[i][j].floor_id == this.FLOOR.id && AppComponent.Rooms[i][j].building_id == this.BUILDING.id) {
          let x = AppComponent.Rooms[i][j]
          this.Rooms.push(x)
        }
      }
    }
  }

  closeDialog() {
    this.dialogRef.close()
  }

  selectRoom(room:ROOMCLASS) {
    let found = false;
    for (let j = 0; j < this.SelectedRooms.length; j++) {
      if (this.SelectedRooms[j].RoomNumber == room.RoomNumber) {
        this.SelectedRooms.splice(j, 1)
        found = true
      }
    }
    if (!found) {
      this.SelectedRooms.push(room)
    }
    this.SelectedRoomsText = ""
    this.SelectedRoomsIds = ""
    for (let j = 0; j < this.SelectedRooms.length; j++) {
      this.SelectedRoomsText += this.SelectedRooms[j].RoomNumber;
      this.SelectedRoomsIds += this.SelectedRooms[j].id;
      if ((j + 1) != this.SelectedRooms.length) {
        this.SelectedRoomsIds += "-";
        this.SelectedRoomsText += "-";
      }
    }
  }

  deleteRoom(i:number) {
    this.SelectedRooms.splice(i, 1)
    this.SelectedRoomsText = "";
    this.SelectedRoomsIds = "";
    for (let j = 0; j < this.SelectedRooms.length; j++) {
      this.SelectedRoomsText += this.SelectedRooms[j].RoomNumber;
      this.SelectedRoomsIds += this.SelectedRooms[j].id;
      if ((j + 1) != this.SelectedRooms.length) {
        this.SelectedRoomsIds += "-";
        this.SelectedRoomsText += "-";
      }
    }
  }

  async goAddSuite() {
    if (this.BUILDING == null || this.BUILDING == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Building", theMessage: "Please Select Building" } })
    }
    else if (this.FLOOR == null || this.FLOOR == undefined || this.Floor == " ") {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Floor", theMessage: "Please Select Floor" } })
    }
    else if (this.newSuiteNumber == null || this.newSuiteNumber == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Suite Number", theMessage: "Please Enter Suite Number" } })
    }
    else if (this.SelectedRooms.length < 1) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Rooms", theMessage: "Please Select Rooms" } })
    }
    else {
      let url = AppComponent.apiUrlRoomsManagement + "addSuite"
      let loading = this.dialog.open(LoadingDialogComponent)
      let params = new FormData()
      params.append("suite_number",this.newSuiteNumber)
      params.append("building_id",this.BUILDING.id)
      params.append("floor_id",this.FLOOR.id)
      params.append("room_ids",this.SelectedRoomsIds)
      params.append("my_token",AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next: (result) => {
        loading.close()
        if (result.result == "success") {
          let d = this.dialog.open(UserDialogComponent, { data: { title: "Suite Added", theMessage: "Suite Added Successfully"}})
          d.afterClosed().subscribe(()=>{
            this.dialogRef.close("1")
          })
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: "Suite Add Failed", theMessage: "Suite Add Failed "+result.error}})
        }
      },error: (e) =>{
        loading.close()
        this.dialog.open(UserDialogComponent, { data: { title: "Suite Add Failed", theMessage: "Suite Add Failed "+e}})
        }
      })
      
    }
  }

  setLanguage() {
    let q = document.getElementById('addSuite')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 127) : null
    let w = document.getElementById('selectBuilding')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 121) : null
    let e = document.getElementById('selectFloor')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 122) : null
    let r = document.getElementById('enterSuiteNumber')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 128) : null
    let t = document.getElementById('cancel')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let y = document.getElementById('add')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 84) : null
    let u = document.getElementById('selectedRooms')
    u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 129) : null
  }

}
