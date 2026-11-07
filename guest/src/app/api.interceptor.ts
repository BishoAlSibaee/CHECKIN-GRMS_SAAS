import { Injectable, Injector } from '@angular/core';
import { HttpErrorResponse, HttpEvent, HttpHandler, HttpInterceptor, HttpRequest } from '@angular/common/http';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { Observable, throwError } from 'rxjs';
import { catchError } from 'rxjs/operators';
import { AppComponent } from './app.component';
import { MessageDialogComponent } from './message-dialog/message-dialog.component';
import { SessionService } from './session.service';

/**
 * Every request to the server of the hotel:
 *  - carries the token of the guest as "Authorization: Bearer"
 *  - names the hotel (X-Hotel) when the configuration says so
 *  - is answered in one place when the server refuses it: 401 the stay is over or the login is gone, 403 not allowed, 429 too many requests
 * The requests to other services (QR codes...) are not touched.
 */
@Injectable()
export class ApiInterceptor implements HttpInterceptor {
  private lastDialog = 0;
  private leaving = false;

  constructor(private injector: Injector) {}

  intercept(req: HttpRequest<any>, next: HttpHandler): Observable<HttpEvent<any>> {
    if (!this.isApi(req.url)) {
      return next.handle(req);
    }

    let headers = req.headers;
    if (AppComponent.MyToken && !headers.has('Authorization')) {
      headers = headers.set('Authorization', 'Bearer ' + AppComponent.MyToken);
    }
    if (AppComponent.hotelSlug) {
      headers = headers.set('X-Hotel', AppComponent.hotelSlug);
    }

    return next.handle(req.clone({ headers })).pipe(
      catchError((error: any) => {
        if (error instanceof HttpErrorResponse) {
          this.refused(error, req);
        }
        return throwError(() => error);
      })
    );
  }

  private isApi(url: string): boolean {
    return !!AppComponent.apiBase && url.startsWith(AppComponent.apiBase + '/api/');
  }

  private refused(error: HttpErrorResponse, req: HttpRequest<any>) {
    // a wrong code is answered by the login itself
    if (error.status === 401 && !req.url.endsWith('/reservations/login')) {
      this.sessionEnded();
    } else if (error.status === 403) {
      this.tell('Not allowed', 'You are not allowed to do this.');
    } else if (error.status === 429 && !req.url.endsWith('/reservations/login')) {
      this.tell('Too many requests', 'Please wait a moment and try again.');
    }
  }

  private sessionEnded() {
    if (this.leaving) {
      return;
    }
    this.leaving = true;
    this.injector.get(SessionService).end();
    const router = this.injector.get(Router);
    router.navigate(['/login']).finally(() => (this.leaving = false));
  }

  // one message at a time: a screen that sends ten requests would open ten dialogs
  private tell(title: string, message: string) {
    const now = Date.now();
    if (now - this.lastDialog < 3000) {
      return;
    }
    this.lastDialog = now;
    this.injector.get(MatDialog).open(MessageDialogComponent, { data: { title: title, message: message } });
  }
}
