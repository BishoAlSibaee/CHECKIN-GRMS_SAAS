import { Component, Input, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService } from '../api.service';

/**
 * The administrators of one hotel: the people who log in to the reception with the department Admin and add the other employees.
 * Made here, so nothing has to be run on the server. Every change asks for the password of the operator.
 */
@Component({
  selector: 'app-hotel-admins',
  standalone: true,
  imports: [FormsModule],
  template: `
    <h3>Administrators of the hotel</h3>
    <p class="muted small">They log in to the reception with their job number. An administrator adds the other employees of the hotel there.</p>
    @if (error()) {
      <p class="error">{{ error() }}</p>
    }
    <table class="grid small-grid">
      <thead><tr><th>Name</th><th>Job number</th><th>Mobile</th><th></th></tr></thead>
      <tbody>
        @for (a of admins(); track a.id) {
          <tr>
            <td>{{ a.name }}</td><td><code>{{ a.job_number }}</code></td><td>{{ a.mobile }}</td>
            <td>
              <button (click)="reset(a)">New password</button>
              <button class="danger" (click)="remove(a)">Remove</button>
            </td>
          </tr>
        } @empty {
          <tr><td colspan="4" class="muted">No administrator yet: nobody can log in to the reception of this hotel.</td></tr>
        }
      </tbody>
    </table>

    @if (shown(); as s) {
      <div class="secret">
        <p>Shown only now. Give them to the administrator.</p>
        <p>job number <code>{{ s.job_number }}</code><br />password <code>{{ s.password }}</code></p>
        <button (click)="shown.set(null)">I have noted it</button>
      </div>
    }

    <h4>Add an administrator</h4>
    <form class="form" (ngSubmit)="add()">
      <label>Name <input name="name" [(ngModel)]="form.name" required /></label>
      <label>Job number (3 to 10 digits, it is the login) <input name="job_number" inputmode="numeric" [(ngModel)]="form.job_number" required /></label>
      <label>Mobile <input name="mobile" [(ngModel)]="form.mobile" required /></label>
      <label>Password <input name="password" type="text" autocomplete="off" placeholder="left empty: one is made for you" [(ngModel)]="form.password" /></label>
      <label>Your password (to confirm) <input name="confirm" type="password" autocomplete="current-password" [(ngModel)]="confirm" required /></label>
      <button class="primary" type="submit">Add the administrator</button>
    </form>
  `,
})
export class HotelAdminsComponent implements OnInit {
  @Input({ required: true }) hotelId!: number;
  private api = inject(ApiService);

  admins = signal<any[]>([]);
  error = signal('');
  shown = signal<any>(null);
  form: any = { name: '', job_number: '', mobile: '', password: '' };
  confirm = '';

  ngOnInit() {
    this.load();
  }

  async load() {
    const result = await this.api.get('hotels/' + this.hotelId + '/admins');
    if (result.ok) {
      this.admins.set(result.data.admins);
    } else {
      this.error.set(result.error);
    }
  }

  async add() {
    const body: any = { ...this.form, confirm_password: this.confirm };
    if (!body.password) {
      delete body.password;
    }
    const result = await this.api.post('hotels/' + this.hotelId + '/admins', body);
    if (!result.ok) {
      this.error.set(result.error);
      return;
    }
    this.error.set('');
    this.shown.set({ job_number: result.data.job_number, password: result.data.password || '(the password you typed)' });
    this.form = { name: '', job_number: '', mobile: '', password: '' };
    this.confirm = '';
    await this.load();
  }

  async reset(a: any) {
    if (!this.needConfirm() || !confirm('Make a new password for ' + a.name + '? The old one stops at once.')) {
      return;
    }
    const result = await this.api.post('hotels/' + this.hotelId + '/admins/' + a.id + '/password', { confirm_password: this.confirm });
    if (!result.ok) {
      this.error.set(result.error);
      return;
    }
    this.error.set('');
    this.shown.set({ job_number: result.data.job_number, password: result.data.password });
    this.confirm = '';
  }

  async remove(a: any) {
    if (!this.needConfirm() || !confirm('Remove ' + a.name + '? He can not log in any more.')) {
      return;
    }
    const result = await this.api.post('hotels/' + this.hotelId + '/admins/' + a.id + '/delete', { confirm_password: this.confirm });
    this.error.set(result.ok ? '' : result.error);
    this.confirm = '';
    await this.load();
  }

  // the password of the operator is typed in the form below: the buttons of the rows use it too
  private needConfirm(): boolean {
    if (!this.confirm) {
      this.error.set('Type your password in the field "Your password (to confirm)" below first.');
      return false;
    }
    return true;
  }
}
