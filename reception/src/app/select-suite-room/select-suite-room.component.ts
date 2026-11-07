import { HttpClient, HttpHeaders } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { FormBuilder } from '@angular/forms';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Reservation } from '../Reservation';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import { ROOMCLASS } from '../ROOMCLASS';
import { SUITECLASS } from '../SUITECLASS';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import { MessagesText } from '../MessagesText';

@Component({
  selector: 'app-select-suite-room',
  templateUrl: './select-suite-room.component.html',
  styleUrls: ['./select-suite-room.component.css']
})
export class SelectSuiteRoomComponent implements OnInit {
  Suite
  SuiteReservation = new Reservation(0,0,0,0,0,0,"","","",0,"",0,0,0,"","","",0,0,"",0)
  d:any
  Rooms: any[] = []
  messageToSuite:any
  MyTexts: Texts
  DarkColor:string

  constructor
    (
      private client: HttpClient,
      private fb: FormBuilder,
      private dialogRef: MatDialogRef<SelectSuiteRoomComponent>,
      private dialog: MatDialog,
      public db: AngularFireDatabase,
      @Inject(MAT_DIALOG_DATA) data:any
    ) {
      this.DarkColor = AppComponent.DarkColor
    this.MyTexts = new Texts()
    this.Suite = data
  }

  ngOnInit() {
    this.setLanguage()
    this.getSuiteRooms()
  }

  async getRoomReservation(suite:SUITECLASS,room:ROOMCLASS) {
    let url = AppComponent.apiUrlReservation + "getSuiteReservation"
    let params = new FormData()
    params.append("suite_number", suite.SuiteNumber.toString())
    params.append("reservation_id", room.ReservationNumber)
    let res = await AppComponent.httpCaler.post<any>(url,params).toPromise()
    if (res.result == "success") {
      this.SuiteReservation = res.reservation
    }
    else {
      this.dialog.open(UserDialogComponent, { data: { title: 'Error', theMessage: 'error getting suite reservation ' + res.error } })
    }
  }

  getSuiteRooms() {
    let index = 0
    for (let i = 0; i < AppComponent.Rooms.length; i++) {
      for (let j = 0; j < AppComponent.Rooms[i].length; j++) {
        if (AppComponent.Rooms[i][j].SuiteId == this.Suite.id) {
          this.Rooms[index] = AppComponent.Rooms[i][j]
          index++
        }
      }
    }
    if (this.Rooms.length > 0) {
      this.getRoomReservation(this.Suite,this.Rooms[0])
    }
    else {
      this.dialog.open(UserDialogComponent, { data: { title: 'Error', theMessage: 'no rooms for this suite ' } })
    }
  }

  sendMessageToSuite(Suite:any) {
    let ids = ""
    for (let i = 0; i < this.Rooms.length; i++) {
      this.sendRoomMessage(this.Rooms[i])
    }
  }

  async sendRoomMessage(ROOM:ROOMCLASS) {
    let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/message")
    let ROOM_LOADING_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+ROOM.Building+"/F"+ROOM.Floor+"/R"+ROOM.RoomNumber+"/loading")
    if (ROOM.roomStatus == 1) {
      ROOM_MESSAGE_REF.set("Room " + ROOM.RoomNumber + " is Vacant")
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },(1000*5))
      return
    }
    if (ROOM.roomStatus == 3) {
      ROOM_MESSAGE_REF.set("Room " + ROOM.RoomNumber + " is Not Yet Ready")
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },(1000*5))
      return
    }
    if (ROOM.roomStatus == 4) {
      ROOM_MESSAGE_REF.set("Room " + ROOM.RoomNumber + " is Out Of Service")
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },(1000*5))
      return
    }
    if (this.messageToSuite == null || this.messageToSuite == undefined || this.messageToSuite == "") {
      ROOM_MESSAGE_REF.set("please enter the message")
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },(1000*5))
      return
    }
    ROOM_LOADING_REF.set(1)
    let formData = new FormData()
    formData.append("rooms_ids", ROOM.id.toString())
    formData.append("message",this.messageToSuite)
    formData.append("my_token", AppComponent.MyToken)
    let result = await AppComponent.httpCaler.post<any>(AppComponent.apiUrlReservation + "sendMessageToRooms", formData).toPromise()
    ROOM_LOADING_REF.set(0)
    if (result[ROOM.RoomNumber] == "success") {
      ROOM_MESSAGE_REF.set(MessagesText.getmessageRoomSuccess())
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },(1000*5))
    }
    else {
      ROOM_MESSAGE_REF.set(MessagesText.getmessageRoomFailed())
      setTimeout(()=>{
        ROOM_MESSAGE_REF.set("")
      },(1000*5))
    }
  }

  selectRoom(room:ROOMCLASS) {
    this.dialogRef.close(room)
  }

  closeDialog() {
    this.dialogRef.close()
  }

  setLanguage() {
    // document.getElementById('guestInfo').textContent = this.MyTexts.getText(localStorage.getItem('Language'), 36)
    // document.getElementById('cancel').textContent = this.MyTexts.getText(localStorage.getItem('Language'), 61)
    // document.getElementById('sendMessageToSuite').textContent = this.MyTexts.getText(localStorage.getItem('Language'), 208)
  }

}
