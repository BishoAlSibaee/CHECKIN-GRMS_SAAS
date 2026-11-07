import { Injectable } from '@angular/core';
import { AngularFireMessaging } from '@angular/fire/compat/messaging';
import { BehaviorSubject } from 'rxjs';
import { HttpClient } from '@angular/common/http';
import { MainPageComponent } from '../Pages/main-page/main-page.component';
import { AppComponent } from '../app.component';

@Injectable()
export class MessagingService {
  currentMessage = new BehaviorSubject(null);
  public checkoutcounts:number = 0
  public roomservicecount: any
  public laundrycount: any
  public cleanupcount: any
  public soscount: any
  public restaurantcount: any
  tt:any
  constructor(
    private angularFireMessaging: AngularFireMessaging, 
    public client: HttpClient) {
      this.angularFireMessaging.messages.subscribe((message) => {
          
      })
    // this.angularFireMessaging.messaging.subscribe(
    //   (_messaging) => {
    //     _messaging.onMessage = _messaging.onMessage.bind(_messaging);
    //     _messaging.onTokenRefresh = _messaging.onTokenRefresh.bind(_messaging);
    //   }
    // )
  }

  // The counters of the orders are filled by the main page from the server (see MainPageComponent). The browser push of the old system
  // (requestPermission, receiveMessage, updateToken, getCheckOutOrders) called the old PHP pages and was not used by any screen: it was removed,
  // a new notification system will take its place.
}