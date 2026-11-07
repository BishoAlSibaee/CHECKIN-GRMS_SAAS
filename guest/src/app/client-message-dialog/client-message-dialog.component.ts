import { Component, Inject, Input, NgModule } from '@angular/core';
import {MAT_DIALOG_DATA,MatDialogModule} from '@angular/material/dialog';
import { DialogData } from '../message-dialog/message-dialog.component';
import { DIALOG_DATA } from '@angular/cdk/dialog';

@Component({
  selector: 'app-client-message-dialog',
  templateUrl: './client-message-dialog.component.html',
  styleUrls: ['./client-message-dialog.component.css'],
  standalone: true,
  imports: [MatDialogModule]
})


export class ClientMessageDialogComponent {

  Message:string = ""

  constructor
  (
    @Inject(MAT_DIALOG_DATA) public data: DialogData,
  ) {
    this.Message = this.data.message
  }

  ok() {

  }

}
