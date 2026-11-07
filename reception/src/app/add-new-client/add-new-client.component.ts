import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-add-new-client',
  templateUrl: './add-new-client.component.html',
  styleUrls: ['./add-new-client.component.css']
})
export class AddNewClientComponent implements OnInit {

  IdTypes = ["ID", "PASSPORT"];
  firstName : any
  lastName: any
  mobile: any
  email: any
  IdType: any
  IdNumber: any
  MyTexts: Texts
  DarkColor:string


  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private router: Router,
      private dialogRef: MatDialogRef<AddNewClientComponent>,
  ) {
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
  }

  closeDialog() {
    this.dialogRef.close();
  }

  async addClient() {

    if (this.firstName == null || this.firstName == undefined || this.firstName == "") {
      this.dialog.open(UserDialogComponent, { data: { title: 'First Name !?', theMessage: 'Enter First Name' } });
      return;
    }
    if (this.lastName == null || this.lastName == undefined || this.lastName == "") {
      this.dialog.open(UserDialogComponent, { data: { title: 'Last Name !?', theMessage: 'Enter Last Name' } });
      return;
    }
    if (this.mobile == null || this.mobile == undefined || this.mobile == "") {
      this.dialog.open(UserDialogComponent, { data: { title: 'Mobile Number !?', theMessage: 'Enter Mobile Number' } });
      return
    }
    if (this.mobile.length < 10 || this.mobile.length > 10) {
      this.dialog.open(UserDialogComponent, { data: { title: 'Mobile Number !?', theMessage: 'please enter valid mobile number' } });
      return
    }
    if (this.IdType == null || this.IdType == undefined || this.IdType == "") {
      this.dialog.open(UserDialogComponent, { data: { title: 'ID Type !?', theMessage: 'Select Id Type' } });
      return
    }
    if (this.IdNumber == null || this.IdNumber == undefined || this.IdNumber == "") {
      this.dialog.open(UserDialogComponent, { data: { title: 'Id Number !?', theMessage: 'Enter Id Number' } });
      return
    }
    let url = AppComponent.apiUrlReservation + "addClient"
    let params = new FormData()
    params.append("first_name", this.firstName)
    params.append("last_name", this.lastName)
    params.append("mobile", this.mobile)
    params.append("id_type", this.IdType)
    params.append("id_number", this.IdNumber)
    params.append("my_token", AppComponent.MyToken)
    let dd = this.dialog.open(LoadingDialogComponent);
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      dd.close()
      if (result.result == "success") {
        let res = JSON.stringify(result.insertedRow)
        let client = JSON.parse(res)
        this.dialogRef.close(client)
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: 'Error', theMessage: JSON.stringify(result.error)  } })
      }
    },error:(e)=>{
      dd.close()
      this.dialog.open(UserDialogComponent, { data: { title: 'Error', theMessage: e  }})
    }})
  }

  setLanguage() {
    let q = document.getElementById('addClient')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 108) : null 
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
    let t = document.getElementById('cancelcancel') 
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let y = document.getElementById('addadd')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 108) : null
  }

}
