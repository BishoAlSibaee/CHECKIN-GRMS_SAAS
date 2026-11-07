import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { AngularFireAuth } from '@angular/fire/compat/auth';
import { firstValueFrom } from 'rxjs';
import { AppComponent } from './app.component';

const TOKEN_KEY = 'GuestToken';

/**
 * The login of the guest to the server and to Firebase.
 *
 * The guest logs in with the mobile and the code of the SMS and gets a token for his stay (it is kept on the phone, so a page that is
 * opened again does not ask for the code). The Realtime Database is closed: with that token the app asks the server for a Firebase custom
 * token (it carries the rooms of the guest) and signs in with it. The custom token is good for an hour, so it is asked again before that;
 * the server gives nothing to a guest whose stay is over.
 */
@Injectable({ providedIn: 'root' })
export class SessionService {
  private renewal: any = null;
  private started: Promise<void> | null = null;

  constructor(private http: HttpClient, private auth: AngularFireAuth) {}

  /** The token kept from the last visit (to AppComponent.MyToken), or false when there is none. */
  restore(): boolean {
    try {
      const token = typeof localStorage !== 'undefined' ? localStorage.getItem(TOKEN_KEY) : null;
      if (token) {
        AppComponent.MyToken = token;
        return true;
      }
    } catch (e) {
      // no storage: the guest logs in each time
    }
    return false;
  }

  keep(token: string) {
    AppComponent.MyToken = token;
    try {
      localStorage.setItem(TOKEN_KEY, token);
    } catch (e) {
      // no storage
    }
  }

  /** Signs in to Firebase if that was not done yet (the login and a page that is opened again both call it). */
  ensureFirebase(): Promise<void> {
    if (this.started == null) {
      this.started = this.startFirebase().catch((e) => {
        this.started = null;
        throw e;
      });
    }
    return this.started;
  }

  /** Asks the server for the Firebase token and signs in. Throws when Firebase can not be reached. */
  async startFirebase(): Promise<void> {
    const answer: any = await firstValueFrom(this.http.post(AppComponent.apiUrlReservation + 'guestFirebaseToken', new FormData()));
    if (!answer || answer.result !== 'success' || !answer.token) {
      throw new Error((answer && answer.error) || 'The server did not give a token for the database');
    }
    await this.auth.signInWithCustomToken(answer.token);
    // asked again a little before the hour is over
    if (this.renewal) {
      clearTimeout(this.renewal);
    }
    this.renewal = setTimeout(() => this.startFirebase().catch(() => {}), Math.max(60, (answer.expires_in || 3600) - 300) * 1000);
  }

  /** Leaves Firebase and forgets the token. */
  async end(): Promise<void> {
    if (this.renewal) {
      clearTimeout(this.renewal);
      this.renewal = null;
    }
    AppComponent.MyToken = undefined as any;
    this.started = null;
    try {
      localStorage.removeItem(TOKEN_KEY);
      localStorage.removeItem('ReservationId');
    } catch (e) {
      // no storage
    }
    try {
      await this.auth.signOut();
    } catch (e) {
      // nothing to leave
    }
  }
}
