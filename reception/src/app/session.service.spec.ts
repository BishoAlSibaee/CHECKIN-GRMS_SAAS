import { TestBed } from '@angular/core/testing';
import { HttpClientTestingModule, HttpTestingController } from '@angular/common/http/testing';
import { AngularFireAuth } from '@angular/fire/compat/auth';
import { SessionService } from './session.service';
import { AppComponent } from './app.component';

describe('SessionService', () => {
  let service: SessionService;
  let backend: HttpTestingController;
  let auth: jasmine.SpyObj<AngularFireAuth>;

  beforeEach(() => {
    auth = jasmine.createSpyObj('AngularFireAuth', ['signInWithCustomToken', 'signOut']);
    auth.signInWithCustomToken.and.returnValue(Promise.resolve({} as any));
    auth.signOut.and.returnValue(Promise.resolve());
    TestBed.configureTestingModule({
      imports: [HttpClientTestingModule],
      providers: [{ provide: AngularFireAuth, useValue: auth }],
    });
    service = TestBed.inject(SessionService);
    backend = TestBed.inject(HttpTestingController);
    AppComponent.applyConfig({ subDomain: 'sham', domain: 'example.test', hotel: 'Sham', hotelId: '1', hotelSlug: 'sham' });
    AppComponent.MyToken = 'TOKEN-1';
  });

  afterEach(() => {
    backend.verify();
    AppComponent.MyToken = undefined as any;
  });

  it('asks the server for the Firebase token and signs in with it', async () => {
    const done = service.startFirebase();
    backend.expectOne('https://sham.example.test/api/users/firebaseToken').flush({ result: 'success', token: 'CUSTOM', hotel: 'Sham' });
    await done;

    expect(auth.signInWithCustomToken).toHaveBeenCalledWith('CUSTOM');
  });

  it('does not sign in when the server refuses, and says why', async () => {
    const done = service.startFirebase();
    backend.expectOne('https://sham.example.test/api/users/firebaseToken').flush({ result: 'failed', error: 'the database service is not set up on the server' }, { status: 503, statusText: 'Service Unavailable' });

    await expectAsync(done).toBeRejected();
    expect(auth.signInWithCustomToken).not.toHaveBeenCalled();
  });

  it('does not sign in with an answer that has no token', async () => {
    const done = service.startFirebase();
    backend.expectOne('https://sham.example.test/api/users/firebaseToken').flush({ result: 'success' });

    await expectAsync(done).toBeRejectedWithError(/token/);
    expect(auth.signInWithCustomToken).not.toHaveBeenCalled();
  });

  it('on the end of a login leaves Firebase, and the server too when asked', async () => {
    const fetchSpy = spyOn(window, 'fetch').and.returnValue(Promise.resolve(new Response('{}')));

    await service.end(false);
    expect(auth.signOut).toHaveBeenCalledTimes(1);
    expect(fetchSpy).not.toHaveBeenCalled();

    await service.end(true);
    expect(auth.signOut).toHaveBeenCalledTimes(2);
    const [url, options] = fetchSpy.calls.mostRecent().args as [string, RequestInit];
    expect(url).toBe('https://sham.example.test/api/users/logout');
    expect((options.headers as any).Authorization).toBe('Bearer TOKEN-1');
    expect((options.headers as any)['X-Hotel']).toBe('sham');
    expect(options.keepalive).toBeTrue();
  });

  it('leaving Firebase never fails the caller', async () => {
    auth.signOut.and.returnValue(Promise.reject(new Error('no user')));
    await expectAsync(service.end(false)).toBeResolved();
  });
});
