import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { FormBuilder, FormGroup } from '@angular/forms';
import { MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';

@Component({
  selector: 'app-confermation-dialog',
  templateUrl: './confermation-dialog.component.html',
  styleUrls: ['./confermation-dialog.component.css']
})
export class ConfermationDialogComponent implements OnInit 
{
  form : FormGroup | null 

  constructor
  (
    private client : HttpClient ,
    private fb : FormBuilder ,
    private dialogRef : MatDialogRef<ConfermationDialogComponent> ,
    @Inject(MAT_DIALOG_DATA) public data:any
  ) 
  {
    this.data = data ;
    this.form = null
  }

  ngOnInit() 
  {
    this.form = this.fb.group([])
  }
  async doDeleting() 
  {
    // given an address, the dialog calls it; otherwise it only asks and the caller does the work
    if (typeof this.data !== 'string') {
      return
    }
    let z = await this.client.get(this.data).toPromise()
    this.dialogRef.close(z)
  }
  closeDialog()
  {
    this.dialogRef.close()
  }

}
