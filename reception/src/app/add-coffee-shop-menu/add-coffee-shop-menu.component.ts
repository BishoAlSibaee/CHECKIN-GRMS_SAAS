import { HttpClient } from '@angular/common/http';
import { Component, ElementRef, Inject, OnInit, ViewChild } from '@angular/core';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-add-coffee-shop-menu',
  templateUrl: './add-coffee-shop-menu.component.html',
  styleUrls: ['./add-coffee-shop-menu.component.css']
})
export class AddCoffeeShopMenuComponent implements OnInit {

  @ViewChild("fileUpload", { static: false }) 
  arabic:any;
  english:any;
  file:any;
  theMessage:any;
  title:any;
  selectedfile : File | null = null;
  MyTexts: Texts
  Facility
  DarkColor:string

  constructor
  (
    private client: HttpClient,
    public dialog: MatDialog,
    public router: Router,
    private ref: MatDialogRef<AddCoffeeShopMenuComponent>,
    @Inject(MAT_DIALOG_DATA) public data :any
  ) 
  {
    this.DarkColor = AppComponent.DarkColor
    this.Facility = data
    this.MyTexts = new Texts()
    this.selectedfile 
  }

  ngOnInit() {
    this.setLanguage()
  }

  onfileselected($event:any) {
    this.selectedfile = $event.target.files[0]
  }

  closeDialog() {
    this.ref.close()
  }

  goAddMenu() {
    if (this.arabic == null || this.arabic == undefined || this.arabic == "") {
      this.dialog.open(UserDialogComponent, { data: { title: "Menu Name", theMessage: "Please Enter Menu Name " } })
      return
    }
    if (this.english == null || this.english == undefined || this.english == "") {
      this.dialog.open(UserDialogComponent, { data: { title: "Menu Name", theMessage: "Please Enter Menu Name " } })
      return
    }
    if (this.selectedfile == null || this.selectedfile == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Image", theMessage: "Please Select Menu Image " } })
      return
    }
    const formData = new FormData()
    formData.append('image', this.selectedfile, this.selectedfile.name);
    formData.append('arabic_name', this.arabic)
    formData.append('english_name', this.english)
    formData.append('facility_id', this.Facility.id)
    formData.append('my_token', AppComponent.MyToken)
    let url = AppComponent.apiUrlFacilities + "addCoffeeShopMenu"
    let loading = this.dialog.open(LoadingDialogComponent)
    this.client.post<any>(url,formData).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        let d = this.dialog.open(UserDialogComponent, { data: { title: "Done", theMessage: "menue added successfully" } })
        d.afterClosed().subscribe(()=>{
          this.ref.close("1")
        })
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "menue add failed" } })
      }
    },error:(e)=>{
      loading.close()
    }})
  }

  setLanguage() {
    let q = document.getElementById('addMenu1')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 96) : null
    let w = document.getElementById('arabicName')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 97) : null
    let e = document.getElementById('englishName')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 98) : null
    let r = document.getElementById('addMenuImage')
    r!= null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 99) : null
    let t = document.getElementById('cancel')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let y = document.getElementById('add')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 84) : null
  }

}
