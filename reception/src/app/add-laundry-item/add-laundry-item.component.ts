import { HttpClient } from '@angular/common/http';
import { Component, ElementRef, Inject, OnInit, ViewChild } from '@angular/core';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-add-laundry-item',
  templateUrl: './add-laundry-item.component.html',
  styleUrls: ['./add-laundry-item.component.css']
})
export class AddLaundryItemComponent implements OnInit {
  selectedfile: File | null = null
  name : any
  Price : any
  theMessage : any
  title : any
  Laundry
  MyTexts: Texts
  DarkColor:string

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private router: Router,
      private refdialog: MatDialogRef<AddLaundryItemComponent>,
      @Inject(MAT_DIALOG_DATA) public data : any
    ) {
    this.Laundry = data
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

  goAddLaundryItem() {
    if (this.selectedfile == null || this.selectedfile == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "No Image ..", theMessage: "Please Select Image File" } })
      return
    }
    if (this.name == null || this.name == undefined || this.name == "") {
      this.dialog.open(UserDialogComponent, { data: { title: "Name .?", theMessage: "Please enter name" } })
      return
    }
    if (this.Price == null || this.Price == undefined || this.Price == "") {
      this.dialog.open(UserDialogComponent, { data: { title: "Price .?", theMessage: "Please enter price" } })
      return
    }
    const formData = new FormData()
    formData.append('icon', this.selectedfile, this.selectedfile.name)
    formData.append('name', this.name)
    formData.append('facility_id', this.Laundry.id)
    formData.append('price', this.Price)
    formData.append('my_token',AppComponent.MyToken)
    let url = AppComponent.apiUrlFacilities + "addLaundryItem"
    let loading = this.dialog.open(LoadingDialogComponent)
    this.client.post<any>(url,formData).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        let d = this.dialog.open(UserDialogComponent, { data: { title: "Item Added", theMessage: "Item Added Successfully ."}})
        d.afterClosed().subscribe(()=>{
          this.refdialog.close("1")
        })
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title:"Failed", theMessage:"add item failed " + result.error} })
      }
    },error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent, { data: { title:"Failed", theMessage:"add item failed " + e} })
    }})
  }

  setLanguage() {
    let q = document.getElementById('addItemTo')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 105) : null 
    let w = document.getElementById('itemName')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 106) : null 
    let e = document.getElementById('priceWVat')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 103) : null
    let r = document.getElementById('selectItemImage')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 107) : null 
    let t =  document.getElementById('cancel')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null 
    let y = document.getElementById('add')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 84) : null 
  }

}
