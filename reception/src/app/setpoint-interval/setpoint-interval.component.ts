import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { FormBuilder } from '@angular/forms';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-setpoint-interval',
  templateUrl: './setpoint-interval.component.html',
  styleUrls: ['./setpoint-interval.component.css']
})
export class SetpointIntervalComponent implements OnInit {

  NewInterval:any
  CurrentInterval
  MyTexts: Texts
  DarkColor:string

  constructor
    (
      private client: HttpClient,
      private fb: FormBuilder,
      private dialogRef: MatDialogRef<SetpointIntervalComponent>,
      private dialog: MatDialog,
      @Inject(MAT_DIALOG_DATA) data:any
    ) {
    this.CurrentInterval = data;
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguages()
  }

  closeDialog() {
    this.dialogRef.close()
  }

  async modifySetpointInterval() {
    if (this.NewInterval == null && this.NewInterval == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: '', theMessage: 'enter new interval' } })
      return
    }
    let url = AppComponent.apiUrlReservation + "setSetPointInterval"
    let params = new FormData()
    params.append("setpoint_interval",this.NewInterval)
    params.append("my_token",AppComponent.MyToken)
    let loading = this.dialog.open(LoadingDialogComponent)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        this.CurrentInterval = this.NewInterval
        let d = this.dialog.open(UserDialogComponent, { data: { title: 'Temreture Set ', theMessage:'Tempreture Set Successfully'}})
        d.afterClosed().subscribe(()=>{
          this.dialogRef.close(this.NewInterval)
        })
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: 'Error ', theMessage:'Tempreture Set Failed \n'+result.error}})
      }
    },error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent, { data: { title: 'Error ', theMessage:'Tempreture Set Failed \n'+e}})
    }})
    
  }

  setLanguages() {
    let q = document.getElementById('setSetpointInterval0')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 77) : null
    let w = document.getElementById('currentSetpointInterval')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 78) : null
    let e = document.getElementById('enterNewInterval')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 79) : null
    let r = document.getElementById('minutes')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 59) : null
    let y = document.getElementById('cancel')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let t = document.getElementById('set')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 62) : null
  }

}
