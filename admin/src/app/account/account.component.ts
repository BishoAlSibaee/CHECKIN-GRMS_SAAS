import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import QRCode from 'qrcode';
import { ApiService } from '../api.service';
import { AuthService } from '../auth.service';

@Component({
  selector: 'app-account',
  standalone: true,
  imports: [FormsModule],
  template: `
    <h2>Account</h2>
    <p class="muted">{{ auth.operator()?.name }} &middot; {{ auth.operator()?.email }}</p>

    <h3>Password</h3>
    <form class="form" (ngSubmit)="changePassword()">
      <label>Old password <input name="old" type="password" autocomplete="current-password" [(ngModel)]="oldPassword" required /></label>
      <label>New password (12 characters at least) <input name="new" type="password" autocomplete="new-password" [(ngModel)]="newPassword" required /></label>
      <button type="submit">Change the password</button>
      @if (passwordMessage()) { <span class="ok-text">{{ passwordMessage() }}</span> }
    </form>

    <h3>Second step (optional)</h3>
    @if (!auth.operator()?.two_factor) {
      <p class="muted">With the second step, the password alone does not open the dashboard: it asks for a code from an authenticator app on your phone too.</p>
      @if (!setup()) {
        <button (click)="startSetup()">Turn it on</button>
      } @else {
        <div class="secret">
          <p>1. Open an authenticator app (Google Authenticator, Microsoft Authenticator...) and scan this code, or type the secret.</p>
          <img [src]="qr()" alt="QR code" width="200" height="200" />
          <p>Secret: <code>{{ setup().secret }}</code></p>
          <p>2. Type the code the app shows now:</p>
          <form (ngSubmit)="enable()"><input name="code" inputmode="numeric" [(ngModel)]="code" required /> <button class="primary" type="submit">Confirm</button></form>
        </div>
      }
    } @else {
      <p class="ok-text">The second step is on.</p>
      <form class="form" (ngSubmit)="disable()">
        <label>Password <input name="pw" type="password" [(ngModel)]="disablePassword" required /></label>
        <label>A code of the app (or a recovery code) <input name="dc" [(ngModel)]="disableCode" required /></label>
        <button class="danger" type="submit">Turn it off</button>
      </form>
    }

    @if (recovery().length) {
      <div class="secret">
        <p><b>Recovery codes.</b> Keep them somewhere safe. Each one opens the login once if you lose your phone. They are shown only now.</p>
        <p>@for (c of recovery(); track c) {<code>{{ c }}</code> }</p>
      </div>
    }
    @if (error()) { <p class="error">{{ error() }}</p> }
  `,
})
export class AccountComponent {
  auth = inject(AuthService);
  private api = inject(ApiService);

  oldPassword = '';
  newPassword = '';
  code = '';
  disablePassword = '';
  disableCode = '';
  setup = signal<any>(null);
  qr = signal('');
  recovery = signal<string[]>([]);
  error = signal('');
  passwordMessage = signal('');

  async changePassword() {
    const result = await this.api.post('password', { old_password: this.oldPassword, new_password: this.newPassword });
    this.error.set(result.ok ? '' : result.error);
    this.passwordMessage.set(result.ok ? 'The password was changed; your other sessions ended.' : '');
    if (result.ok) {
      this.oldPassword = this.newPassword = '';
    }
  }

  async startSetup() {
    const result = await this.api.post('2fa/setup');
    if (!result.ok) {
      this.error.set(result.error);
      return;
    }
    this.error.set('');
    this.setup.set(result.data);
    this.qr.set(await QRCode.toDataURL(result.data.uri, { width: 200, margin: 1 }));
  }

  async enable() {
    const result = await this.api.post('2fa/enable', { code: this.code });
    if (!result.ok) {
      this.error.set(result.error);
      return;
    }
    this.error.set('');
    this.recovery.set(result.data.recovery_codes);
    this.setup.set(null);
    this.code = '';
    const operator = this.auth.operator();
    if (operator) {
      this.auth.operator.set({ ...operator, two_factor: true });
    }
  }

  async disable() {
    const result = await this.api.post('2fa/disable', { password: this.disablePassword, code: this.disableCode });
    if (!result.ok) {
      this.error.set(result.error);
      return;
    }
    this.error.set('');
    this.recovery.set([]);
    this.disablePassword = this.disableCode = '';
    const operator = this.auth.operator();
    if (operator) {
      this.auth.operator.set({ ...operator, two_factor: false });
    }
  }
}
