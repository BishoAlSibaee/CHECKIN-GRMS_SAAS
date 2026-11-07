import { TestBed } from '@angular/core/testing';
import { HttpClient, HTTP_INTERCEPTORS } from '@angular/common/http';
import { HttpClientTestingModule, HttpTestingController } from '@angular/common/http/testing';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { ApiInterceptor } from './api.interceptor';
import { AppComponent } from './app.component';
import { SessionService } from './session.service';

describe('ApiInterceptor', () => {
  let http: HttpClient;
  let backend: HttpTestingController;
  let dialog: jasmine.SpyObj<MatDialog>;
  let router: jasmine.SpyObj<Router>;
  let session: jasmine.SpyObj<SessionService>;
  const api = 'https://sham.example.test';

  beforeEach(() => {
    dialog = jasmine.createSpyObj('MatDialog', ['open']);
    router = jasmine.createSpyObj('Router', ['navigate']);
    router.navigate.and.returnValue(Promise.resolve(true));
    session = jasmine.createSpyObj('SessionService', ['end']);
    TestBed.configureTestingModule({
      imports: [HttpClientTestingModule],
      providers: [
        { provide: HTTP_INTERCEPTORS, useClass: ApiInterceptor, multi: true },
        { provide: MatDialog, useValue: dialog },
        { provide: Router, useValue: router },
        { provide: SessionService, useValue: session },
      ],
    });
    http = TestBed.inject(HttpClient);
    backend = TestBed.inject(HttpTestingController);
    AppComponent.applyConfig({ subDomain: 'sham', domain: 'example.test', hotel: 'Sham', hotelId: '1', hotelSlug: 'sham' });
    AppComponent.MyToken = 'TOKEN-1';
  });

  afterEach(() => {
    backend.verify();
    AppComponent.MyToken = undefined as any;
  });

  it('puts the token and the hotel on the requests to the server of the hotel', () => {
    http.post(AppComponent.apiUrlReservation + 'addClient', {}).subscribe();
    const req = backend.expectOne(api + '/api/reservations/addClient');
    expect(req.request.headers.get('Authorization')).toBe('Bearer TOKEN-1');
    expect(req.request.headers.get('X-Hotel')).toBe('sham');
    req.flush({});
  });

  it('sends no hotel header when the configuration names none, and no token before the login', () => {
    AppComponent.applyConfig({ subDomain: 'sham', domain: 'example.test', hotel: 'Sham', hotelId: '1' });
    AppComponent.MyToken = undefined as any;
    http.post(AppComponent.apiUrlUsers + 'login', {}).subscribe();
    const req = backend.expectOne(api + '/api/users/login');
    expect(req.request.headers.has('Authorization')).toBeFalse();
    expect(req.request.headers.has('X-Hotel')).toBeFalse();
    req.flush({});
  });

  it('does not touch the requests to other services', () => {
    http.get('https://other.example.test/getOrders.php').subscribe();
    const req = backend.expectOne('https://other.example.test/getOrders.php');
    expect(req.request.headers.has('Authorization')).toBeFalse();
    expect(req.request.headers.has('X-Hotel')).toBeFalse();
    req.flush({});
  });

  it('takes an address of the server given in the configuration', () => {
    AppComponent.applyConfig({ subDomain: '', domain: '', apiBase: 'https://api.example.test/', hotel: 'Sham', hotelId: '1', hotelSlug: 'sham' });
    expect(AppComponent.apiUrlFacilities).toBe('https://api.example.test/api/facilitys/');
    http.get(AppComponent.apiUrlFacilities + 'getfacilitys').subscribe();
    backend.expectOne('https://api.example.test/api/facilitys/getfacilitys').flush([]);
  });

  it('on 401 forgets the token, says so and goes to the login', async () => {
    http.post(AppComponent.apiUrlReservation + 'addClient', {}).subscribe({ error: () => {} });
    backend.expectOne(api + '/api/reservations/addClient').flush({ result: 'failed' }, { status: 401, statusText: 'Unauthorized' });
    await Promise.resolve();

    expect(AppComponent.MyToken).toBeUndefined();
    expect(router.navigate).toHaveBeenCalledWith(['/login']);
    expect(dialog.open).toHaveBeenCalledTimes(1);
    // and leaves Firebase: its session belonged to that login
    expect(session.end).toHaveBeenCalledWith(false);
  });

  it('a wrong password at the login is not a lost session', () => {
    http.post(AppComponent.apiUrlUsers + 'login', {}).subscribe({ error: () => {} });
    backend.expectOne(api + '/api/users/login').flush({}, { status: 401, statusText: 'Unauthorized' });

    expect(router.navigate).not.toHaveBeenCalled();
    expect(dialog.open).not.toHaveBeenCalled();
  });

  it('on 403 and 429 says so, once for a burst of requests', () => {
    for (let i = 0; i < 4; i++) {
      http.get(AppComponent.apiUrlReservation + 'getLogo').subscribe({ error: () => {} });
    }
    const all = backend.match(api + '/api/reservations/getLogo');
    all[0].flush({}, { status: 403, statusText: 'Forbidden' });
    all[1].flush({}, { status: 429, statusText: 'Too Many Requests' });
    all[2].flush({}, { status: 403, statusText: 'Forbidden' });
    all[3].flush({}, { status: 500, statusText: 'Server Error' });

    expect(dialog.open).toHaveBeenCalledTimes(1);
    expect(router.navigate).not.toHaveBeenCalled();
  });

  it('the error still reaches the screen that asked', (done) => {
    http.get(AppComponent.apiUrlReservation + 'getLogo').subscribe({
      error: (e) => {
        expect(e.status).toBe(403);
        done();
      },
    });
    backend.expectOne(api + '/api/reservations/getLogo').flush({}, { status: 403, statusText: 'Forbidden' });
  });
});
