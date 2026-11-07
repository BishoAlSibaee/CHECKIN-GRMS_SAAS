import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import { Router } from '@angular/router';
import { MainPageComponent } from '../Pages/main-page/main-page.component';
import { AppComponent } from '../app.component';
import { Texts } from '../texts';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';

export interface DialogData {
  animal: string;
  name: string;
}

@Component({
  selector: 'app-add-user',
  templateUrl: './add-user.component.html',
  styleUrls: ['./add-user.component.css']
})
export class AddUserComponent implements OnInit {
  name:any
  jobNumber : any
  mobile : any
  department:any
  password : any
  theMessage : any
  title : any
  MyTexts: Texts
  DarkColor:string
  Departments:string[]=[]

  constructor(private client: HttpClient,
    public dialog: MatDialog,
    private dialogref: MatDialogRef<AddUserComponent>,
    public dd: UserDialogComponent,
    private router: Router,
    public main: MainPageComponent) {
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
    if (AppComponent.theUser.department == "Admin") {
      this.Departments = ["Service","Reception","Cleanup","RoomService","Laundry","Restaurant","Admin"]
    }
    else {
      this.Departments = ["Service","Reception","Cleanup","RoomService","Laundry","Restaurant"]
    }
  }

  ngOnInit() {
    this.setLanguage()
  }

  async goAddUser() {
    if (this.name == null || this.name == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: 'name', theMessage: 'enter user name'}})
      return
    }
    if (this.jobNumber == null || this.jobNumber == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: 'jobnumber', theMessage: 'enter jobnumber name'}})
      return
    }
    if (this.department == null || this.department == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: 'department', theMessage: 'slect department name'}})
      return
    }
    if (this.password == null || this.password == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: 'password', theMessage: 'enter password name'}})
      return
    }
    let url = AppComponent.apiUrlUsers + "addUser"
    let loading = this.dialog.open(LoadingDialogComponent)
    let params = new FormData()
    params.append("name", this.name)
    params.append("job_number", this.jobNumber)
    params.append("password", this.password)
    params.append("department", this.department)
    if (this.mobile != null && this.mobile != undefined) {
      params.append("mobile", this.mobile)
    }
    else {
      params.append("mobile", "")
    }
    params.append("my_token", AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      console.log(result)
      loading.close()
      if (result.result == "success") {
        let d = this.dialog.open(UserDialogComponent, { data: { title:"Done", theMessage: "user added successfuly"}})
        d.afterClosed().subscribe(()=>{
          this.dialogref.close("1")
        })
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title:"Failed", theMessage: "user add failed "+result.error}})
      }
    },error:(e)=>{
      console.log(e)
      loading.close()
      this.dialog.open(UserDialogComponent, { data: { title:"Failed", theMessage: "user add failed "+e}})
    }})
    
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  closeDialog() {
    this.dialogref.close()
  }

  setLanguage() {
    let q = document.getElementById('addUser')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 16) : null 
    let w = document.getElementById('name00')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 130) : null 
    let e = document.getElementById('jobNumber00')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 131) : null
    let r = document.getElementById('mobil0')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 132) : null
    let t = document.getElementById('department00') 
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 133) : null
    let y = document.getElementById('password')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 134) : null 
    let u = document.getElementById('cancel')
    u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let i = document.getElementById('add')
    i != null ? i.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 84) : null
  }

}


