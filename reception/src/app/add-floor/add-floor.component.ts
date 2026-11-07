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
  selector: 'app-add-floor',
  templateUrl: './add-floor.component.html',
  styleUrls: ['./add-floor.component.css']
})
export class AddFloorComponent implements OnInit {
  form: FormGroup;
  floorNumber : any
  rooms : any 
  start : any
  DarkColor:string
  MyTexts: Texts
  BUILDING:BUILDING
  buildind:string

  constructor
    (
      private client: HttpClient,
      private fb: FormBuilder,
      private dialogRef: MatDialogRef<AddFloorComponent>,
      private dialog: MatDialog,
      @Inject(MAT_DIALOG_DATA) public data : any
    ) {
      this.DarkColor = AppComponent.DarkColor
    this.BUILDING = data
    this.buildind = this.BUILDING.buildingName + " "+ this.BUILDING.buildingNo
    this.MyTexts = new Texts()
    this.form = this.fb.group([])
  }

  ngOnInit() {
    this.setLanguage()
  }

  closeDialog() {
    this.dialogRef.close()
  }

  async addFloor() {
    if (this.floorNumber == null || this.floorNumber == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Floor Number", theMessage: "Please Enter Floor Number First"}})
      return
    }
    if (this.rooms == null || this.rooms == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Number Of Rooms", theMessage: "Please Enter Number Of Rooms First"}})
      return
    }
    if (this.start == null || this.start == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter The First Room Number", theMessage: "Please Enter The First Room Number"}})
      return
    }
    let loading = this.dialog.open(LoadingDialogComponent)
    let params = new FormData()
    params.append("start", this.start)
    params.append("building_id", this.BUILDING.id.toString())
    params.append("floor_number", this.floorNumber)
    params.append("rooms", this.rooms)
    params.append("my_token", AppComponent.MyToken)
    let url = AppComponent.apiUrlRoomsManagement + "addonefloor"
    let result = await this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        let d = this.dialog.open(UserDialogComponent, { data: { title: "Done", theMessage: "floor added successfuly"}})
        let floor:FLOOR = result.insertedRow
        d.afterClosed().subscribe(()=>{
          this.dialogRef.close(floor)
        })
      }
      else {
        if (typeof result.error == "object") {
          this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "floor add failed "+result.error}})
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "floor add failed "+result.error}})
        }
    }},error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "floor add failed "+e.error.message}})
    }})
  }

  setLanguage() {
    let q = document.getElementById('addFloor')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 85) : null 
    let w = document.getElementById('enterFloorNumber') 
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 83) : null 
    let e = document.getElementById('enterRoomsNumber')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 86) : null
    let r = document.getElementById('enterFirstRoomNumber')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 87) : null
    let t = document.getElementById('cancel')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null 
    let y = document.getElementById('add')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 85) : null 
  }

}
