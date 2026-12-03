import { Component } from '@angular/core';
import { AppComponent } from '../app.component';
import { ORDER_ITEM } from '../ORDER_ITEM';
import {CommonModule, Location} from '@angular/common';
import { HttpClient } from '@angular/common/http';
import { Router } from '@angular/router';
import { MatDialog, MatDialogConfig, MatDialogModule } from '@angular/material/dialog';
import { MessageDialogComponent } from '../message-dialog/message-dialog.component';
import { RoomComponent } from '../room/room.component';
import { LoadingDialogComponent } from '../loading-dialog/loading-dialog.component';
import { ShareLinkComponent } from '../share-link/share-link.component';
import { Texts } from '../Texts';

@Component({
  selector: 'app-restaurant-cart',
  templateUrl: './restaurant-cart.component.html',
  styleUrls: ['./restaurant-cart.component.css'],
  standalone: true,
  imports: [MatDialogModule, CommonModule]
})
export class RestaurantCartComponent {

  RoomNumber = localStorage.getItem("RoomNumber") || "0"
  ProjectName = AppComponent.ProjectName
  ReservationNumber = localStorage.getItem("ReservationId") || "0"
  GuestName = localStorage.getItem("GuestName") || ""
  Restaurant = AppComponent.SelectedRestaurant
  loading = 0
  OrderItems:ORDER_ITEM[] = []
  HotelName = ""
  LOGO = AppComponent.LOGO
  texts = new Texts()

  constructor
  (
    private client:HttpClient,
    private location:Location,
    public dialog:MatDialog,
    private router: Router,
  ) 
  {
    if (!AppComponent.SelectedRestaurant) {
      this.router.navigate(['roomPage'])
    }
    this.OrderItems = AppComponent.ORDER_ITEMS
    this.HotelName = AppComponent.HotelName
  }

  ngOnInit() {
    this.LOGO = AppComponent.ProjectVariables?.Logo || AppComponent.LOGO
  }

  goBack() {
    this.location.back()
  }

  lang(): string { return AppComponent.language }

  t(key: string): string { return this.texts.getText(key, AppComponent.language) }

  discountOf(item: ORDER_ITEM): number {
    const i: any = item.Item
    return Math.min(100, Math.max(0, Number(i.Discount != null && i.Discount != undefined ? i.Discount : i.descount) || 0))
  }

  unit(item: ORDER_ITEM): number { return AppComponent.unitPrice(item.Item) }

  getItemTotal(item:ORDER_ITEM) {
    return Math.round(item.Quantity * AppComponent.unitPrice(item.Item) * 100) / 100
  }

  getGeneralTotal() {
    let total = 0;
    this.OrderItems.forEach(item => {
      total = total + this.getItemTotal(item)
    })
    return Math.round(total * 100) / 100
  }

  sendOrder() {
    console.log("send order")
      let url = AppComponent.apiUrlFacility + "addRestaurantOrder"
      let params = new FormData()
      params.append("room_id",AppComponent.Selected_ROOM.id)
      params.append("facility_id",this.Restaurant.id.toString())
      params.append("countItems",AppComponent.ORDER_ITEMS.length.toString())
      for (let i =0 ; i<AppComponent.ORDER_ITEMS.length;i++) {
        params.append("itemNo"+i ,AppComponent.ORDER_ITEMS[i].Item.id.toString())
        if (AppComponent.ORDER_ITEMS[i].Item.Name != null && AppComponent.ORDER_ITEMS[i].Item.Name != undefined) {
          params.append("name"+i , AppComponent.ORDER_ITEMS[i].Item.Name)
        }
        else {
          params.append("name"+i , AppComponent.ORDER_ITEMS[i].Item.name)
        }
        if (AppComponent.ORDER_ITEMS[i].Item.Desc != null && AppComponent.ORDER_ITEMS[i].Item.Desc != undefined) {
          params.append("desc"+i , AppComponent.ORDER_ITEMS[i].Item.Desc)
        }
        else {
          params.append("desc"+i , AppComponent.ORDER_ITEMS[i].Item.desc)
        }
        params.append("quantity"+i ,AppComponent.ORDER_ITEMS[i].Quantity.toString())
        if (AppComponent.ORDER_ITEMS[i].Item.Price != null && AppComponent.ORDER_ITEMS[i].Item.Price != undefined) {
          params.append("price"+i ,AppComponent.ORDER_ITEMS[i].Item.Price.toString())
        }
        else {
          params.append("price"+i ,AppComponent.ORDER_ITEMS[i].Item.price.toString())
        }
        params.append("total"+i ,this.getItemTotal(AppComponent.ORDER_ITEMS[i]).toString())
    }
    params.append("total",this.getGeneralTotal().toString())
    this.loading = 1.0
    this.client.post(url,params).subscribe({next:(result)=>{
      this.loading = 0
      console.log(result)
      let x = JSON.stringify(result)
      let y = JSON.parse(x)
      if (y.result == "success") {
        let dcon = new MatDialogConfig()
        dcon.data = {"title":"Done","message":"order sent successfully"}
        dcon.width = "50%"
        this.dialog.open(MessageDialogComponent,dcon)
        let time = Date.now()
        RoomComponent.RestaurantRef.set(time)
        if (y.order && y.order.id) {
          AppComponent.MY_OPEN_ORDERS.push({ id: y.order.id, total: y.order.total, time: time })
        }
        for (let i=0;i<AppComponent.ORDER_ITEMS.length;i++) {
          AppComponent.RESTAURANT_ORDER.push(AppComponent.ORDER_ITEMS[i])
        }
        AppComponent.ORDER_ITEMS = []
        this.OrderItems = []
      }
    },error:(error)=>{
      this.loading = 0
      let dcon = new MatDialogConfig()
      dcon.data = {"title":"Error","message":error}
      dcon.width = "50%"
      this.dialog.open(MessageDialogComponent,dcon)
      console.log(error)
    }})
  }

  get openOrders() {
    return AppComponent.MY_OPEN_ORDERS
  }

  // the guest takes back an order that the restaurant has not served yet
  cancelOrder(order: { id: number, total: number, time: number }) {
    if (typeof window !== 'undefined' && !window.confirm('Cancel this order?')) {
      return
    }
    let params = new FormData()
    params.append("order_id", order.id.toString())
    this.loading = 1.0
    this.client.post(AppComponent.apiUrlFacility + "cancelRestOrder", params).subscribe({next:(result:any)=>{
      this.loading = 0
      let dcon = new MatDialogConfig()
      dcon.width = "50%"
      if (result.result == "success") {
        AppComponent.MY_OPEN_ORDERS = AppComponent.MY_OPEN_ORDERS.filter(o => o.id != order.id)
        dcon.data = {"title":"Done","message":"the order was cancelled"}
      }
      else {
        // an order that was already served is not cancelled and leaves the list
        AppComponent.MY_OPEN_ORDERS = AppComponent.MY_OPEN_ORDERS.filter(o => o.id != order.id)
        dcon.data = {"title":"Not cancelled","message": result.error || "the order could not be cancelled"}
      }
      this.dialog.open(MessageDialogComponent, dcon)
    },error:(error)=>{
      this.loading = 0
      let dcon = new MatDialogConfig()
      dcon.data = {"title":"Error","message":error}
      dcon.width = "50%"
      this.dialog.open(MessageDialogComponent, dcon)
    }})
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
