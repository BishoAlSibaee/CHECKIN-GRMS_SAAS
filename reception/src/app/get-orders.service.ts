import { Injectable } from '@angular/core';
import { HttpClient, HttpHandler } from '@angular/common/http';

@Injectable({
  providedIn: 'root',
})
export class GetOrdersService {
  url: string =
    'https://bait-elmoneh.online/hotel-service/getServiceOrdersReception.php?dep=';
  orders: any[] = []
  //body: any[];
  constructor(private http: HttpClient) {}

  getOrders(dep: string) {
    let theurl = this.url + dep;
    /* let x = this.http
      .get(theurl)
      .toPromise()
      .then(
        (data) => {
          console.log('response ' + data);
          console.log('dep ' + theurl);
          let arr = JSON.stringify(data);
          if (arr !== '0') {
            this.orders = JSON.parse(arr);
          }
        },
        (err) => {
          console.log(err.error);
        }
      );*/
    return this.http.get(theurl);
  }
}
