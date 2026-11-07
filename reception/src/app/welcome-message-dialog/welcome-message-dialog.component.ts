import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { FormBuilder } from '@angular/forms';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import { Texts } from '../texts'

@Component({
  selector: 'app-welcome-message-dialog',
  templateUrl: './welcome-message-dialog.component.html',
  styleUrls: ['./welcome-message-dialog.component.css']
})
export class WelcomeMessageDialogComponent implements OnInit {

  NewWelcomeMessage:any
  CurrentWelcomeMessage
  DarkColor
  MyTexts: Texts

  constructor
    (
      private client: HttpClient,
      private fb: FormBuilder,
      private dialogRef: MatDialogRef<WelcomeMessageDialogComponent>,
      private dialog: MatDialog,
      @Inject(MAT_DIALOG_DATA) data:any
    ) {
    this.CurrentWelcomeMessage = data;
    this.DarkColor = AppComponent.DarkColor
    this.MyTexts = new Texts()
  }

  ngOnInit() {
    this.setLanguage()
  }

  closeDialog() {
    this.dialogRef.close()
  }

  async setWelcomeMessage() {
    if (this.NewWelcomeMessage == null || this.NewWelcomeMessage == undefined) { 
      this.dialog.open(UserDialogComponent, { data: { title: 'Empty Entry', theMessage: 'Please Enter New Message' } })
      return
    }
    let url = AppComponent.apiUrlReservation + "setWelcomeMessage"
    let params = new FormData()
    params.append("message", this.NewWelcomeMessage)
    params.append("my_token", AppComponent.MyToken)
    let loading = this.dialog.open(LoadingDialogComponent)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        let d = this.dialog.open(UserDialogComponent, { data: { title: 'Message Set ', theMessage: 'Welcome Message Set Successfully '}})
        d.afterClosed().subscribe(()=>{
          this.dialogRef.close(this.NewWelcomeMessage)
        })
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: 'Error ', theMessage: 'Message Set Failed '+result.error}})
      }
    },error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent, { data: { title: 'Error ', theMessage: 'Message Set Failed '+e}})
    }})
    
  }

  setLanguage() {
    let q = document.getElementById('setWelcomeMessage')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 3) : null
    let w = document.getElementById('currentWelcomeMessage')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 63) : null
    let e = document.getElementById('enterNewWelcomeMessage')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 64) : null
    let r = document.getElementById('cancel')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let t = document.getElementById('set')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 62) : null
    let ef = document.getElementById('forGuestName')
    ef != null ? ef.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 65) : null
  }

}
