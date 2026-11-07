import { SlicePipe } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService } from '../api.service';

/**
 * The installers of the platform: who they are, which hotels each of them may enter, their passwords and their second step. What they did is on the page of the audit.
 */
@Component({
  selector: 'app-installers',
  standalone: true,
  imports: [FormsModule, SlicePipe],
  template: `
    <div class="row">
      <h2>Installers</h2>
      <span class="spacer"></span>
      <button (click)="load()">Refresh</button>
    </div>
    <p class="muted">An installer logs in to the installer app with a user name, a password and the code of an authenticator app (compulsory). He sees only the hotels you give him here.</p>
    @if (error()) { <p class="error">{{ error() }}</p> }

    @if (shown(); as s) {
      <div class="secret">
        <p><b>{{ s.title }}</b> Give it to the installer now: it is not shown again.</p>
        <p>User name: <code>{{ s.username }}</code> &nbsp; Password: <code>{{ s.password }}</code></p>
        <button (click)="shown.set(null)">I have noted it</button>
      </div>
    }

    <h3>Add an installer</h3>
    <form class="form" (ngSubmit)="add()">
      <label>Name <input name="name" [(ngModel)]="name" required maxlength="100" /></label>
      <label>User name (letters, digits, - and _) <input name="username" [(ngModel)]="username" required maxlength="120" autocomplete="off" /></label>
      <button class="primary" type="submit">Add</button>
    </form>

    <table class="grid">
      <thead><tr><th>Installer</th><th>Hotels</th><th>Second step</th><th>Last login</th><th></th></tr></thead>
      <tbody>
        @for (i of installers(); track i.id) {
          <tr [class.muted-row]="!i.active">
            <td>{{ i.name }}<div class="muted small">{{ i.username }}{{ i.active ? '' : ' - stopped' }}</div></td>
            <td>
              @for (h of i.hotels; track h) { <span class="chip">{{ h }}</span> } @empty { <span class="muted">none</span> }
              <div><button (click)="editHotels(i)">Hotels...</button></div>
            </td>
            <td><span class="chip" [class.ok]="i.second_step">{{ i.second_step ? 'on' : 'not set up yet' }}</span></td>
            <td class="small">{{ i.last_login_at ? (i.last_login_at | slice:0:16) : '-' }}</td>
            <td>
              <button (click)="resetPassword(i)">New password</button>
              <button (click)="resetTwoFactor(i)" [disabled]="!i.second_step">Reset second step</button>
              <button [class.danger]="i.active" (click)="setActive(i, !i.active)">{{ i.active ? 'Stop' : 'Allow again' }}</button>
            </td>
          </tr>
        } @empty {
          <tr><td colspan="5" class="muted">No installer yet.</td></tr>
        }
      </tbody>
    </table>

    @if (editing(); as e) {
      <div class="secret">
        <p><b>Hotels of {{ e.name }}</b> (taking a hotel away ends his access to it at once)</p>
        @for (h of hotels(); track h.id) {
          <label class="check"><input type="checkbox" [checked]="chosen().has(h.id)" (change)="toggle(h.id)" /> {{ h.name }} <span class="muted small">{{ h.slug }}</span></label><br />
        }
        <button class="primary" (click)="saveHotels()">Save</button> <button (click)="editing.set(null)">Cancel</button>
      </div>
    }
  `,
})
export class InstallersComponent implements OnInit {
  private api = inject(ApiService);
  installers = signal<any[]>([]);
  hotels = signal<any[]>([]);
  error = signal('');
  shown = signal<any>(null);
  editing = signal<any>(null);
  chosen = signal<Set<number>>(new Set());
  name = '';
  username = '';

  ngOnInit() {
    this.load();
  }

  async load() {
    const [list, hotels] = await Promise.all([this.api.get('installers'), this.api.get('hotels')]);
    this.error.set(list.ok && hotels.ok ? '' : list.error || hotels.error);
    if (list.ok) {
      this.installers.set(list.data.installers);
    }
    if (hotels.ok) {
      this.hotels.set(hotels.data.hotels);
    }
  }

  async add() {
    const r = await this.api.post('installers', { name: this.name, username: this.username });
    this.error.set(r.ok ? '' : r.error);
    if (r.ok) {
      this.shown.set({ title: 'Installer added.', username: r.data.installer.username, password: r.data.password });
      this.name = this.username = '';
      this.load();
    }
  }

  async resetPassword(i: any) {
    if (!confirm('Make a new password for ' + i.name + '? His sessions end.')) {
      return;
    }
    const r = await this.api.post('installers/' + i.id + '/password');
    this.error.set(r.ok ? '' : r.error);
    if (r.ok) {
      this.shown.set({ title: 'New password.', username: i.username, password: r.data.password });
    }
  }

  async resetTwoFactor(i: any) {
    if (!confirm('Reset the second step of ' + i.name + '? His next login sets up an authenticator app again.')) {
      return;
    }
    const r = await this.api.post('installers/' + i.id + '/2fa/reset');
    this.error.set(r.ok ? '' : r.error);
    this.load();
  }

  async setActive(i: any, active: boolean) {
    if (!active && !confirm('Stop ' + i.name + '? He loses every hotel and every session now.')) {
      return;
    }
    const r = await this.api.post('installers/' + i.id + '/active', { active });
    this.error.set(r.ok ? '' : r.error);
    this.load();
  }

  editHotels(i: any) {
    this.editing.set(i);
    this.chosen.set(new Set<number>(i.hotel_ids));
  }

  toggle(id: number) {
    const s = new Set(this.chosen());
    s.has(id) ? s.delete(id) : s.add(id);
    this.chosen.set(s);
  }

  async saveHotels() {
    const i = this.editing();
    const r = await this.api.post('installers/' + i.id + '/hotels', { hotel_ids: Array.from(this.chosen()) });
    this.error.set(r.ok ? '' : r.error);
    if (r.ok) {
      this.editing.set(null);
      this.load();
    }
  }
}
