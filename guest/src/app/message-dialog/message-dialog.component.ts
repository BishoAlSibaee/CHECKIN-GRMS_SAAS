import { Component, Inject, InjectionToken } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';

export interface DialogData {
  message: string;
  title: string;
}

@Component({
  selector: 'app-message-dialog',
  templateUrl: './message-dialog.component.html',
  styleUrls: ['./message-dialog.component.css'],
  standalone: true,
  imports: [MatDialogModule]
})
export class MessageDialogComponent {


  message: string
  title: string


  constructor
  (
    @Inject(MAT_DIALOG_DATA) public data: DialogData,
    private dialogRef: MatDialogRef<MessageDialogComponent>
  ) {
      this.message = data.message
      this.title = data.title
      console.log(this.message)
  }

  ok() {
    this.dialogRef.close()
  }

}


