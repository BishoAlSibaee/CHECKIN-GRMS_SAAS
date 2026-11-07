import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { MatDialog, MatDialogConfig, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AddMealComponent } from '../add-Meal/add-meal.component';
import { AddMenuComponent } from '../add-Menu/add-menu.component';
import { AppComponent } from '../app.component';
import { ConfermationDialogComponent } from '../Dialogs/confermation-dialog/confermation-dialog.component';
import { FACILITY } from '../FACILITY';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { MEAL } from '../MEAL';
import { MENUE } from '../MENUE';
import { ModifyMealComponent } from '../modify-meal/modify-meal.component';
import { ShowFullImageComponent } from '../show-full-image/show-full-image.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-restaurant-manager',
  templateUrl: './restaurant-manager.component.html',
  styleUrls: ['./restaurant-manager.component.css']
})
export class RestaurantManagerComponent implements OnInit {
  Facility:FACILITY|any
  Menues:MENUE[] = []
  Meals:MEAL[] = []
  SelectedMenu:MENUE|any
  MyTexts: Texts
  DarkColor:string
  LightColor:string
  SelectedMenue:string[] = []

  constructor
  (
    private client: HttpClient,
    private router: Router,
    private dialog: MatDialog,
  ) 
  {
    this.SelectedMenu = new MENUE(0,0,"","","")
    this.DarkColor = AppComponent.DarkColor
    this.LightColor = AppComponent.LightColor
    this.MyTexts = new Texts()
    try {
      let x = this.router.getCurrentNavigation()
      x != null ? this.Facility = x.extras:null
    } catch (error) {

    }
  }

  ngOnInit() {
    this.setLanguage()
    this.getMenues()
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  async getMenues() {
    this.Menues = []
    let loading = this.dialog.open(LoadingDialogComponent);
    let url = AppComponent.apiUrlFacilities + "getRestaurantMenues"
    let params = new FormData()
    params.append("facility_id", this.Facility.id)
    params.append("my_token", AppComponent.MyToken)
    this.client.post<any>(url, params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        if (result.menues) {
          this.Menues = result.menues
          this.setAllMenuesSelected(this.Menues)
        }
        else {
          this.Meals = []
        }
      }
      else {
        this.Meals = []
      }
    },error:(e)=>{
      loading.close()
      this.Meals = []
    }})
  }

  async getMenuMeals(menu:MENUE) {
    this.setSelectedMenu(menu)
    this.SelectedMenu = menu
    let loading = this.dialog.open(LoadingDialogComponent);
    let url = AppComponent.apiUrlFacilities + "getRestaurantMenueMeals"
    let params = new FormData()
    params.append("facility_id", this.Facility.id)
    params.append("menue_id", menu.id.toString())
    params.append("my_token", AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        if (result.meals) {
          this.Meals = result.meals
        }
        else {
          this.Meals = []
        }
      }
      else {
        this.Meals = []
      }
    },error:(e)=>{
      loading.close()
      this.Meals = []
    }})
  }

  setSelectedMenu(menu:MENUE) {
    this.setAllMenuesSelected(this.Menues)
    for (let i=0;i<this.Menues.length;i++) {
      if (this.Menues[i].id == menu.id ) {
        this.SelectedMenue[i] = "lightGray"
      }
    }
  }

  setTextColor(menu:any) {
    let res = "";
    if (menu.selected) {
      res = "white";
    }
    else {
      res = "inherit"
    }
    return res;
  }

  setAllMenuesSelected(menu:MENUE[]) {
    this.SelectedMenue = []
    for (let i=0;i<menu.length;i++) {
      this.SelectedMenue[i] = "inherit"
    }
  }

  async addMenu() {
    let conf = new MatDialogConfig()
    conf.data = this.Facility
    conf.width = "40%"
    let d = this.dialog.open(AddMenuComponent, conf)
    d.afterClosed().subscribe((data) => {
      if (data == "1") {
        this.getMenues()
      }
    })
  }

  async addMenuMeal() {
    if (this.SelectedMenu == null || this.SelectedMenu == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Menu", theMessage: "Please Select Menu First" } })
      return
    }
      let conf = new MatDialogConfig()
      conf.data = this.SelectedMenu
      conf.width = "40%"
      let d = this.dialog.open(AddMealComponent, conf)
      d.afterClosed().subscribe(() => {
        this.getMenuMeals(this.SelectedMenu)
      })
  }

  async deleteMenu(menu:MENUE) {

    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlFacilities + "deleteMenue"
    let params = new FormData()
    params.append("menue_id", menu.id.toString())
    params.append("my_token", AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        let d = this.dialog.open(UserDialogComponent, { data: { title: "Menue Deleted", theMessage: "Menue Deleted Successfully" } })
        d.afterClosed().subscribe(()=>{
          this.getMenues()
        })
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "Menu Delete Failed "+result.error } })
      }
    },error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "Menu Delete Failed "+e} })
    }})
  }

  modifyMeal(meal:any) {
    let conf = new MatDialogConfig();
    conf.data = meal
    conf.width = "40%"
    let d = this.dialog.open(ModifyMealComponent, conf)
    d.afterClosed().subscribe(() => {
      this.getMenuMeals(this.SelectedMenu)
    })

  }

  async deleteMeal(meal:MEAL) {
    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlFacilities + "deleteMeal"
    let params = new FormData()
    params.append("meal_id", meal.id.toString())
    params.append("my_token", AppComponent.MyToken)
    let d = this.dialog.open(ConfermationDialogComponent)
    d.afterClosed().subscribe((data)=>{
      if (data != null) {
        this.client.post<any>(url,params).subscribe({next:(result)=>{
          loading.close()
          if (result.result == "success") {
            let d = this.dialog.open(UserDialogComponent, { data: { title: "Meal Deleted", theMessage: "Meal Deleted Successfully" } })
            d.afterClosed().subscribe(()=>{
              this.getMenuMeals(this.SelectedMenu)
            })
          }
          else {
            this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "Meal Delete Failed "+result.error} })
          }
        },error:(e)=>{
          loading.close()
          this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "Meal Delete Failed "+e} })
        }})
      }
    }) 
  }

  showFullImage(image:any) {
    let conf = new MatDialogConfig()
    conf.data = image
    this.dialog.open(ShowFullImageComponent, conf)
  }

  setLanguage() {
    let q = document.getElementById('menues')
    q != null ? q.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 164) : null
    let w = document.getElementById('addMenu')
    w != null ? w.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 96) : null
    let e = document.getElementById('addMeal')
    e != null ? e.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 197) : null
  }

}
