import { HttpClient } from '@angular/common/http';
import { Component, Inject } from '@angular/core';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AddUserComponent } from '../add-user/add-user.component';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { MainPageComponent } from '../Pages/main-page/main-page.component';
import { Texts } from '../texts';
import { USER } from '../USER';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-modify-user',
  templateUrl: './modify-user.component.html',
  styleUrls: ['./modify-user.component.css']
})
export class ModifyUserComponent {

  DarkColor:string
  MyTexts:Texts
  Departments:string[]=[]
  department:any
  name:any
  jobNumber:any
  mobile:any
  User:USER

  constructor(
    private client: HttpClient,
    public dialog: MatDialog,
    private dialogref: MatDialogRef<AddUserComponent>,
    public dd: UserDialogComponent,
    private router: Router,
    public main: MainPageComponent,
    @Inject(MAT_DIALOG_DATA) public data:USER) 
    {
      this.User = data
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

    closeDialog(){
      this.dialogref.close()
    }

    async modifyUser() {
      if ((this.name == null || this.name == undefined) && (this.jobNumber == null || this.jobNumber == undefined) && (this.department == null || this.department == undefined) ) {
        this.dialog.open(UserDialogComponent, { data: { title: 'no changes', theMessage: 'enter new user information'}})
        return
      }
      let url = AppComponent.apiUrlUsers + "modifyUser"
      let loading = this.dialog.open(LoadingDialogComponent)
      let params = new FormData()
      params.append("name", this.name)
      params.append("job_number", this.jobNumber)
      params.append("department", this.department)
      if (this.mobile != null && this.mobile != undefined) {
        params.append("mobile", this.mobile)
      }
      else {
        params.append("mobile", "")
      }
      params.append("id", this.User.id)
      params.append("my_token", AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        loading.close()
        if (result.result == "success") {
          let d = this.dialog.open(UserDialogComponent, { data: { title:"Done", theMessage: "user modified successfuly"}})
          d.afterClosed().subscribe(()=>{
            this.dialogref.close("1")
          })
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title:"Failed", theMessage: "user modify failed "+result.error}})
        }
      },error:(e)=>{
        loading.close()
        this.dialog.open(UserDialogComponent, { data: { title:"Failed", theMessage: "user modify failed "+e}})
      }})
      
    }

    setLanguage() {
      let q = document.getElementById('modifyUser00')
      q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 218) : null 
      let w = document.getElementById('name00')
      w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 130) : null 
      let e = document.getElementById('jobNumber00')
      e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 131) : null
      let r = document.getElementById('mobil0')
      r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 132) : null
      let t = document.getElementById('department00') 
      t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 133) : null
      let u = document.getElementById('cancel')
      u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
      let i = document.getElementById('add')
      i != null ? i.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 155) : null
    }

}
