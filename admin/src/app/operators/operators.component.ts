import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService } from '../api.service';
import { AuthService } from '../auth.service';

/**
 * The operators of the administration dashboard: who can log in here. Made here, so nothing has to be run on the server.
 * Every change asks for the password of the operator who does it.
 */
@Component({
  selector: 'app-operators',
  standalone: true,
  imports: [FormsModule],
  template: `
    <div class="row">
      <h2>Operators</h2>
      <span class="spacer"></span>
      <button (click)="load()">Refresh</button>
    </div>
    <p class="muted small">The people who log in to this dashboard. Everything on this page asks for your own password.</p>
    @if (error()) {
      <p class="error">{{ error() }}</p>
    }

    <p>
      <label>Your password (to confirm) <input name="confirm" type="password" autocomplete="current-password" [(ngModel)]="confirm" /></label>
    </p>

    @if (shown(); as s) {
      <div class="secret">
        <p>Shown only now. Give it to the operator, who changes it after the first login.</p>
        <p>{{ s.email }}<br />password <code>{{ s.password }}</code></p>
        <button (click)="shown.set(null)">I have noted it</button>
      </div>
    }

    <table class="grid">
      <thead><tr><th>Name</th><th>E-mail (the login)</th><th>Second step</th><th>Last login</th><th></th></tr></thead>
      <tbody>
        @for (o of operators(); track o.id) {
          <tr>
            <td>{{ o.name }} @if (!o.active) { <span class="chip warn">stopped</span> }</td>
            <td>{{ o.email }}</td>
            <td>{{ o.second_step ? 'on' : 'off' }}</td>
            <td>{{ o.last_login_at ? when(o.last_login_at) : 'never' }}</td>
            <td>
              <button (click)="resetPassword(o)">New password</button>
              <button (click)="resetSecondStep(o)" [disabled]="!o.second_step">Reset second step</button>
              @if (!isMe(o)) {
                <button [class.danger]="o.active" (click)="setActive(o, !o.active)">{{ o.active ? 'Stop' : 'Allow again' }}</button>
              }
            </td>
          </tr>
        }
      </tbody>
    </table>

    <h3>Add an operator</h3>
    <form class="form" (ngSubmit)="add()">
      <label>Name <input name="name" [(ngModel)]="form.name" required /></label>
      <label>E-mail <input name="email" type="email" [(ngModel)]="form.email" required /></label>
      <label>Password (12 characters or more) <input name="password" type="text" autocomplete="off" placeholder="left empty: one is made for you" [(ngModel)]="form.password" /></label>
      <button class="primary" type="submit">Add</button>
    </form>
  `,
})
export class OperatorsComponent implements OnInit {
  private api = inject(ApiService);
  private auth = inject(AuthService);

  operators = signal<any[]>([]);
  error = signal('');
  shown = signal<any>(null);
  form: any = { name: '', email: '', password: '' };
  confirm = '';

  ngOnInit() {
    this.load();
  }

  isMe(o: any) {
    return this.auth.operator()?.id === o.id;
  }

  when(iso: string) {
    return new Date(iso).toLocaleString();
  }

  async load() {
    const result = await this.api.get('operators');
    if (result.ok) {
      this.operators.set(result.data.operators);
    } else {
      this.error.set(result.error);
    }
  }

  private need(): boolean {
    if (!this.confirm) {
      this.error.set('Type your password in the field "Your password (to confirm)" first.');
      return false;
    }
    return true;
  }

  async add() {
    if (!this.need()) {
      return;
    }
    const body: any = { ...this.form, confirm_password: this.confirm };
    if (!body.password) {
      delete body.password;
    }
    const result = await this.api.post('operators', body);
    if (!result.ok) {
      this.error.set(result.error);
      return;
    }
    this.error.set('');
    this.shown.set({ email: result.data.operator.email, password: result.data.password || '(the password you typed)' });
    this.form = { name: '', email: '', password: '' };
    this.confirm = '';
    await this.load();
  }

  async resetPassword(o: any) {
    if (!this.need() || !confirm('Make a new password for ' + o.name + '? His sessions end at once.')) {
      return;
    }
    const result = await this.api.post('operators/' + o.id + '/password', { confirm_password: this.confirm });
    if (!result.ok) {
      this.error.set(result.error);
      return;
    }
    this.error.set('');
    this.shown.set({ email: o.email, password: result.data.password });
    this.confirm = '';
  }

  async resetSecondStep(o: any) {
    if (!this.need() || !confirm('Turn the second step of ' + o.name + ' off? Use it when the phone and the recovery codes are lost.')) {
      return;
    }
    const result = await this.api.post('operators/' + o.id + '/2fa/reset', { confirm_password: this.confirm });
    this.error.set(result.ok ? '' : result.error);
    this.confirm = '';
    await this.load();
  }

  async setActive(o: any, active: boolean) {
    if (!this.need()) {
      return;
    }
    const result = await this.api.post('operators/' + o.id + '/active', { active, confirm_password: this.confirm });
    this.error.set(result.ok ? '' : result.error);
    this.confirm = '';
    await this.load();
  }
}
