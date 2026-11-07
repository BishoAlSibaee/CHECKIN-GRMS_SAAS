import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { ApiService } from '../api.service';
import { AuthService } from '../auth.service';

@Component({
  selector: 'app-login',
  standalone: true,
  imports: [FormsModule],
  template: `
    <main class="login">
      <form class="card" (ngSubmit)="submit()" #form="ngForm">
        <h1>GRMS</h1>
        <p class="muted">Administration</p>

        <label>Email
          <input name="email" type="email" autocomplete="username" [(ngModel)]="email" required />
        </label>
        <label>Password
          <input name="password" type="password" autocomplete="current-password" [(ngModel)]="password" required />
        </label>
        @if (secondStep()) {
          <label>Code of the authenticator app (or a recovery code)
            <input name="code" type="text" inputmode="numeric" autocomplete="one-time-code" [(ngModel)]="code" required />
          </label>
        }
        @if (error()) {
          <p class="error">{{ error() }}</p>
        }
        <button class="primary" type="submit" [disabled]="busy()">{{ busy() ? 'Please wait...' : 'Log in' }}</button>
      </form>
    </main>
  `,
})
export class LoginComponent {
  private api = inject(ApiService);
  private auth = inject(AuthService);
  private router = inject(Router);

  email = '';
  password = '';
  code = '';
  secondStep = signal(false);
  error = signal('');
  busy = signal(false);

  async submit() {
    this.busy.set(true);
    this.error.set('');
    const body: any = { email: this.email, password: this.password };
    if (this.secondStep() && this.code) {
      body.code = this.code;
    }
    const result = await this.api.post('login', body);
    this.busy.set(false);
    if (result.ok) {
      this.auth.set(result.data.token, result.data.operator);
      this.router.navigate(['/']);
      return;
    }
    if (result.data && result.data.second_step) {
      // the password was right: the code of the app is the second step
      this.secondStep.set(true);
      this.error.set('');
      return;
    }
    this.error.set(result.error);
  }
}
