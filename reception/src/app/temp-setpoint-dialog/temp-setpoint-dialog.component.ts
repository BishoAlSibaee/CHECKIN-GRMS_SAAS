import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { FormBuilder } from '@angular/forms';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import { Texts } from '../texts'
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';

@Component({
  selector: 'app-temp-setpoint-dialog',
  templateUrl: './temp-setpoint-dialog.component.html',
  styleUrls: ['./temp-setpoint-dialog.component.css']
})
export class TempSetpointDialogComponent implements OnInit {
  CurrentSetPoint;
  NewTemp:any
  MyTexts: Texts
  DarkColor:string

  constructor
    (
      private client: HttpClient,
      private fb: FormBuilder,
      private dialogRef: MatDialogRef<TempSetpointDialogComponent>,
      private dialog: MatDialog,
      @Inject(MAT_DIALOG_DATA) data:any
    ) {
    this.CurrentSetPoint = data;
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
  }

  closeDialog() {
    this.dialogRef.close()
  }

  async modifySetpointTemp() {
    if (this.NewTemp == null || this.NewTemp == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: '', theMessage: 'enter new interval' } })
      return
    }
    let url = AppComponent.apiUrlReservation + "setTemperatureSetPoint"
    let params = new FormData()
    params.append("new_temp", this.NewTemp)
    params.append("my_token", AppComponent.MyToken)
    let loading = this.dialog.open(LoadingDialogComponent)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        this.CurrentSetPoint = this.NewTemp
        let d = this.dialog.open(UserDialogComponent, { data: { title: 'Temreture Set', theMessage: 'Tempreture Set Successfully'}})
        d.afterClosed().subscribe(()=>{
          this.dialogRef.close(this.NewTemp)
        })
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: 'Error ', theMessage: 'Tempreture Set Failed \n' + result.error} })
      }
    },error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent, { data: { title: 'Error ', theMessage: 'Tempreture Set Failed \n' + e} })
    }})
    
  }

  setLanguage() {
    let q = document.getElementById('temperatureSetPoint')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 69) : null
    let w = document.getElementById('currentSetpointTemperature')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 70) : null
    let e = document.getElementById('enterNewSetpointTemperature')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 71) : null
    let r = document.getElementById('cancel')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let t = document.getElementById('set')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 62) : null
  }

}
