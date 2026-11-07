import { Component, OnInit } from '@angular/core';
import { MatDialogModule } from '@angular/material/dialog';

@Component({
  selector: 'app-message-dialog',
  templateUrl:'./message-dialog.component.html',
  styleUrls: ['./message-dialog.component.css']
})
export class MessageDialogComponent implements OnInit {
  public theMessage ="Wrong JobNumber Or Password";

  constructor() { }

  ngOnInit() {
  }

}
