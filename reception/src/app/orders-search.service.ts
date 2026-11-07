import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { firstValueFrom } from 'rxjs';
import { AppComponent } from './app.component';

export interface OrdersFilter {
  building_id?: any;
  floor_id?: any;
  room_id?: any;
  /** Cleanup, Laundry, RoomService, Checkout, SOS... (service orders only) */
  order_type?: string;
}

/**
 * The searches of the orders of many rooms (a building, a floor, the whole hotel): one request to the server for the service orders and one for the
 * facility (restaurant) orders, whatever the number of rooms.
 */
@Injectable({ providedIn: 'root' })
export class OrdersSearchService {
  constructor(private http: HttpClient) {}

  /**
   * @param start,end  milliseconds
   * @param status     0 not done, 1 done, 2 both
   * @param which      which of the two kinds of orders to ask for
   */
  async search(filter: OrdersFilter, start: number, end: number, status: number, which: 'both' | 'service' | 'facility' = 'both'): Promise<{ orders: any[]; facilityOrders: any[] }> {
    const ask = async (route: string, withType: boolean): Promise<any[]> => {
      const params = new FormData();
      params.append('start_date', String(start));
      params.append('end_date', String(end));
      params.append('status', String(status));
      for (const key of ['building_id', 'floor_id', 'room_id'] as const) {
        if (filter[key]) {
          params.append(key, String(filter[key]));
        }
      }
      if (withType && filter.order_type) {
        params.append('order_type', filter.order_type);
      }
      params.append('my_token', AppComponent.MyToken);
      const result: any = await firstValueFrom(this.http.post(AppComponent.apiUrlReservation + route, params));
      if (!result || result.result !== 'success') {
        throw new Error((result && result.error && typeof result.error === 'string') ? result.error : 'The search failed');
      }
      return Array.isArray(result.orders) ? result.orders : [];
    };
    const orders = which === 'facility' ? [] : await ask('getServiceOrdersByAll', true);
    const facilityOrders = which === 'service' ? [] : await ask('getFacilityOrdersByAll', false);
    return { orders, facilityOrders };
  }

  /** The staff of the hotel, to show the name of the employee who answered an order. */
  async users(): Promise<any[]> {
    try {
      const result: any = await firstValueFrom(this.http.get(AppComponent.apiUrlUsers + 'getAllUsers'));
      return Array.isArray(result) ? result : [];
    } catch (e) {
      return [];
    }
  }
}
