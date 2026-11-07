import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { FormBuilder } from '@angular/forms';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-modify-laundry-item',
  templateUrl: './modify-laundry-item.component.html',
  styleUrls: ['./modify-laundry-item.component.css']
})
export class ModifyLaundryItemComponent implements OnInit {
  Name:any
  Price:any
  Item;
  MyTexts: Texts
  DarkColor:string

  constructor
    (
      private client: HttpClient,
      private fb: FormBuilder,
      private dialogRef: MatDialogRef<ModifyLaundryItemComponent>,
      private dialog: MatDialog,
      @Inject(MAT_DIALOG_DATA) data:any
    ) {
    this.Item = data;
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
  }

  closeDialog() {
    this.dialogRef.close()
  }

  async goAModifyItem() {
    let url = AppComponent.apiUrlFacilities + "modifyLaundryItem"
    let Loading = this.dialog.open(LoadingDialogComponent)
    let params = new FormData()
    params.append("new_name", this.Name)
    params.append("new_price", this.Price)
    params.append("item_id", this.Item.id)
    params.append("my_token", AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      Loading.close()
      if (result.result == "success") {
        let d = this.dialog.open(UserDialogComponent, { data: { title: "Done", theMessage: "modify item success" } })
        d.afterClosed().subscribe(()=>{
          this.dialogRef.close("1")
        })
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "item nodify failed "+result.error } })
      }
    },error:(e)=>{
      Loading.close()
      this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "item nodify failed "+e } })
    }})
  }

  setLanguage() {
    let q = document.getElementById('modifyLaundryItem')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 190) : null
    let w = document.getElementById('enterItemName')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 191) : null
    let a = document.getElementById('enterItemPrice')
    a != null ? a.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 192) : null
    let s = document.getElementById('cancel')
    s != null ? s.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null 
    let d = document.getElementById('modify')
    d != null ? d.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 155):null
  }

}
