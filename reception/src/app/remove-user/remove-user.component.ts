import { HttpClient, HttpHeaders } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { Texts } from '../texts';

export interface DialogData {
  animal: string;
  name: string;
}

@Component({
  selector: 'app-remove-user',
  templateUrl: './remove-user.component.html',
  styleUrls: ['./remove-user.component.css']
})
export class RemoveUserComponent implements OnInit {

  jobNumber:any
  theMessage:any
  title:any
  MyTexts: Texts

  constructor(private client: HttpClient, public dialog: MatDialog, public dd: UserDialogComponent, private dialogref: MatDialogRef<RemoveUserComponent>,
    public router: Router) {
    this.MyTexts = new Texts()
  }

  ngOnInit() {
    this.setLanguage()
  }

  goRemoveUser() {
    let url = AppComponent.apiUrlUsers + "deleteUser"
    let params = new FormData()
    params.append("job_number", String(this.jobNumber))
    params.append("my_token", AppComponent.MyToken)
    this.client.post<any>(url, params).subscribe({next:(result)=>{
      if (result.result == "success") {
        this.theMessage = "User Deleted Successfully . "
        this.title = "User Deleted";
        this.dialog.open(UserDialogComponent, { data: { title: this.title, theMessage: this.theMessage } })
        this.jobNumber = "";
      }
      else {
        this.theMessage = typeof result.error == "string" ? result.error : "this JobNumber Is Not Available ."
        this.title = "error";
        this.dialog.open(UserDialogComponent, { data: { title: this.title, theMessage: this.theMessage } })
      }
    },error:(e)=>{
      this.dialog.open(UserDialogComponent, { data: { title: "error", theMessage: "The user could not be deleted" } })
    }});
  }

  goback() {
    this.router.navigate(['mainPage']);
  }

  closeDialog() {
    this.dialogref.close()
  }

  setLanguage() {
  }

}


