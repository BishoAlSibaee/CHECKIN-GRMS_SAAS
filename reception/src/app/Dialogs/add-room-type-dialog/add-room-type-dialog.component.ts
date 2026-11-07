
import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { FormBuilder, FormGroup } from '@angular/forms';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../../app.component';
import { LoadingDialogComponent } from '../loading-dialog/loading-dialog.component';
import { Texts } from '../../texts';
import { UserDialogComponent } from '../../user-dialog/user-dialog.component';

@Component({
  selector: 'app-add-room-type-dialog',
  templateUrl: './add-room-type-dialog.component.html',
  styleUrls: ['./add-room-type-dialog.component.css']
})
export class AddRoomTypeDialogComponent implements OnInit {
  form: FormGroup;
  roomType : any
  MyTexts: Texts

  constructor
    (
      private client: HttpClient,
      private fb: FormBuilder,
      private dialogRef: MatDialogRef<AddRoomTypeDialogComponent>,
      private dialog: MatDialog,
      @Inject(MAT_DIALOG_DATA) public data : any
    ) {
    this.MyTexts = new Texts()
    this.form = this.fb.group([]);
    this.setLanguage()
  }

  ngOnInit() {
  }
  closeDialog() {
    this.dialogRef.close();
  }

  // closes with 1 (added), 3 (the name exists) or 0 (failed): what the list of room types expects
  async addRoomType() {
    if (this.roomType == null || this.roomType == undefined || String(this.roomType).trim() == "") {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Room Type", theMessage: "Please Enter Room Type" } });
    }
    else {
      let dd = this.dialog.open(LoadingDialogComponent)
      let url = AppComponent.apiUrlRoomsManagement + "addRoomType"
      let params = new FormData()
      params.append("room_type", String(this.roomType).trim())
      params.append("my_token", AppComponent.MyToken)
      this.client.post<any>(url, params).subscribe({next:(result)=>{
        dd.close()
        if (result.result == "success") {
          this.dialogRef.close(1)
        }
        else {
          this.dialogRef.close(String(result.error).includes("already exists") ? 3 : 0)
        }
      },error:(e)=>{
        dd.close()
        this.dialogRef.close(0)
      }})
    }
  }

  setLanguage() {
    let q = document.getElementById('addRoomType')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 125) : null
    let w = document.getElementById('enterRoomType')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 126) : null
    let t = document.getElementById('cancel') 
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let y = document.getElementById('add')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 84) : null
  }

}
