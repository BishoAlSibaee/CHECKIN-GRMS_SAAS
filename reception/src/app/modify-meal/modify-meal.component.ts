import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { FormBuilder } from '@angular/forms';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { MEAL } from '../MEAL';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-modify-meal',
  templateUrl: './modify-meal.component.html',
  styleUrls: ['./modify-meal.component.css']
})
export class ModifyMealComponent implements OnInit {

  Meal:MEAL|any
  NewName:any
  NewPrice:any
  NewDesc:any
  MyTexts: Texts
  DarkColor:string

  constructor
  (
    private client: HttpClient,
    private fb: FormBuilder,
    private dialogRef: MatDialogRef<ModifyMealComponent>,
    private dialog: MatDialog,
    @Inject(MAT_DIALOG_DATA) data:any
  ) 
  {
    this.Meal = data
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
    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlFacilities + "modifyMeal"
    let params = new FormData()
    params.append("new_name",this.NewName )
    params.append("new_desc",this.NewDesc )
    params.append("new_price",this.NewPrice )
    params.append("meal_id",this.Meal.id)
    params.append("my_token",AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        let d = this.dialog.open(UserDialogComponent,{ data: { title: "Done", theMessage: "meal modified successfully" } })
        d.afterClosed().subscribe(()=>{
          this.dialogRef.close("1")
        })
      }
      else {
        this.dialog.open(UserDialogComponent,{ data: { title: "Failed", theMessage: "meal modify failed "+result.error } })
      }
    },error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent,{ data: { title: "Failed", theMessage: "meal modify failed "+e } })
    }})
  }

  setLanguage() {
    let q = document.getElementById('modifyMeal')
    q != null ? q.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 187) : null
    let w = document.getElementById('enterMealNewName')
    w != null ? w.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 188) : null
    let e = document.getElementById('enterMealNewPrice')
    e != null ? e.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 189) : null
    let r = document.getElementById('cancel')
    r != null ? r.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let t = document.getElementById('modify')
    t != null ? t.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 155) : null
  }

}
