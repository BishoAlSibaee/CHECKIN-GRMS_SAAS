import { HttpClient } from '@angular/common/http';
import { Component, ElementRef, Inject, OnInit, ViewChild } from '@angular/core';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-add-coffeeshop-item',
  templateUrl: './add-coffeeshop-item.component.html',
  styleUrls: ['./add-coffeeshop-item.component.css']
})
export class AddCoffeeshopItemComponent implements OnInit {
  Menu;
  name : any;
  Description : any;
  Price : any;
  theMessage : any;
  title : any;
  selectedfile: File | null = null;
  MyTexts: Texts
  DarkColor:string

  constructor
    (
      private client: HttpClient,
      public dialog: MatDialog,
      public router: Router,
      private refdialog: MatDialogRef<AddCoffeeshopItemComponent>,
      @Inject(MAT_DIALOG_DATA) public data:any
    ) {
    this.Menu = data;
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
  }

  onfileselected($event:any) {
    this.selectedfile = $event.target.files[0]
  }

  closeDialog() {
    this.refdialog.close()
  }

  goAddMeal() {
    if (this.name == null || this.name == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Meal Name", theMessage: "Please Enter Meal Name" } })
      return
    }
    if (this.Price == null || this.Price == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Meal Price", theMessage: "Please Enter Meal Price" } })
      return
    }
    if (this.selectedfile == null || this.selectedfile == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Image", theMessage: "Please Select Meal Image" } })
      return
    }
    const formData = new FormData()
    formData.append('image', this.selectedfile)
    formData.append('facility_id', this.Menu.facility_id)
    formData.append('menue_id', this.Menu.id)
    formData.append('name', this.name)
    formData.append('description', this.Description)
    formData.append('price', this.Price)
    formData.append('my_token', AppComponent.MyToken)
    let url = AppComponent.apiUrlFacilities + "addCoffeshopMenuMeal"
    let loading = this.dialog.open(LoadingDialogComponent)
    this.client.post<any>(url,formData).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        let d = this.dialog.open(UserDialogComponent, { data: { title:"Done", theMessage: "meal added successfully" } })
        d.afterClosed().subscribe(()=>{
          this.refdialog.close("1")
        })
      }
      else {

      }
    },error:(e)=>{
      loading.close()
    }})
  }

  setLanguage() {
    let q = document.getElementById('addMealTo')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 100) : null
    let w = document.getElementById('mealName')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 101) : null 
    let e = document.getElementById('description') 
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 102) : null
    let r = document.getElementById('priceWVat')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 103) : null 
    let t = document.getElementById('addMealImage')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 104) : null 
    let y = document.getElementById('cancel')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null 
    let u = document.getElementById('add')
    u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 84) : null
  }

}
