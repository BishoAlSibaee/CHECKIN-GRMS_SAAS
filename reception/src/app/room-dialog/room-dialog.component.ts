import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import { FormGroup } from '@angular/forms';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { ConfermationDialogComponent } from '../Dialogs/confermation-dialog/confermation-dialog.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { ROOMTYPE } from '../ROOMTYPE';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-room-dialog',
  templateUrl: './room-dialog.component.html',
  styleUrls: ['./room-dialog.component.css']
})
export class RoomDialogComponent implements OnInit {
  RoomTypes:ROOMTYPE[]=[]
  form: FormGroup|null=null
  FireBaseRoom: any
  newRoomNumber:any
  newRoomType:any
  DarkColor:string
  Room

  constructor
  (
    private client: HttpClient,
    private dialog: MatDialog,
    private dialogRef: MatDialogRef<RoomDialogComponent>,
    public db: AngularFireDatabase,
    @Inject(MAT_DIALOG_DATA) data:any
  ) {
    this.RoomTypes = AppComponent.RoomTypes
    this.Room = data
    this.DarkColor = AppComponent.DarkColor
  }
  ngOnInit() {
  }

  closeDialog() {
    this.dialogRef.close()
  }

  async goAModifyRoom() {
    if (this.newRoomNumber == null || this.newRoomNumber == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Write New Data", theMessage: "Please Write New Room Number Or Select New Room Type" } })
      return
    }
    let url = AppComponent.apiUrlRoomsManagement + "modifyRoom"
    let loading = this.dialog.open(LoadingDialogComponent)
    let params = new FormData()
    params.append("room_id", this.Room.id)
    params.append("room_number",this.newRoomNumber)
    if (this.newRoomType != null && this.newRoomType != undefined) {
      params.append("room_type",this.newRoomType)
    }
    params.append("my_token",AppComponent.MyToken)
    let result = await this.client.post<any>(url,params).toPromise()
    loading.close()
    if (result.result == "success") {
      let dd = this.dialog.open(UserDialogComponent, { data: { title: "Modified", theMessage: "Room Modified Successfully" } })
      dd.afterClosed().subscribe(data => {
        this.Room.RoomNumber = this.newRoomNumber
        if (this.newRoomType != null && this.newRoomType != undefined) {
          this.Room.RoomType = this.newRoomType
        }
         this.dialogRef.close({"op":"modify","room":this.Room})
      })
    }
    else {
      if (typeof result.error == "object") {
        this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "Room Modify Failed "+result.error } })
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "Room Modify Failed "+result.error } })
      }
      
    }
  }

  async goDeleteRoom() {
    let d = this.dialog.open(ConfermationDialogComponent)
    d.afterClosed().subscribe(async (data)=>{
      if (data == 1) {
        let loading = this.dialog.open(LoadingDialogComponent)
        let url = AppComponent.apiUrlRoomsManagement + "deleteroom"
        let params = new FormData()
        params.append("room_id",this.Room.id)
        params.append("my_token",AppComponent.MyToken)
        let result = await this.client.post<any>(url,params).toPromise()
        loading.close()
        if (result.result == "success") {
          let ddd = this.dialog.open(UserDialogComponent, { data: { title: "Room Deleted", theMessage: "Room Deleted Successfully"}})
          ddd.afterClosed().subscribe(()=>{
            this.dialogRef.close({"op":"delete","room":this.Room})
          })
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "Room Delete Failed"}})
        }
      }
    })
  }

}
