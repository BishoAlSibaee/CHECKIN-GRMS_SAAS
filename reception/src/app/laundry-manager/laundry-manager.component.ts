import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog, MatDialogConfig } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AddLaundryItemComponent } from '../add-laundry-item/add-laundry-item.component';
import { AppComponent } from '../app.component';
import { ConfermationDialogComponent } from '../Dialogs/confermation-dialog/confermation-dialog.component';
import { LAUNDRY_ITEM } from '../LAUNDRY_ITEM';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { ModifyLaundryItemComponent } from '../modify-laundry-item/modify-laundry-item.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-laundry-manager',
  templateUrl: './laundry-manager.component.html',
  styleUrls: ['./laundry-manager.component.css']
})
export class LaundryManagerComponent implements OnInit {
  Facility:any|null = null
  Items:LAUNDRY_ITEM[] = []
  MyTexts: Texts
  DarkColor:string

  constructor
  (
    private client: HttpClient,
    private router: Router,
    private dialog: MatDialog,
  ) 
  {
    this.DarkColor = AppComponent.DarkColor
    this.MyTexts = new Texts()
    try {
      let x = this.router.getCurrentNavigation();
      x != null ? this.Facility = x.extras : null
    }
    catch (error) {

    }
  }

  ngOnInit() {
    this.setLanguage()
    this.getLaundryItems()
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  async getLaundryItems() {
    this.Items = []
    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlFacilities + "getLaundryItems"
    let params = new FormData()
    params.append("facility_id", this.Facility.id)
    params.append("my_token", AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        if (result.items) {
          this.Items = result.items
        }
        else {
          this.Items = []
        }
      }
      else {
        this.Items = []
        this.dialog.open(UserDialogComponent, { data: { title: "failed", theMessage: "getting Items failed " + result.error } })
      }
    },error:(e)=>{
      loading.close()
      this.Items = []
      this.dialog.open(UserDialogComponent, { data: { title: "failed", theMessage: "getting Items failed "+ e } })
    }})
  }

  async addLaundryItems() {
    let conf = new MatDialogConfig()
    conf.data = this.Facility
    conf.width = "40%"
    let d = this.dialog.open(AddLaundryItemComponent, conf)
    d.afterClosed().subscribe((data) => {
      if (data != null) {
        this.getLaundryItems()
      }
    })
  }

  async modifyItem(item:LAUNDRY_ITEM) {
    let conf = new MatDialogConfig()
    conf.data = item
    conf.width = "40%"
    let d = this.dialog.open(ModifyLaundryItemComponent, conf)
    d.afterClosed().subscribe((data) => {
      if (data != null) {
        this.getLaundryItems()
      }
    })
  }

  async deleteItem(item:LAUNDRY_ITEM) {
    const conf = new MatDialogConfig();
    const d = this.dialog.open(ConfermationDialogComponent, conf)
    d.afterClosed().subscribe(data => {
      if (data != null) {
        let loading = this.dialog.open(LoadingDialogComponent)
        let url = AppComponent.apiUrlFacilities + "deleteLaundryItem"
        let params = new FormData()
        params.append("item_id", item.id.toString())
        params.append("my_token", AppComponent.MyToken)
        this.client.post<any>(url,params).subscribe({next:(result)=>{
          loading.close()
          if (result.result == "success") {
            let x = this.dialog.open(UserDialogComponent, { data: { title: "Item Deleted", theMessage: "The Item Deleted Successfully" } })
            x.afterClosed().subscribe(()=>{
              this.getLaundryItems()
            })
          }
          else {
            this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "The Item Delete failed " + result.error } })
          }
        },error:(e)=>{
          loading.close()
          this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "The Item Delete failed " + e } })
        }})
      }
    })
  }

  setLanguage() {
    let q = document.getElementById('laundryItems')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 168) : null
    let w = document.getElementById('addItem')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 169) : null
  }

}
