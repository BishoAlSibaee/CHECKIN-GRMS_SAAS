import { TestBed } from '@angular/core/testing';
import { HttpClientTestingModule, HttpTestingController } from '@angular/common/http/testing';
import { OrdersSearchService } from './orders-search.service';
import { AppComponent } from './app.component';

describe('OrdersSearchService', () => {
  let service: OrdersSearchService;
  let backend: HttpTestingController;
  const api = 'https://sham.example.test/api';

  beforeEach(() => {
    TestBed.configureTestingModule({ imports: [HttpClientTestingModule] });
    service = TestBed.inject(OrdersSearchService);
    backend = TestBed.inject(HttpTestingController);
    AppComponent.applyConfig({ subDomain: 'sham', domain: 'example.test', hotel: 'Sham', hotelId: '1' });
    AppComponent.MyToken = 'TOKEN-1';
  });

  afterEach(() => {
    backend.verify();
    AppComponent.MyToken = undefined as any;
  });

  it('asks once for the service orders and once for the facility orders, whatever the number of rooms', async () => {
    const done = service.search({ building_id: 5 }, 1000, 2000, 2);
    await Promise.resolve();
    const first = backend.expectOne(api + '/reservations/getServiceOrdersByAll');
    const body = first.request.body as FormData;
    expect(body.get('building_id')).toBe('5');
    expect(body.get('start_date')).toBe('1000');
    expect(body.get('end_date')).toBe('2000');
    expect(body.get('status')).toBe('2');
    expect(body.get('my_token')).toBe('TOKEN-1');
    first.flush({ result: 'success', orders: [{ id: 1, roomNumber: 101 }], error: '' });
    await new Promise((r) => setTimeout(r));
    const second = backend.expectOne(api + '/reservations/getFacilityOrdersByAll');
    expect((second.request.body as FormData).has('order_type')).toBeFalse();
    second.flush({ result: 'success', orders: '', error: '' });

    const found = await done;
    expect(found.orders.length).toBe(1);
    expect(found.facilityOrders).toEqual([]);
  });

  it('asks for the kind of order and for one kind of orders only when told so', async () => {
    const done = service.search({ floor_id: 3, order_type: 'Laundry' }, 1, 2, 0, 'service');
    await Promise.resolve();
    const req = backend.expectOne(api + '/reservations/getServiceOrdersByAll');
    expect((req.request.body as FormData).get('order_type')).toBe('Laundry');
    expect((req.request.body as FormData).get('floor_id')).toBe('3');
    expect((req.request.body as FormData).has('building_id')).toBeFalse();
    req.flush({ result: 'success', orders: [], error: '' });
    const found = await done;
    expect(found.orders).toEqual([]);
    backend.expectNone(api + '/reservations/getFacilityOrdersByAll');
  });

  it('says why when the server refuses the search', async () => {
    const done = service.search({ room_id: 99 }, 1, 2, 0, 'facility');
    await Promise.resolve();
    backend.expectOne(api + '/reservations/getFacilityOrdersByAll').flush({ result: 'failed', orders: '', error: 'room id 99 is unavailable' });
    await expectAsync(done).toBeRejectedWithError('room id 99 is unavailable');
  });

  it('reads the staff of the hotel, and gives an empty list when it can not', async () => {
    const ok = service.users();
    backend.expectOne(api + '/users/getAllUsers').flush([{ jobNumber: 1001, name: 'Ali' }]);
    expect((await ok)[0].name).toBe('Ali');

    const refused = service.users();
    backend.expectOne(api + '/users/getAllUsers').flush({}, { status: 403, statusText: 'Forbidden' });
    expect(await refused).toEqual([]);
  });
});
