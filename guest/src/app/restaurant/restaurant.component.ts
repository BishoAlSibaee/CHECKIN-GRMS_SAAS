import { Component } from '@angular/core';
import { AppComponent } from '../app.component';
import { Router } from '@angular/router';
import { MatDialog, MatDialogConfig, MatDialogModule } from '@angular/material/dialog';
import { HttpClient } from '@angular/common/http';
import { RESTAURANT_MENU } from '../RESTAURANT_MENU';
import { RESTAURANT_MENU_ITEM } from '../RESTAURANT_MENU_ITEM';
import { CommonModule, Location } from '@angular/common';
import { ItemDialogComponent } from '../item-dialog/item-dialog.component';
import { DialogConfig } from '@angular/cdk/dialog';
import { ORDER_ITEM } from '../ORDER_ITEM';
import { FACILITY } from '../FACILITY';
import { ConfermationDialogComponent } from '../confermation-dialog/confermation-dialog.component';
import { LoadingDialogComponent } from '../loading-dialog/loading-dialog.component';
import { Texts } from '../Texts';
import { ShareLinkComponent } from '../share-link/share-link.component';

@Component({
  selector: 'app-restaurant',
  templateUrl: './restaurant.component.html',
  styleUrls: ['./restaurant.component.css'],
  standalone: true,
  imports: [MatDialogModule, CommonModule]
})
export class RestaurantComponent {

  RoomNumber = localStorage.getItem("RoomNumber") || "0"
  ProjectName = AppComponent.ProjectName
  ReservationNumber = localStorage.getItem("ReservationId") || "0"
  GuestName = localStorage.getItem("GuestName") || ""
  Restaurant = AppComponent.SelectedRestaurant
  Menues: RESTAURANT_MENU[] = []
  Items: RESTAURANT_MENU_ITEM[] = []
  SELECTED_MENU: RESTAURANT_MENU
  menuesVisible = true
  itemsVisible = false
  OrderItemsCount = 0
  ORDER_ITEMS: ORDER_ITEM[]
  ItemsCount = 0
  loading = 0
  LOGO = AppComponent.LOGO
  HotelName = ""
  welcomeText: string = ""
  texts

  constructor(
    private router: Router,
    public dialog: MatDialog,
    private client: HttpClient,
    private location: Location
  ) {
    if (!AppComponent.SelectedRestaurant) {
      this.router.navigate(['roomPage'])
    }
    this.SELECTED_MENU = new RESTAURANT_MENU(0, 0, "", "", "", "")
    this.ORDER_ITEMS = AppComponent.ORDER_ITEMS
    this.ItemsCount = AppComponent.ORDER_ITEMS.length
    this.texts = new Texts()
    this.HotelName = AppComponent.HotelName
  }

  ngOnInit() {
    if (!this.Restaurant) {
      return
    }
    if (this.Restaurant.TypeId == 1) {
      this.getRestaurantMenues()
    }
    else if (this.Restaurant.TypeId == 3) {
      this.getCoffeeshopMenues()
    }
    this.LOGO = AppComponent.ProjectVariables?.Logo || AppComponent.LOGO
    this.welcomeText = this.texts.getText("welcomeTo", AppComponent.language)
  }

  goBack() {
    this.location.back()
  }

  getRestaurantMenues() {
    let url = AppComponent.apiUrlFacility + "getRestaurantMenuesForRoom"
    let params = new FormData()
    params.append("facility_id", this.Restaurant.id.toString())
    this.loading = 1.0
    this.client.post<any>(url, params).subscribe({
      next: (result) => {
        this.loading = 0
        console.log(result)
        if (result != null) {
          let x = JSON.stringify(result)
          let y = JSON.parse(x)
          if (y.result == "success") {
            let xx = JSON.stringify(y.menues)
            let yy = JSON.parse(xx)
            this.Menues = yy
            if (this.Menues.length > 0) { this.goToMenuItems(this.Menues[0]) }
          }
          console.log(this.Menues)
        }
      }, error: (error) => {
        this.loading = 0
        console.log(error)
      }
    })
  }

  getCoffeeshopMenues() {
    console.log("coffeeshop menues")
    let url = AppComponent.apiUrlFacility + "getCoffeeShopMenuesForRoom"
    let params = new FormData()
    params.append("facility_id", this.Restaurant.id.toString())
    this.loading = 1.0
    this.client.post<any>(url, params).subscribe({
      next: (result) => {
        this.loading = 0
        console.log(result)
        if (result != null) {
          let x = JSON.stringify(result)
          let y = JSON.parse(x)
          if (y.result == "success") {
            let xx = JSON.stringify(y.menues)
            let yy = JSON.parse(xx)
            this.Menues = yy
            if (this.Menues.length > 0) { this.goToMenuItems(this.Menues[0]) }
          }
          console.log(this.Menues)
        }
      }, error: (error) => {
        this.loading = 0
        console.log(error)
      }
    })
  }


  goToMenuItems(menu: RESTAURANT_MENU) {
    if (this.Restaurant.TypeId == 1) {
      this.SELECTED_MENU = menu
      let url = AppComponent.apiUrlFacility + "getRestaurantMenueMealsForRoom"
      let params = new FormData()
      params.append("facility_id", this.Restaurant.id.toString())
      params.append("menue_id", menu.id.toString())
      this.loading = 1.0
      this.client.post<any>(url, params).subscribe({
        next: (result) => {
          this.loading = 0
          console.log(result)
          if (result != null) {
            let x = JSON.stringify(result)
            let y = JSON.parse(x)
            if (y.result == "success") {
              let xx = JSON.stringify(y.meals)
              let yy = JSON.parse(xx)
              this.Items = yy
              this.menuesVisible = false
              this.itemsVisible = true
            }
            console.log(this.Items)
          }
        }, error: (error) => {
          this.loading = 0
          console.log(error)
        }
      })
    }
    else if (this.Restaurant.TypeId == 3) {
      this.SELECTED_MENU = menu
      let url = AppComponent.apiUrlFacility + "getCoffeShopMenueMealsForRoom"
      let params = new FormData()
      params.append("facility_id", this.Restaurant.id.toString())
      params.append("menue_id", menu.id.toString())
      this.loading = 1.0
      this.client.post<any>(url, params).subscribe({
        next: (result) => {
          this.loading = 0
          console.log(result)
          if (result != null) {
            let x = JSON.stringify(result)
            let y = JSON.parse(x)
            if (y.result == "success") {
              let xx = JSON.stringify(y.meals)
              let yy = JSON.parse(xx)
              this.Items = yy
              this.menuesVisible = false
              this.itemsVisible = true
            }
            console.log(this.Items)
          }
        }, error: (error) => {
          this.loading = 0
          console.log(error)
        }
      })
    }

  }

  itemClicked(item: RESTAURANT_MENU_ITEM) {
    let dcon = new MatDialogConfig
    dcon.data = item
    dcon.width = "80%"
    let d = this.dialog.open(ItemDialogComponent, dcon)
    d.afterClosed().subscribe({
      next: (result) => {
        if (result != null) {
          let orderItem = new ORDER_ITEM(item, result)
          if (AppComponent.ORDER_ITEMS.length > 0) {
            if (AppComponent.ORDER_ITEMS[0].Item.facility_id == item.facility_id) {
              AppComponent.ORDER_ITEMS.push(orderItem)
              this.ItemsCount = AppComponent.ORDER_ITEMS.length
            }
            else {
              //show confermation dialog to remove old items
              let dcon = new MatDialogConfig()
              dcon.data = { "message": "you have items from " + FACILITY.searchFacility(AppComponent.Facilities, AppComponent.ORDER_ITEMS[0].Item.facility_id)?.Name + " you can not add items from 2 deferent restaurants", "title": "defrent restaurant ." }
              dcon.width = "60%"
              let d = this.dialog.open(ConfermationDialogComponent, dcon)
              d.afterClosed().subscribe({
                next: (result) => {
                  if (result == 0) {

                  }
                  else if (result == 1) {
                    AppComponent.ORDER_ITEMS = []
                    AppComponent.ORDER_ITEMS.push(orderItem)
                    this.ItemsCount = AppComponent.ORDER_ITEMS.length
                  }
                  console.log(AppComponent.ORDER_ITEMS.length)
                }, error: (error) => {

                }
              })
            }
          }
          else {
            AppComponent.ORDER_ITEMS.push(orderItem)
            this.ItemsCount = AppComponent.ORDER_ITEMS.length
          }

        }
      }, error: (error) => {

      }
    })
  }

  lang(): string { return AppComponent.language }

  t(key: string): string { return this.texts.getText(key, AppComponent.language) }

  unitPrice(item: any): number { return AppComponent.unitPrice(item) }

  // the discount of an item in percent (0 when there is none)
  discount(item: any): number {
    return Math.min(100, Math.max(0, Number(item.Discount != null && item.Discount != undefined ? item.Discount : item.descount) || 0))
  }

  listPrice(item: any): number { return Number(item.Price != null && item.Price != undefined ? item.Price : item.price) }

  cartTotal(): number {
    let total = 0
    AppComponent.ORDER_ITEMS.forEach(i => { total += i.Quantity * AppComponent.unitPrice(i.Item) })
    return Math.round(total * 100) / 100
  }

  goToCart() {
    if (AppComponent.ORDER_ITEMS.length == 0) {
      let dcon = new MatDialogConfig()
      dcon.data = { "message": "no items added", "title": "no items" }
      dcon.width = "60%"
      let d = this.dialog.open(ConfermationDialogComponent, dcon)
      return
    }
    this.router.navigate(['cart'])
  }

  setLanguageEnglish() {
    if (typeof localStorage !== 'undefined') {
      window.localStorage.setItem("language", "en")
    }
    AppComponent.language = "en"
  }

  setLanguageArabic() {
    if (typeof localStorage !== 'undefined') {
      window.localStorage.setItem("language", "ar")
    }
    AppComponent.language = "ar"
  }

  shareLink() {
    this.dialog.open(ShareLinkComponent)
  }
}
