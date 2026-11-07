import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import { Texts } from '../texts'
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { IntroComponent } from '../Components/intro/intro.component';

interface HTMLInputEvent extends Event {
  target: HTMLInputElement & EventTarget;
}

@Component({
  selector: 'app-modify-logo',
  templateUrl: './modify-logo.component.html',
  styleUrls: ['./modify-logo.component.css']
})

export class ModifyLogoComponent implements OnInit {
  selectedfile: File|null = null
  MyTexts: Texts
  DarkColor:string
  file:File|null = null

  constructor
    (
      private client: HttpClient,
      private ref: MatDialogRef<ModifyLogoComponent>,
      private dialog: MatDialog,
  ) {
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
  }

  onfileselected($event:any) {
    if ($event.target.files[0] != null ) {
      this.selectedfile = $event.target.files[0]
    }
  }

  closeDialog() {
    this.ref.close()
  }

  async update() {
    if (this.selectedfile == null || this.selectedfile == undefined) {
      let theMessage = "Please Select Image File"
      let title = "No Image ..";
      this.dialog.open(UserDialogComponent, { data: { title: title, theMessage: theMessage } })
      return
    }
    let url = AppComponent.apiUrlReservation + "setLogo"
    let params = new FormData()
    params.append("image", this.selectedfile)
    params.append("my_token", AppComponent.MyToken)
    let loading = this.dialog.open(LoadingDialogComponent)
    let result = await this.client.post<any>(url,params).toPromise()
    loading.close()
    if (result.result == "success") {
      IntroComponent.getLogo()
      let d = this.dialog.open(UserDialogComponent, { data: { title: "Logo Chenged", theMessage: "logo changed successfully"}})
      d.afterClosed().subscribe(()=>{
        this.ref.close(result.logo)
      })
    }
    else {
      this.dialog.open(UserDialogComponent, { data: { title: 'change logo failed', theMessage: result.error}});
    }
  }

  setLanguage() {

    let q = document.getElementById('updateLogo')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 66) : null
    let w = document.getElementById('selectLogo')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 67) : null
    let a = document.getElementById('logoSize')
    a != null ? a.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 68) : null
    let s = document.getElementById('cancel')
    s != null ? s.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null 
    let d = document.getElementById('set')
    d != null ? d.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 62):null
  }
}
