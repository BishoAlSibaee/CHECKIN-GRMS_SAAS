import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { FormBuilder, FormGroup } from '@angular/forms';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { BUILDING } from '../BUILDING';
import { FLOOR } from '../FLOOR';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-add-floor-rooms',
  templateUrl: './add-floor-rooms.component.html',
  styleUrls: ['./add-floor-rooms.component.css']
})
export class AddFloorRoomsComponent implements OnInit {
  form: FormGroup
  SelectedFloor:FLOOR
  roomsNumber:any
  start:any
  MyTexts: Texts
  DarkColor:string

  constructor
    (
      private client: HttpClient,
      private fb: FormBuilder,
      private dialogRef: MatDialogRef<AddFloorRoomsComponent>,
      private dialog: MatDialog,
      @Inject(MAT_DIALOG_DATA) public data : any
    ) {
    this.DarkColor = AppComponent.DarkColor
    this.SelectedFloor = data
    this.MyTexts = new Texts()
    this.form = this.fb.group([]);
    
  }

  ngOnInit() {
    this.setLanguage()
  }

  async addRooms() {
    if (this.roomsNumber == null || this.roomsNumber == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Number Of Rooms", theMessage: "Please Enter Number Of Rooms First" } })
      return
    }
    if (this.start == null || this.start == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter The First Room Number", theMessage: "Please Enter The First Room Number"}})
      return
    }
    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlRoomsManagement + "addfloorrooms"
    let params = new FormData()
    params.append("BuildingId",this.SelectedFloor.building_id.toString())
    params.append("FloorId",this.SelectedFloor.id.toString())
    params.append("Rooms",this.roomsNumber)
    params.append("start",this.start)
    params.append("my_token",AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        let d = this.dialog.open(UserDialogComponent, { data: { title: "Done", theMessage: "rooms added successfuly"}})
        d.afterClosed().subscribe(()=>{
          this.dialogRef.close(this.roomsNumber)
        })
      }
      else { 
        this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "room add failed "+result.error}})
      }
    },error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "room add failed "+e}})
    }})
    
  }

  closeDialog() {
    this.dialogRef.close()
  }

  setLanguage() {
    let q = document.getElementById('addFloor')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 217) : null 
    let w = document.getElementById('rooms')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 13) : null 
    let e = document.getElementById('enterRoomsNumber')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 86) : null 
    let r = document.getElementById('enterFirstRoomNumber')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 87) : null  
    let t = document.getElementById('cancel')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null 
    let y = document.getElementById('add')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 84) : null 
  }

}

