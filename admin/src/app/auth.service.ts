import { Injectable, signal } from '@angular/core';

export interface Operator {
  id: number;
  name: string;
  email: string;
  two_factor: boolean;
}

const TOKEN_KEY = 'grms-admin-token';

/**
 * The session of the operator. The token lives in the storage of the tab (sessionStorage): closing the tab ends it on this computer,
 * and the server ends it after some hours without use.
 */
@Injectable({ providedIn: 'root' })
export class AuthService {
  readonly operator = signal<Operator | null>(null);

  get token(): string | null {
    try {
      return sessionStorage.getItem(TOKEN_KEY);
    } catch (e) {
      return null;
    }
  }

  set(token: string, operator: Operator) {
    try {
      sessionStorage.setItem(TOKEN_KEY, token);
    } catch (e) {
      // no storage: the session lasts until the page is reloaded
    }
    this.operator.set(operator);
  }

  clear() {
    try {
      sessionStorage.removeItem(TOKEN_KEY);
    } catch (e) {
      // nothing to remove
    }
    this.operator.set(null);
  }
}
