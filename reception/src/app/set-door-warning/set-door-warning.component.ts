import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { FormBuilder } from '@angular/forms';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-set-door-warning',
  templateUrl: './set-door-warning.component.html',
  styleUrls: ['./set-door-warning.component.css']
})
export class SetDoorWarningComponent implements OnInit {
  NewInterval:any
  CurrentInterval
  DarkColor
  MyText: Texts

  constructor
    (
      private client: HttpClient,
      private fb: FormBuilder,
      private dialogRef: MatDialogRef<SetDoorWarningComponent>,
      private dialog: MatDialog,
      @Inject(MAT_DIALOG_DATA) data:any
    ) {
    this.CurrentInterval = data;
    this.DarkColor = AppComponent.DarkColor
    this.MyText = new Texts()
  }

  ngOnInit() {
    this.setLanguage()
  }

  closeDialog() {
    this.dialogRef.close()
  }

  async modifyDoorWarningInterval() {
    if (this.NewInterval == null || this.NewInterval == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: 'Empty Entry', theMessage: 'Please Enter New Interval' } })
      return
    }
    let url = AppComponent.apiUrlReservation + "setDoorsWarningInterval"
    let params = new FormData()
    params.append("door_interval", this.NewInterval)
    params.append("my_token", AppComponent.MyToken)
    let loading = this.dialog.open(LoadingDialogComponent)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        this.CurrentInterval = this.NewInterval
        let d = this.dialog.open(UserDialogComponent, { data: { title: 'Door Warning Set ', theMessage: 'Door Warning Interval Set Successfully'}})
        d.afterClosed().subscribe(()=>{
          this.dialogRef.close(this.NewInterval)
        })
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: 'Error ', theMessage: 'Tempreture Set Failed ' + result.error}})
      }
    },error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent, { data: { title: 'Error ', theMessage: 'Tempreture Set Failed ' + e}})
    }})
  }

  setLanguage() {
    let q = document.getElementById('setDoorWarningIntervalTitle')
    q != null ? q.innerHTML = this.MyText.getText(localStorage.getItem('Language'), 2) : null
    let w = document.getElementById('currentDoorWarningInterval')
    w != null ? w.innerHTML = this.MyText.getText(localStorage.getItem('Language'), 58) : null
    let e = document.getElementById('minutes')
    e != null ? e.innerHTML = this.MyText.getText(localStorage.getItem('Language'), 59) : null
    let r = document.getElementById('cancel')
    r != null ? r.innerHTML = this.MyText.getText(localStorage.getItem('Language'), 61) : null
    let t = document.getElementById('set')
    t != null ? t.innerHTML = this.MyText.getText(localStorage.getItem('Language'), 62) : null
    let v = document.getElementById('enterNewIntervalInMinutes')
    v != null ? v.innerHTML = this.MyText.getText(localStorage.getItem('Language'), 60) : null
  }

}
