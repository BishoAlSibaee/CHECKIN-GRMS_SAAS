import { Component, Inject } from '@angular/core';
import { AppComponent } from '../app.component';
import { HttpClient } from '@angular/common/http';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
import { Texts } from '../texts';
import { CLIENT } from '../CLIENT';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-modify-client',
  templateUrl: './modify-client.component.html',
  styleUrls: ['./modify-client.component.css']
})
export class ModifyClientComponent {

  Client:CLIENT
  DarkColor
  firstName = ""
  lastName = ""
  mobile = ""
  email = ""
  IdType = ""
  IdNumber = ""
  IdTypes = ["ID","PASSPORT"]
  MyTexts
  modifyUrl = AppComponent.apiUrlReservation + "modifyClient"

  constructor
  (
    private client: HttpClient, 
    public dialog: MatDialog, 
    private dialogRef: MatDialogRef<ModifyClientComponent>,
    @Inject(MAT_DIALOG_DATA) public data:any
  ) 
  {
    this.DarkColor = AppComponent.DarkColor
    this.MyTexts = new Texts()
    this.Client = data
    this.firstName = this.Client.FirstName
    this.lastName = this.Client.LastName
    this.mobile = this.Client.Mobile
    this.email = this.Client.Email
    this.IdType = this.Client.IdType
    this.IdNumber = this.Client.IdNumber
  }

  ngOnInit() {
    this.setLanguage()
  }

  closeDialog() {
    this.dialogRef.close()
  }

  async modifyClient() {
    let params = new FormData()
    params.append("id", this.Client.id.toString())
    params.append("first_name", this.firstName)
    params.append("last_name", this.lastName)
    params.append("mobile", this.mobile)
    params.append("email", this.email)
    params.append("id_type", this.IdType)
    params.append("id_number", this.IdNumber)
    params.append("my_token", AppComponent.MyToken)
    let result = await this.client.post<any>(this.modifyUrl, params).toPromise()
    if (result.result == "success") {
      let d = this.dialog.open(UserDialogComponent, { data: { title: "Done", theMessage: "Client modified successfully" } })
      d.afterClosed().subscribe(()=>{
        this.Client.FirstName = this.firstName
        this.Client.Email = this.email
        this.Client.LastName = this.lastName
        this.Client.Mobile = this.mobile
        this.Client.IdType = this.IdType
        this.Client.IdNumber = this.IdNumber
        this.dialogRef.close(this.Client)
      })
    }
    else {
      this.dialog.open(UserDialogComponent, { data: { title: "error", theMessage: result.error } })
    }
  }

  setLanguage() {
    let q = document.getElementById('modifyClient1')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 247) : console.log('modifyClient1 not found')
    let w = document.getElementById('enterFirstName')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 109) : null 
    let e = document.getElementById('enterLastName')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 110) : null 
    let r = document.getElementById('enterMobileNumber')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 111) : null 
    let u = document.getElementById('enterEmail')
    u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 112) : null 
    let i = document.getElementById('selectIdType')
    i != null ? i.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 113) : null 
    let o = document.getElementById('enterIdNumber')
    o != null ? o.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 114) : null
    let t = document.getElementById('cancel') 
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let y = document.getElementById('modify')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 155) : null
  }

}
