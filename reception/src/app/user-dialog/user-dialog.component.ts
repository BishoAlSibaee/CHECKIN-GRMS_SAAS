import { Component, Inject, OnInit } from '@angular/core';
import { MatDialogModule, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../app.component';

export interface DialogData {
  theMessage: string;
  title: string;
}

@Component({
  selector: 'app-user-dialog',
  templateUrl:'./user-dialog.component.html',
  styleUrls: ['./user-dialog.component.css']
})
export class UserDialogComponent implements OnInit {
  public theMessage ="User Added Successfully";
  title:any
  DarkColor:string

  constructor(@Inject(MAT_DIALOG_DATA) public data: DialogData) { 
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
  }
  setMessage(message:any)
  {
      this.theMessage = message ;
  }

}

