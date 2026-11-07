import { Component, Inject, Input } from '@angular/core';
import { MAT_DIALOG_DATA } from '@angular/material/dialog';

@Component({
  selector: 'app-loading-dialog',
  templateUrl: './loading-dialog.component.html',
  styleUrls: ['./loading-dialog.component.css'],
  standalone:true,
  exportAs: 'LoadingDialogComponent'
})
export class LoadingDialogComponent {


  constructor
  (
  ) 
  {
  }

}
