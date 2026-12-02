import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { Texts } from '../texts';
import { USER } from '../USER';
import { AddUserComponent } from '../add-user/add-user.component';
import { ConfermationDialogComponent } from '../Dialogs/confermation-dialog/confermation-dialog.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { ModifyUserComponent } from '../modify-user/modify-user.component';
import { ModifyControlComponent } from '../modify-control/modify-control.component';
import { PageDialogService } from '../form-page/page-dialog.service';

export interface DialogData {
  animal: string;
  name: string;
}

@Component({
  selector: 'app-all-user',
  templateUrl: './all-user.component.html',
  styleUrls: ['./all-user.component.css']
})
export class AllUserComponent implements OnInit {
  users: USER[] = []
  theMessage : any
  title : any
  MyTexts: Texts
  DarkColor

  constructor(private client: HttpClient, public dialog: MatDialog, public dd: UserDialogComponent,
    public router: Router, private pages: PageDialogService) {
    this.DarkColor = AppComponent.DarkColor
    this.MyTexts = new Texts()
  }

  ngOnInit() {
    this.getUsers()
    this.setLanguage()
  }

  async getUsers() {
    let url = AppComponent.apiUrlUsers + "getAllUsers"
    this.client.get<USER[]>(url).subscribe({next:(result)=>{
      if (result != null) {
        this.users = result
      }
    },error:(e)=>{

    }})
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  addUser() {
    let d = this.pages.open(AddUserComponent,{ title: 'Add User' })
    d.afterClosed().subscribe((data)=>{
      if (data == "1") {
        this.getUsers()
      }
    })
  }

  modifyControl(user:USER){
    let d = this.pages.open(ModifyControlComponent,{data:user,title:'Modify Control'})
    d.afterClosed().subscribe((data)=>{
      if (data == "1") {
        this.getUsers()
      }
    })
  }

  modifyUser(user:any) {
    let d = this.pages.open(ModifyUserComponent,{data:user,title:'Modify User'})
    d.afterClosed().subscribe((data)=>{
      if (data == "1") {
        this.getUsers()
      }
    })
  }

  deleteUser(user:USER) { 
    let d = this.dialog.open(ConfermationDialogComponent)
    d.afterClosed().subscribe(async (data)=>{
      if (data == "1") {
        let url = AppComponent.apiUrlUsers + "deleteUser"
        let loading = this.dialog.open(LoadingDialogComponent)
        let params = new FormData()
        params.append("job_number", user.jobNumber)
        params.append("my_token", AppComponent.MyToken)
        this.client.post<any>(url,params).subscribe({next:(result)=>{
          loading.close()
          if (result.result == "success") {
            let d = this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage: 'user deleted successfully'}})
            d.afterClosed().subscribe(()=>{
              this.getUsers()
            })
          }
          else {
            this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: 'user delete failed '+result.error } })
          }
        },error:(e)=>{
          loading.close()
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: 'user delete failed '+e}})
        }})
        
      }
    })
  }

  setLanguage() {
    let q = document.getElementById('users')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 15) : null
    let w = document.getElementById('allUsers')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 18) : null
    let e = document.getElementById('name')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 130) : null
    let r = document.getElementById('jobNumber')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 131) : null
    let y = document.getElementById('mobile')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 132) : null 
    let u = document.getElementById('department')
    u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 133) : null
  }

}

