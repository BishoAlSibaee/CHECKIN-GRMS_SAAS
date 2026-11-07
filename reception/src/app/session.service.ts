import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { AngularFireAuth } from '@angular/fire/compat/auth';
import { firstValueFrom } from 'rxjs';
import { AppComponent } from './app.component';

/**
 * The login of the user to the server and to Firebase.
 *
 * The Realtime Database is closed: after the login on the server the app asks the server for a Firebase custom token
 * (it carries the hotel and the department of the user) and signs in to Firebase with it. The rules of the database read the token.
 */
@Injectable({ providedIn: 'root' })
export class SessionService {
  constructor(private http: HttpClient, private auth: AngularFireAuth) {}

  /** Call it after the server accepted the login (AppComponent.MyToken is set). Throws when Firebase can not be reached. */
  async startFirebase(): Promise<void> {
    const answer: any = await firstValueFrom(this.http.post(AppComponent.apiUrlUsers + 'firebaseToken', new FormData()));
    if (!answer || answer.result !== 'success' || !answer.token) {
      throw new Error((answer && answer.error) || 'The server did not give a token for the database');
    }
    await this.auth.signInWithCustomToken(answer.token);
  }

  /** Leaves Firebase. With serverToo the login on the server is ended as well (best effort: it is also used when the page is closing). */
  async end(serverToo: boolean = false): Promise<void> {
    if (serverToo && AppComponent.MyToken && AppComponent.apiBase) {
      const headers: any = { Authorization: 'Bearer ' + AppComponent.MyToken };
      if (AppComponent.hotelSlug) {
        headers['X-Hotel'] = AppComponent.hotelSlug;
      }
      // keepalive lets the request finish after the page is gone
      fetch(AppComponent.apiUrlUsers + 'logout', { method: 'POST', headers, keepalive: true }).catch(() => {});
    }
    try {
      await this.auth.signOut();
    } catch (e) {
      // nothing to leave
    }
  }
}
