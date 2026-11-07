import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog, MatDialogConfig } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AddCoffeeShopMenuComponent } from '../add-coffee-shop-menu/add-coffee-shop-menu.component';
import { AddCoffeeshopItemComponent } from '../add-coffeeshop-item/add-coffeeshop-item.component';
import { AddMenuComponent } from '../add-Menu/add-menu.component';
import { AppComponent } from '../app.component';
import { ConfermationDialogComponent } from '../Dialogs/confermation-dialog/confermation-dialog.component';
import { FACILITY } from '../FACILITY';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { MEAL } from '../MEAL';
import { MEAL_COFFEESHOP } from '../MEAL_COFFEESHOP';
import { MENUE } from '../MENUE';
import { MENUE_COFFEESHOP } from '../MENUE_COFFEESHOP';
import { ModifyCoffeeshopMealComponent } from '../modify-coffeeshop-meal/modify-coffeeshop-meal.component';
import { ShowFullImageComponent } from '../show-full-image/show-full-image.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-coffe-shop-manager',
  templateUrl: './coffe-shop-manager.component.html',
  styleUrls: ['./coffe-shop-manager.component.css']
})
export class CoffeShopManagerComponent implements OnInit {

  Facility:FACILITY|any
  Menues:MENUE_COFFEESHOP[] = []
  Meals:MEAL_COFFEESHOP[] = []
  SelectedMenue:string[]=[]
  SelectedMenu:MENUE_COFFEESHOP
  MyTexts: Texts
  DarkColor:string
  LightColor:string

  constructor
    (
      private client: HttpClient,
      private router: Router,
      private dialog: MatDialog,
  ) {
    this.DarkColor = AppComponent.DarkColor
    this.LightColor = AppComponent.LightColor
    this.MyTexts = new Texts()
    this.SelectedMenu = new MENUE_COFFEESHOP(0,0,"","","")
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
    let url = AppComponent.apiUrlFacilities + "getCoffeeShopMenues"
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

  setAllMenuesSelected(menu:MENUE_COFFEESHOP[]) {
    this.SelectedMenue = []
    for (let i=0;i<menu.length;i++) {
      this.SelectedMenue[i] = "inherit"
    }
  }

  setSelectedMenu(menu:MENUE_COFFEESHOP) {
    this.setAllMenuesSelected(this.Menues)
    for (let i=0;i<this.Menues.length;i++) {
      if (this.Menues[i].id == menu.id ) {
        this.SelectedMenue[i] = "lightGray"
      }
    }
  }

  setTextColor(menu : any) {
    let res = "";
    if (menu.selected) {
      res = "white";
    }
    else {
      res = "inherit"
    }
    return res;
  }

  async getMenuMeals(menu:MENUE_COFFEESHOP) {
    this.setSelectedMenu(menu)
    this.SelectedMenu = menu
    let loading = this.dialog.open(LoadingDialogComponent);
    let url = AppComponent.apiUrlFacilities + "getCoffeShopMenueMeals"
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

  async addMenu() {
    let conf = new MatDialogConfig()
    conf.data = this.Facility
    conf.width = "40%"
    let d = this.dialog.open(AddCoffeeShopMenuComponent, conf)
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
      let d = this.dialog.open(AddCoffeeshopItemComponent, conf)
      d.afterClosed().subscribe((data) => {
        if (data != null) {
          this.getMenuMeals(this.SelectedMenu)
        }
      })
  }

  modifyMeal(meal:MEAL_COFFEESHOP) {
    let conf = new MatDialogConfig();
    conf.data = meal
    conf.width = "40%"
    let d = this.dialog.open(ModifyCoffeeshopMealComponent, conf)
    d.afterClosed().subscribe((data) => {
      if (data != null) {
        this.getMenuMeals(this.SelectedMenu)
      }
    })
  }

  async deleteMeal(meal:MEAL_COFFEESHOP) {
    let d = this.dialog.open(ConfermationDialogComponent)
    d.afterClosed().subscribe((data)=>{
      if (data != null) {
        let loading = this.dialog.open(LoadingDialogComponent)
        let url = AppComponent.apiUrlFacilities + "deleteCoffeeshopMeal"
        let params = new FormData()
        params.append("meal_id",meal.id.toString())
        params.append("my_token",AppComponent.MyToken)
        this.client.post<any>(url,params).subscribe({next:(result)=>{
          loading.close()
          if (result.result == "success") {
            let d = this.dialog.open(UserDialogComponent, { data: { title: "Meal Deleted", theMessage: "Meal Deleted Successfully"}})
            d.afterClosed().subscribe(()=>{
              this.getMenuMeals(this.SelectedMenu)
            })
          }
          else {
            this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "Meal Delete Failed " + result.error } })
          }
        },error:(e)=>{
          loading.close()
          this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "Meal Delete Failed " + e } })
        }})
      }
    })
  }

  showFullImage(image : any) {
    let conf = new MatDialogConfig()
    conf.data = image
    this.dialog.open(ShowFullImageComponent, conf)
  }

  async deleteMenu(menu:MENUE_COFFEESHOP) {
    let d = this.dialog.open(ConfermationDialogComponent)
    d.afterClosed().subscribe((data)=>{
      if (data != null) {
        let loading = this.dialog.open(LoadingDialogComponent)
        let url = AppComponent.apiUrlFacilities + "deleteCoffeeshopMenue"
        let params = new FormData()
        params.append("menue_id",menu.id.toString())
        params.append("my_token",AppComponent.MyToken)
        this.client.post<any>(url,params).subscribe({next:(result)=>{
          loading.close()
          if (result.result == "success") {
            let d = this.dialog.open(UserDialogComponent, { data: { title: "Menu Deleted", theMessage: "Menu Deleted Successfully"}})
            d.afterClosed().subscribe(()=>{
              this.getMenues()
            })
          }
          else {
            this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "Meal Delete Failed " + result.error } })
          }
        },error:(e)=>{
          loading.close()
          this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "Meal Delete Failed " + e } })
        }})
      }
    })
  }

  setLanguage() {
    let q = document.getElementById('menues')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 164) : null 
    let w = document.getElementById('addMenu')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 96) : null 
    let e = document.getElementById('meals')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 165) : null
    let r = document.getElementById('addMeal')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 100) : null
  }

}
