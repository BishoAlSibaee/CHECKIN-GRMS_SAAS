import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { FormBuilder, FormGroup } from '@angular/forms';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-modify-room-type-dialog',
  templateUrl: './modify-room-type-dialog.component.html',
  styleUrls: ['./modify-room-type-dialog.component.css']
})
export class ModifyRoomTypeDialogComponent implements OnInit {

  form: FormGroup|null
  roomType:any
  data;
  MyTexts: Texts

  constructor(
    private client: HttpClient,
    private fb: FormBuilder,
    private dialogRef: MatDialogRef<ModifyRoomTypeDialogComponent>,
    private dialog: MatDialog,
    @Inject(MAT_DIALOG_DATA) data:any
  ) {
    this.data = data;
    this.MyTexts = new Texts()
    this.form = null
  }

  ngOnInit() {
    this.setLanguage()
    this.form = this.fb.group([]);
  }

  closeDialog() {
    this.dialogRef.close();
  }

  // closes with 1 (modified), 3 (the name exists) or 0 (failed): what the list of room types expects
  async modifyRoomType() {
    if (this.roomType == null || this.roomType == undefined || String(this.roomType).trim() == "") {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Room Type", theMessage: "Please Enter Room Type" } });
    }
    else {
      let url = AppComponent.apiUrlRoomsManagement + "modifyRoomType"
      let params = new FormData()
      params.append("room_type_id", String(this.data))
      params.append("room_type", String(this.roomType).trim())
      params.append("my_token", AppComponent.MyToken)
      try {
        let result: any = await this.client.post<any>(url, params).toPromise()
        if (result.result == "success") {
          this.dialogRef.close(1)
        }
        else {
          this.dialogRef.close(String(result.error).includes("already exists") ? 3 : 0)
        }
      } catch (e) {
        this.dialogRef.close(0)
      }
    }
  }

  setLanguage() {
  }

}
