import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { LoginPageComponent } from '../Pages/login-page/login-page.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-change-password',
  templateUrl: './change-password.component.html',
  styleUrls: ['./change-password.component.css']
})
export class ChangePasswordComponent implements OnInit {

  oldPassword : any
  newPassword1 : any
  newPassword2 : any
  oldhidden = true;
  new1hidden = true;
  new2hidden = true;
  notequal = true;
  MyTexts: Texts
  DarkColor:string

  constructor(private login: LoginPageComponent, private router: Router, private client: HttpClient, private dialog: MatDialog,
    private dialogref: MatDialogRef<ChangePasswordComponent>,) {
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
  }

  go() {
    if (this.oldPassword == undefined || this.oldPassword.length == 0) {
      this.oldhidden = false;

    }
    else if (this.newPassword1 == undefined || this.newPassword1.length == 0) {
      this.oldhidden = true;
      this.new1hidden = false;

    }
    else if (this.newPassword2 == undefined || this.newPassword2.length == 0) {
      this.oldhidden = true;
      this.new1hidden = true;
      this.new2hidden = false;

    }
    else if (this.newPassword1 != this.newPassword2) {
      this.oldhidden = true;
      this.new1hidden = true;
      this.new2hidden = true;
      this.notequal = false;
    }
    else {
      this.oldhidden = true;
      this.new1hidden = true;
      this.new2hidden = true;
      this.notequal = true;


      if (this.newPassword1.includes("<") || this.newPassword1.includes(">") || this.newPassword1.includes("/") || this.newPassword1.includes(" ") || this.newPassword1.includes("\"") || this.newPassword1.includes("\'") || this.newPassword1.includes("*")) {
        this.dialog.open(UserDialogComponent, { data: { title: "Please password Should Not Contain these chars (<,>,/,\",\')", theMessage: "" } });
      }
      else if (this.newPassword2.includes("<") || this.newPassword2.includes(">") || this.newPassword2.includes("/") || this.newPassword2.includes(" ") || this.newPassword2.includes("\"") || this.newPassword2.includes("\'") || this.newPassword2.includes("*")) {
        this.dialog.open(UserDialogComponent, { data: { title: "Please password Should Not Contain these chars (<,>,/,\",\')", theMessage: "" } });
      }
      else {
        let d = this.dialog.open(LoadingDialogComponent)
        let url = AppComponent.apiUrlUsers + "updatePassword"
        let params = new FormData()
        params.append("job_number", AppComponent.theUser.jobNumber)
        params.append("old_password",this.oldPassword)
        params.append("new_password",this.newPassword1)
        params.append("conf_password",this.newPassword2)
        params.append("my_token",AppComponent.MyToken)
        this.client.post<any>(url,params).subscribe({next:(result)=>{
          d.close()
            if (result.result == "success") {
              this.dialog.open(UserDialogComponent, { data: { title: "Password Changed", theMessage: "Password Changed Successfuly"}})
              this.oldPassword = ""
              this.newPassword1 = ""
              this.newPassword2 = ""
              this.dialogref.close()
            }
            else {
              if(typeof result.error == "object") {
                this.dialog.open(UserDialogComponent, { data: { title: "Password Change Failed", theMessage: JSON.stringify(result.error).replace("{","").replace("}", "").replace("[", "").replace("]", "").replace("\"","").replace("\"","").replace("\"","").replace("\"","").replace("\"","").replace("_"," ")}})
              }
              else {
                this.dialog.open(UserDialogComponent, { data: { title: "Password Change Failed", theMessage: result.error}})
              }
            }
        },error:(e)=>{
          d.close()
          this.dialog.open(UserDialogComponent, { data: { title: "Password Change Failed", theMessage: e.message}})
        }})
      }
    }

  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  closeDialog() {
    this.dialogref.close()
  }

  setLanguage() {
    let q = document.getElementById('chengePassword')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 177) : null
    let w = document.getElementById('oldPassword')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 178) : null
    let e = document.getElementById('enterOldPassword')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 179) : null
    let r = document.getElementById('newPassword')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 180) : null 
    let t = document.getElementById('enterNewPassword')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 181) : null
    let y = document.getElementById('rewriteNewPassword')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 182) : null
    let u = document.getElementById('rewriteNewPasswo')
    u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 182) : null
    let i = document.getElementById('notEqual')
    i != null ? i.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 183) : null
    let o = document.getElementById('chengePassw')
    o != null ? o.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 177) : null
  }

}
