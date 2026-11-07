import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { FormBuilder } from '@angular/forms';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import { Texts } from '../texts'

@Component({
  selector: 'app-set-checkout-mode-duration',
  templateUrl: './set-checkout-mode-duration.component.html',
  styleUrls: ['./set-checkout-mode-duration.component.css']
})
export class SetCheckoutModeDurationComponent implements OnInit {

  CurrentDuration
  NewDuration:any
  DarkColor
  MyTexts: Texts

  constructor
    (
      private client: HttpClient,
      private fb: FormBuilder,
      private dialogRef: MatDialogRef<SetCheckoutModeDurationComponent>,
      private dialog: MatDialog,
      @Inject(MAT_DIALOG_DATA) data:any
    ) {
    this.CurrentDuration = data;
    this.DarkColor = AppComponent.DarkColor
    this.MyTexts = new Texts()
  }

  ngOnInit() {
    this.setLanguage()
  }

  closeDialog() {
    this.dialogRef.close()
  }

  async SetDuration() {
    if (this.NewDuration == null || this.NewDuration == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: 'Empty Entry', theMessage: 'Please Enter New Duration' } })
      return
    }
    let url = AppComponent.apiUrlReservation + "setCheckoutModeDuration"
    let params = new FormData()
    params.append("duration", this.NewDuration)
    params.append("my_token", AppComponent.MyToken)
    let loading = this.dialog.open(LoadingDialogComponent)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        let d = this.dialog.open(UserDialogComponent, { data: { title: 'Duration Set ', theMessage: 'Duration Set Successfully'}})
        d.afterClosed().subscribe(()=>{
          this.dialogRef.close(this.NewDuration)
        })
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: 'Error ', theMessage: 'Duration Set Failed '+result.error}})
      }
    },error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent, { data: { title: 'Error ', theMessage: 'Duration Set Failed '+e}})
    }})
    
  }

  setLanguage() {
    let q = document.getElementById('setCheckout')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 75) : null
    let w = document.getElementById('currentCheckoutModeDuration')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 76) : null
    let e = document.getElementById('minutes')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 59) : null
    let r = document.getElementById('cancel')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let t = document.getElementById('set')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 62) : null
    let v = document.getElementById('enterNewDurationInMinutes')
    v != null ? v.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 74) : null
  }

}
