import { Component, OnInit } from '@angular/core';
import { HttpClient, HttpHandler, HttpHeaders } from '@angular/common/http';
import { MatDialog } from '@angular/material/dialog';
import { MessageDialogComponent } from '../../Dialogs/message-dialog/message-dialog.component';
import { Router } from '@angular/router';
import { Subscription } from 'rxjs';
import { MessagingService } from '../../service/messaging.service';
import { LoadingDialogComponent } from '../../Dialogs/loading-dialog/loading-dialog.component';
import { AppComponent } from '../../app.component';
import { UserDialogComponent } from '../../user-dialog/user-dialog.component';
import { SessionService } from '../../session.service';

@Component({
  selector: 'app-login-page',
  templateUrl: './login-page.component.html',
  styleUrls: ['./login-page.component.css']
})
export class LoginPageComponent implements OnInit {
  url = AppComponent.apiUrlUsers + 'login';
  user: string
  pass:any
  result: string = '';
  static theUser: any;
  static id: any;
  static loginSt = false;
  show = true;
  hidden = false;
  Hotels: any[] = [];
  selectedHotel:any
  HotelId:any
  Hotel: string
  hotelHidden = false;
  temparr = [];
  DarkColor
  LightColor = AppComponent.LightColor
  private ProjectName = "Test";
  background="./assets/image/room.jpg"

  constructor(
    private http: HttpClient,
    public dialog: MatDialog,
    public me: MessagingService,
    private router: Router,
    public mess: MessageDialogComponent,
    private session: SessionService,
  ) {
    this.DarkColor = AppComponent.DarkColor
    this.user = ''
    this.Hotel = '1'
    this.pass=""
  }

  ngOnInit(): void {
    let body = document.querySelector('body')
    body != null ? body.style.backgroundColor = this.DarkColor : null
    let layout = document.getElementById('loginLayout')
    layout != null ? layout.style.opacity = "0" : null
    let mainContainer = document.getElementById('mainContainer')
    mainContainer != null ? mainContainer.style.borderRadius = "20px" : null

    setTimeout(() => {
      layout != null ?layout.style.transition = "all 1s ease-in-out" : null
      layout != null ? layout.style.opacity = "1":null
    }, 2000)
    localStorage.setItem("Hotel", AppComponent.Hotel)
    localStorage.setItem("HotelId", AppComponent.HotelId);
    this.hotelHidden = true
    localStorage.setItem("FirstUse", "1")
    AppComponent.FirstUse = true
  }

  onKey(event: any) {
    // without type info
    this.user = '';
    this.user = event.target.value;
  }

  onKey0(event: any) {
    this.pass = '';
    this.pass = event.target.value;
  }

  logIn() {
    if (this.user == null || this.user == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Please Enter User", theMessage: "" } });
    }
    else if (this.pass == null || this.pass == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Please Enter Password", theMessage: "" } });
    }
    else {
      if (this.user.includes("<") || this.user.includes(">") || this.user.includes("/") || this.user.includes(" ") || this.user.includes("\"") || this.user.includes("\'")) {
        this.dialog.open(UserDialogComponent, { data: { title: "Please User Should Not Contain these chars (<,>,/,\",\')", theMessage: "" } });
      }
      else if (this.pass.includes("<") || this.pass.includes(">") || this.pass.includes("/") || this.pass.includes(" ") || this.pass.includes("\"") || this.pass.includes("\'")) {
        this.dialog.open(UserDialogComponent, { data: { title: "Please password Should Not Contain these chars (<,>,/,\",\')", theMessage: "" } });
      }
      else {
        let loading = this.dialog.open(LoadingDialogComponent)
        const formData = new FormData();
        formData.append("job_number",this.user)
        formData.append("password",this.pass)
        this.http.post(this.url,formData).subscribe({next:
          (data) => {
            loading.close()
            let arr = JSON.stringify(data)
            let result = JSON.parse(arr)
            if (result.result == "success") {
                var myUser = result.user;
                LoginPageComponent.loginSt = true
                LoginPageComponent.theUser = myUser
                AppComponent.theUser = myUser
                AppComponent.MyToken = result.my_token
                localStorage.setItem("refresh", "0")
                // the database is closed: sign in to Firebase with the token the server makes for this user before the screens read it
                this.session.startFirebase().then(() => {
                  this.router.navigate(['mainPage'])
                  this.doHideLogin()
                }).catch((e) => {
                  AppComponent.MyToken = undefined as any
                  this.dialog.open(UserDialogComponent, { data: { title: "Cannot connect to the database", theMessage: e && e.message ? e.message : "" } })
                })
            }
            else if (result.result == "failed") {
              if ( typeof result.error == "object") {
                let er = ""
                if (result.error['job_number'] != null && result.error['job_number'] != "") {
                    er = result.error['job_number']
                }
                if (result.error['password'] != null && result.error['password'] != "") {
                  er = result.error['password']
                }
                if (result.error['department'] != null && result.error['department'] != "") {
                  er = result.error['department']
                }
                this.dialog.open(UserDialogComponent, { data: { title: "error", theMessage: er } })
              }
              else {
                this.dialog.open(UserDialogComponent, { data: { title: "error", theMessage: result.error } })
              }
            }
          }
        ,error:(e)=>{
          loading.close()
        }})
      }
    }

  }

  doHideLogin() {
    this.hidden = !this.hidden;
  }

}



