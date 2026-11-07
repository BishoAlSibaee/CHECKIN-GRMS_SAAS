import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import { MatDialog, MatDialogConfig } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AddRoomComponent } from '../add-room/add-room.component';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { MainPageComponent } from '../Pages/main-page/main-page.component';
import { RoomDialogComponent } from '../room-dialog/room-dialog.component';
import { ROOMCLASS } from '../ROOMCLASS';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-rooms',
  templateUrl: './rooms.component.html',
  styleUrls: ['./rooms.component.css']
})
export class RoomsComponent implements OnInit {
  Buildings: any[] = []
  Floors: any[] = []
  RoomssList: any[][] = []
  Rooms: any[][] = []
  FireBaseRoom:any
  MyTexts: Texts
  DarkColor

  constructor
    (
      private main: MainPageComponent,
      private router: Router,
      private dialog: MatDialog,
      private client: HttpClient,
      public db: AngularFireDatabase,
  ) {
    this.DarkColor = AppComponent.DarkColor
    this.MyTexts = new Texts()
    this.Buildings = AppComponent.Buildings
    this.Floors = AppComponent.Floors
    this.RoomssList = AppComponent.RoomssList
    this.Rooms = AppComponent.Rooms
  }


  ngOnInit() {
    this.setLanguage()
  }

  goback() {
    this.router.navigate(["mainPage"])
  }

  openRoomDialog(Room:ROOMCLASS) {
    var confeg = new MatDialogConfig();
    confeg.data = Room
    confeg.autoFocus = true
    confeg.disableClose = true
    confeg.closeOnNavigation = true
    confeg.width = '40%'
    let d = this.dialog.open(RoomDialogComponent, confeg)
    d.afterClosed().subscribe(data => {
      localStorage.setItem("RoomsChanged", "1")
      if (data.op == "delete") {
        for (let i=0;i<this.Rooms.length;i++) {
          for (let j =0;j<this.Rooms[i].length;j++) {
            if (this.Rooms[i][j].id == data.room.id) {
              this.Rooms[i].splice(j,1)
            }
          }
        }
      }
      else if (data.op == "modify") {
        Room = data.room
      }
    })
  }

  addRoom() {
    let d = this.dialog.open(AddRoomComponent,{
      width:'40%'
    })
    d.afterClosed().subscribe(data =>{
      if (data != null) {
        localStorage.setItem("RoomsChanged", "1")
        for (let i=0;i<this.Rooms.length;i++) {
          if (this.Rooms[i][0].Building == data.Building && this.Rooms[i][0].Floor == data.Floor) {
            this.Rooms[i].push(data)
          }
        }
      }
    });
  }

  setLanguage() {
    let q = document.getElementById('rooms')
    q != null ? q.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 13) : null
    let w = document.getElementById('addRoom')
    w != null ? w.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 120) : null
    let e = document.getElementById('allRooms')
    e != null ? e.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 198) : null
  }

}
