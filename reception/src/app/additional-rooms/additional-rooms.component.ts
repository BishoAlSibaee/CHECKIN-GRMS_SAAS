import { DatePipe } from '@angular/common';
import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { BUILDING } from '../BUILDING';
import { FLOOR } from '../FLOOR';
import { ROOMCLASS } from '../ROOMCLASS';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-additional-rooms',
  templateUrl: './additional-rooms.component.html',
  styleUrls: ['./additional-rooms.component.css']
})
export class AdditionalRoomsComponent implements OnInit {
  Buildings:BUILDING[]
  Building:BUILDING|any
  OfficialRoom;
  Floors : FLOOR[] = []
  Floor : FLOOR|any
  Rooms : ROOMCLASS[] = [];
  SelectedRooms: any[] = [];
  SelectedRoomsText;
  SelectedRoomsIds : any
  MyTexts: Texts
  DarkColor:string

  constructor
    (
      private dialogRef: MatDialogRef<AdditionalRoomsComponent>,
      private client: HttpClient,
      private router: Router,
      private dialog: MatDialog,
      public db: AngularFireDatabase,
      @Inject(MAT_DIALOG_DATA) public data : any
    ) {
    this.Buildings = AppComponent.Buildings;
    this.SelectedRoomsText = " ";
    this.OfficialRoom = data;
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
  }

  onSelectBuilding() {
    let F = [];
    for (let i = 0; i < AppComponent.Floors.length; i++) {
      if (AppComponent.Floors[i].building_id == this.Building.id) {
        F.push(AppComponent.Floors[i])
        this.Floors = F
      }
    }
    if (this.Floors.length > 0) {
      this.Floor = this.Floors[0]
      this.onSelectFloor()
    }
  }

  onSelectFloor() {
    this.Rooms = []
    for (let i = 0; i < AppComponent.Rooms.length; i++) {
      for (let j = 0; j < AppComponent.Rooms[i].length; j++) {
        if (AppComponent.Rooms[i][j].floor_id == this.Floor.id && AppComponent.Rooms[i][j].building_id == this.Building.id) {
          let x = AppComponent.Rooms[i][j]
          this.Rooms.push(x);
        }
      }
    }
  }

  closeDialog() {
    this.dialogRef.close();
  }

  selectRoom(i : number, room : ROOMCLASS) {
    if (this.OfficialRoom.RoomNumber == room.RoomNumber) {
      this.dialog.open(UserDialogComponent, { data: { title: "Room " + room.RoomNumber + "Couldn't Add", theMessage: "Room " + room.RoomNumber + " is the Main Room " } });
    }
    else {
      let found = false;
      if (room.roomStatus == 1) {
        for (let j = 0; j < this.SelectedRooms.length; j++) {
          if (this.SelectedRooms[j].RoomNumber == this.Rooms[i].RoomNumber) {
            this.SelectedRooms.splice(j, 1);
            found = true;
          }
        }
        if (!found) {
          this.SelectedRooms.push(this.Rooms[i]);
        }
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
      else {
        this.dialog.open(UserDialogComponent, { data: { title: "Room Not Vacant", theMessage: "Room " + room.RoomNumber + " is Not Vacant Or Not Ready" } });
      }
    }


  }

  deleteRoom(i : number) {
    this.SelectedRooms.splice(i, 1);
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

  addRooms() {
    this.dialogRef.close(this.SelectedRooms)
  }

  setLanguage() {
    let q = document.getElementById('addRooms')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 135) : null
    let w = document.getElementById('selectBuilding')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 121) : null
    let e = document.getElementById('selectFloor')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 122) : null
    let r = document.getElementById('selectedRooms')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 129) : null
    let t = document.getElementById('can')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let y = document.getElementById('ad')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 84) : null 
  }

}
