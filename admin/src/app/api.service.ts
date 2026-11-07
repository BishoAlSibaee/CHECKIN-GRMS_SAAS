import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { Router } from '@angular/router';
import { firstValueFrom } from 'rxjs';
import { AuthService } from './auth.service';
import { Config } from './config';

export interface ApiResult<T = any> {
  ok: boolean;
  status: number;
  data: T;
  error: string;
}

/**
 * Every call to /api/admin: the token of the session goes in Authorization, a 401 sends the operator to the login, and an error comes back
 * as a result (never an exception) with the message of the server.
 */
@Injectable({ providedIn: 'root' })
export class ApiService {
  private http = inject(HttpClient);
  private auth = inject(AuthService);
  private router = inject(Router);

  get<T = any>(path: string): Promise<ApiResult<T>> {
    return this.call('GET', path);
  }

  post<T = any>(path: string, body: any = {}): Promise<ApiResult<T>> {
    return this.call('POST', path, body);
  }

  private async call<T>(method: string, path: string, body?: any): Promise<ApiResult<T>> {
    const headers: any = {};
    if (this.auth.token) {
      headers['Authorization'] = 'Bearer ' + this.auth.token;
    }
    try {
      const data = await firstValueFrom(this.http.request<T>(method, Config.apiBase + '/api/admin/' + path, { body, headers }));
      return { ok: true, status: 200, data, error: '' };
    } catch (e) {
      const error = e as HttpErrorResponse;
      // a login that is wrong answers 401 itself: only a session that has ended goes back to the login
      if (error.status === 401 && path !== 'login' && this.auth.token) {
        this.auth.clear();
        this.router.navigate(['/login']);
      }
      return { ok: false, status: error.status, data: error.error, error: this.message(error) };
    }
  }

  private message(error: HttpErrorResponse): string {
    const body: any = error.error;
    if (error.status === 0) {
      return 'The server does not answer.';
    }
    if (body && typeof body.error === 'string' && body.error) {
      return body.error;
    }
    if (body && body.error && typeof body.error === 'object') {
      // the reasons of a refused form: { field: [messages] } or a list
      const all = Array.isArray(body.error) ? body.error : Object.values(body.error).flat();
      return all.join(' ');
    }
    if (error.status === 429) {
      return 'Too many tries, wait a moment.';
    }
    return 'Something went wrong (' + error.status + ').';
  }
}
