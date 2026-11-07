import { Component, Inject, OnInit } from '@angular/core';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';

@Component({
  selector: 'app-show-full-image',
  templateUrl: './show-full-image.component.html',
  styleUrls: ['./show-full-image.component.css']
})
export class ShowFullImageComponent implements OnInit {

  link

  constructor
    (
      private dialogRef: MatDialogRef<ShowFullImageComponent>,
      private dialog: MatDialog,
      @Inject(MAT_DIALOG_DATA) data:any
    ) {
    this.link = data
  }

  ngOnInit() {
  }

  closeDialog() {
    this.dialogRef.close()
  }

}
