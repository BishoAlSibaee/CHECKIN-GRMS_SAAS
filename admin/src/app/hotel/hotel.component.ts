import { Component, OnInit, inject, signal } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { ApiService } from '../api.service';
import { ATTENTION } from '../labels';
import { HotelAdminsComponent } from './hotel-admins.component';
import { PmsRoomsComponent } from './pms-rooms.component';

@Component({
  selector: 'app-hotel',
  standalone: true,
  imports: [FormsModule, RouterLink, HotelAdminsComponent, PmsRoomsComponent],
  template: `
    <p><a routerLink="/">&larr; All hotels</a></p>
    @if (error()) {
      <p class="error">{{ error() }}</p>
    }
    @if (hotel(); as h) {
      <div class="row">
        <h2>{{ h.name }}</h2>
        <span class="chip" [class.ok]="h.active" [class.warn]="!h.active">{{ h.active ? 'active' : 'stopped' }}</span>
        <span class="spacer"></span>
        <button (click)="toggleActive()">{{ h.active ? 'Stop this hotel' : 'Start this hotel' }}</button>
      </div>
      <p class="muted">{{ h.slug }} &middot; {{ h.domain || 'no domain' }} &middot; {{ h.country }} &middot; {{ h.timezone }}</p>
      <p>
        @for (a of h.attention; track a) {
          <span class="chip" [class.bad]="info(a).level === 'bad'" [class.warn]="info(a).level === 'warn'">{{ info(a).text }}</span>
        }
      </p>

      <h3>Today</h3>
      @if (h.today; as t) {
        <section class="cards">
          <div class="stat"><b>{{ t.rooms_occupied }} / {{ t.rooms_total }}</b><span>rooms occupied</span></div>
          <div class="stat"><b>{{ t.rooms_out_of_service }}</b><span>out of service</span></div>
          <div class="stat"><b>{{ t.tablets_online }}</b><span>tablets online</span></div>
          <div class="stat"><b>{{ t.reservations_created }}</b><span>reservations made</span></div>
          <div class="stat"><b>{{ t.service_orders }}</b><span>service orders</span></div>
          <div class="stat"><b>{{ t.restaurant_orders }}</b><span>restaurant orders</span></div>
        </section>
        <p class="muted small">Numbers taken {{ when(t.collected_at) }}.</p>
      } @else {
        <p class="muted">The numbers of this hotel have not been taken yet.</p>
      }

      @if (h.history.length > 1) {
        <h3>Last days</h3>
        <div class="charts">
          <div><span class="muted small">Rooms occupied</span><svg viewBox="0 0 300 60" preserveAspectRatio="none"><polyline [attr.points]="line('rooms_occupied')" /></svg></div>
          <div><span class="muted small">Reservations made</span><svg viewBox="0 0 300 60" preserveAspectRatio="none"><polyline [attr.points]="line('reservations_created')" /></svg></div>
          <div><span class="muted small">PMS items waiting for a decision</span><svg viewBox="0 0 300 60" preserveAspectRatio="none"><polyline [attr.points]="line('pms_review_open')" /></svg></div>
        </div>
      }

      <h3>Set up</h3>
      <p>
        <span class="chip" [class.ok]="h.integrations.sms">SMS</span>
        <span class="chip" [class.ok]="h.integrations.whatsapp_otp">WhatsApp codes</span>
        <span class="chip" [class.ok]="h.integrations.door_locks">Door locks</span>
        <span class="chip" [class.ok]="h.integrations.smart_home_account">Smart home account</span>
        <span class="chip" [class.ok]="h.integrations.lock_account">Lock account</span>
        <span class="chip" [class.ok]="h.enrolled">Tablets can be added</span>
      </p>
      <p>
        <button (click)="newEnrollment()">New secret for tablets and control devices</button>
        <span class="muted small"> The installers type it into a new device. The old one stops working for new devices.</span>
      </p>
      @if (enrollment()) {
        <p class="secret">Shown only now: <code>{{ enrollment() }}</code></p>
      }

      <h3>Accounts of the smart devices</h3>
      <p class="muted small">The account the Android apps log in with (the Tuya app where the devices of this hotel are, and the lock account). Written here, never shown again: leave a field empty to keep what is saved; type a single dash (-) to clear it.</p>
      <p class="muted small">Or let the Tuya cloud make the smart home account: give an e-mail (it needs no code); the account is saved in this hotel and its password is shown once.</p>
      <form class="form" (ngSubmit)="makeSmartAccount()">
        <label>E-mail of the new smart home account <input name="smart_email" type="email" autocomplete="off" [(ngModel)]="smartEmail" /></label>
        <button type="submit">Make the account at Tuya</button>
      </form>
      @if (smartMade(); as m) {
        <div class="secret">
          <p>The account was made and saved in this hotel. Shown only now: e-mail <code>{{ m.email }}</code> password <code>{{ m.password }}</code></p>
          <button (click)="smartMade.set(null)">I have noted it</button>
        </div>
      }
      <form class="form" (ngSubmit)="saveAccounts()">
        <label>Smart home account (email) <input name="smart_user" autocomplete="off" [(ngModel)]="accounts.smart_user" /></label>
        <label>Smart home password <input name="smart_password" type="password" autocomplete="new-password" [(ngModel)]="accounts.smart_password" /></label>
        <label>Lock account <input name="lock_user" autocomplete="off" [(ngModel)]="accounts.lock_user" /></label>
        <label>Lock password <input name="lock_password" type="password" autocomplete="new-password" [(ngModel)]="accounts.lock_password" /></label>
        <button class="primary" type="submit">Save the accounts</button>
        @if (accountsSaved()) { <span class="ok-text">{{ accountsSaved() }}</span> }
      </form>

      <h3>Check-in mood run by the control device</h3>
      <p class="muted small">When it is on, the control device of this hotel runs the check-in mood (power, lights, curtains, air conditioner) when a room is booked, or at the first opening of the door if the settings say so. It is off until you turn it on here; turn it on one hotel at a time and watch the first bookings.</p>
      <p>
        @if (runner() === null) {
          <span class="chip warn">unknown (the database of the hotel did not answer)</span>
        } @else {
          <span class="chip" [class.ok]="runner()">{{ runner() ? 'on' : 'off' }}</span>
          <button [class.danger]="runner()" (click)="toggleRunner()">{{ runner() ? 'Turn it off' : 'Turn it on' }}</button>
        }
      </p>

      <h3>Guest app</h3>
      <p class="muted small">When it is on, a guest receives the code of his reservation (SMS and WhatsApp) and can log in to the guest app. When it is off no code is sent.</p>
      <p>
        <span class="chip" [class.ok]="h.guest_app" [class.warn]="!h.guest_app">{{ h.guest_app ? 'on' : 'off' }}</span>
        <button [class.danger]="h.guest_app" (click)="toggleGuestApp()">{{ h.guest_app ? 'Turn it off' : 'Turn it on' }}</button>
        @if (guestAppNote()) { <span class="muted small">{{ guestAppNote() }}</span> }
      </p>

      <app-hotel-admins [hotelId]="h.id" />

      <h3>Link with the PMS</h3>
      @if (pms.health && pms.protocol === 'v1') {
        <table class="grid small-grid">
          <thead><tr><th>What waits</th><th>Needs a person</th><th>Rooms linked</th><th>Suites linked</th><th>Last message</th></tr></thead>
          <tbody>
            <tr>
              <td>{{ pms.health.out_waiting }} to send</td>
              <td [class.warn-text]="pms.health.out_in_review + pms.health.charges_in_review + pms.health.in_refused + pms.health.differences_open > 0">
                {{ pms.health.in_refused }} refused from the PMS, {{ pms.health.out_in_review }} not sent, {{ pms.health.charges_in_review }} charges, {{ pms.health.differences_open }} differences
              </td>
              <td>{{ pms.health.rooms_linked }} / {{ pms.health.rooms_total }}</td>
              <td>{{ pms.health.suites_linked }} / {{ pms.health.suites_total }}</td>
              <td>from the PMS: {{ pms.health.last_received_at ? when(pms.health.last_received_at) : 'never' }}<br />to the PMS: {{ pms.health.last_sent_at ? when(pms.health.last_sent_at) : 'never' }}</td>
            </tr>
          </tbody>
        </table>
        <p>
          <button (click)="check('compare')">Compare today with the PMS now</button>
          <button (click)="check('sync')">Report of the rooms and suites (changes nothing)</button>
          <button (click)="check('sync_apply')">Synchronise now (links, reservations, room states to the PMS)</button>
          @if (checked()) { <span class="ok-text">{{ checked() }}</span> }
        </p>
      }
      <form class="form" (ngSubmit)="savePms()">
        <label>Protocol
          <select name="protocol" [(ngModel)]="pms.protocol">
            <option value="legacy">legacy (the first link)</option>
            <option value="v1">v1 (the contract)</option>
          </select>
        </label>
        <label>Id of the hotel at the PMS <input name="pms_hotel_id" [(ngModel)]="pms.pms_hotel_id" /></label>
        <label>Address of the PMS for GRMS <input name="base_url" placeholder="https://pms.example.com/api/grms/v1" [(ngModel)]="pms.base_url" /></label>
        <label>Currency <input name="currency" maxlength="3" [(ngModel)]="pms.currency" /></label>
        <label class="inline"><input type="checkbox" name="tax" [(ngModel)]="pms.prices_include_tax" /> The prices GRMS sends include the tax</label>
        <fieldset>
          <legend>Mode of each flow (start with shadow, then live, one flow at a time)</legend>
          @for (flow of flows; track flow) {
            <label class="inline">{{ flow }}
              <select [name]="flow" [(ngModel)]="pms.modes[flow]">
                <option value="off">off</option>
                <option value="shadow">shadow</option>
                <option value="live">live</option>
              </select>
            </label>
          }
        </fieldset>
        <button class="primary" type="submit">Save the link</button>
        @if (saved()) { <span class="ok-text">{{ saved() }}</span> }
      </form>
      <p class="muted small">Last comparison with the PMS: {{ h.pms.last_reconciled_on || 'never' }}.</p>

      <h3>Keys of the link</h3>
      <table class="grid small-grid">
        <thead><tr><th>Direction</th><th>Key id</th><th>State</th><th>Last used</th></tr></thead>
        <tbody>
          @for (c of pms.credentials; track c.key_id) {
            <tr><td>{{ c.direction === 'in' ? 'PMS -> GRMS' : 'GRMS -> PMS' }}</td><td><code>{{ c.key_id }}</code></td><td>{{ c.active ? 'active' : 'stopped' }}</td><td>{{ c.last_used_at ? when(c.last_used_at) : 'never' }}</td></tr>
          } @empty {
            <tr><td colspan="4" class="muted">No keys yet.</td></tr>
          }
        </tbody>
      </table>
      <p class="muted small">Making, typing or stopping keys asks for your own password.</p>
      <p>
        <label>Your password (to confirm) <input name="confirmKeys" type="password" autocomplete="current-password" [(ngModel)]="confirmKeys" /></label>
      </p>
      <p>
        <button (click)="rotate()">{{ pms.credentials.length ? 'Make new keys here' : 'Make the keys here' }}</button>
        @if (pms.credentials.length) {
          <button class="danger" (click)="revoke()">Stop the keys</button>
        }
      </p>
      <details>
        <summary>The PMS made the keys: type them here</summary>
        <p class="muted small">Type the key id and the secret of each direction exactly as the PMS shows them. The secret is kept encrypted and is not shown again.</p>
        <form class="form" (ngSubmit)="enterKeys()">
          <b>PMS -> GRMS (the PMS signs, GRMS checks)</b>
          <label>Key id <input name="inKey" autocomplete="off" [(ngModel)]="typed.in.key_id" /></label>
          <label>Secret <input name="inSecret" type="password" autocomplete="off" [(ngModel)]="typed.in.secret" /></label>
          <b>GRMS -> PMS (GRMS signs, the PMS checks)</b>
          <label>Key id <input name="outKey" autocomplete="off" [(ngModel)]="typed.out.key_id" /></label>
          <label>Secret <input name="outSecret" type="password" autocomplete="off" [(ngModel)]="typed.out.secret" /></label>
          <button class="primary" type="submit">Save the keys</button>
          @if (keysSaved()) { <span class="ok-text">{{ keysSaved() }}</span> }
        </form>
      </details>
      @if (shownKeys()) {
        <div class="secret">
          <p>Shown only now. Give each side the key id and the secret of its direction.</p>
          @for (d of ['in', 'out']; track d) {
            <p><b>{{ d === 'in' ? 'PMS -> GRMS' : 'GRMS -> PMS' }}</b><br />key id <code>{{ shownKeys()[d].key_id }}</code><br />secret <code>{{ shownKeys()[d].secret }}</code></p>
          }
        </div>
      }

      <app-pms-rooms [hotelId]="h.id" />
    }
  `,
})
export class HotelComponent implements OnInit {
  private api = inject(ApiService);
  private route = inject(ActivatedRoute);

  readonly flows = ['reservations', 'stays', 'housekeeping', 'charges'];
  hotel = signal<any>(null);
  error = signal('');
  saved = signal('');
  accountsSaved = signal('');
  accounts: any = { smart_user: '', smart_password: '', lock_user: '', lock_password: '' };
  enrollment = signal('');
  shownKeys = signal<any>(null);
  confirmKeys = '';
  keysSaved = signal('');
  guestAppNote = signal('');
  typed: any = { in: { key_id: '', secret: '' }, out: { key_id: '', secret: '' } };
  checked = signal('');
  // the form of the link: a copy of what the server says
  pms: any = { protocol: 'legacy', pms_hotel_id: '', base_url: '', currency: 'SAR', prices_include_tax: true, modes: {}, credentials: [] };
  private id = 0;

  ngOnInit() {
    this.id = Number(this.route.snapshot.paramMap.get('id'));
    this.load();
  }

  async load() {
    const result = await this.api.get('hotels/' + this.id);
    if (!result.ok) {
      this.error.set(result.error);
      return;
    }
    this.error.set('');
    this.hotel.set(result.data.hotel);
    await this.loadPms();
    await this.loadRunner();
  }

  private async loadPms() {
    const result = await this.api.get('hotels/' + this.id + '/pms');
    if (result.ok) {
      const p = result.data.pms;
      this.pms = { health: p.health, protocol: p.protocol, pms_hotel_id: p.pms_hotel_id || '', base_url: p.base_url || '', currency: p.currency, prices_include_tax: p.prices_include_tax, modes: { ...p.modes }, credentials: p.credentials };
    }
  }

  runner = signal<boolean | null>(null);
  smartEmail = '';
  smartMade = signal<any>(null);

  async makeSmartAccount() {
    if (!this.smartEmail.trim()) {
      return;
    }
    const result = await this.api.post('hotels/' + this.id + '/smart-account', { email: this.smartEmail.trim() });
    this.error.set(result.ok ? '' : result.error);
    if (result.ok) {
      this.smartMade.set(result.data);
      this.smartEmail = '';
      await this.load();
    }
  }

  private async loadRunner() {
    const result = await this.api.get('hotels/' + this.id + '/checkin-runner');
    this.runner.set(result.ok ? !!result.data.enabled : null);
  }

  async toggleRunner() {
    const on = !this.runner();
    if (!confirm(on ? 'Turn on the check-in mood for this hotel? The control device will start running it for every new booking.' : 'Turn it off for this hotel?')) {
      return;
    }
    const result = await this.api.post('hotels/' + this.id + '/checkin-runner', { enabled: on });
    this.error.set(result.ok ? '' : result.error);
    await this.loadRunner();
  }

  async toggleActive() {
    const h = this.hotel();
    if (!confirm(h.active ? 'Stop ' + h.name + '? Its apps will be refused until it is started again.' : 'Start ' + h.name + '?')) {
      return;
    }
    const result = await this.api.post('hotels/' + this.id + '/active', { active: !h.active });
    this.error.set(result.ok ? '' : result.error);
    await this.load();
  }

  async newEnrollment() {
    if (!confirm('Make a new secret for tablets and control devices? The old one stops working for new devices (devices already added keep working).')) {
      return;
    }
    const result = await this.api.post('hotels/' + this.id + '/enrollment');
    if (result.ok) {
      this.enrollment.set(result.data.enrollment_secret);
      await this.load();
    } else {
      this.error.set(result.error);
    }
  }

  async savePms() {
    this.saved.set('');
    const body: any = {
      protocol: this.pms.protocol, pms_hotel_id: this.pms.pms_hotel_id || null, currency: this.pms.currency, prices_include_tax: this.pms.prices_include_tax, ...this.pms.modes,
    };
    if (this.pms.base_url) {
      body.base_url = this.pms.base_url;
    }
    const result = await this.api.post('hotels/' + this.id + '/pms', body);
    if (result.ok) {
      this.error.set('');
      this.saved.set('Saved.');
      await this.load();
    } else {
      this.error.set(result.error);
    }
  }

  async saveAccounts() {
    this.accountsSaved.set('');
    const body: any = {};
    for (const key of Object.keys(this.accounts)) {
      if (this.accounts[key] === '-') {
        body[key] = '';
      } else if (this.accounts[key]) {
        body[key] = this.accounts[key];
      }
    }
    if (!Object.keys(body).length) {
      return;
    }
    const result = await this.api.post('hotels/' + this.id + '/integrations', body);
    if (result.ok) {
      this.error.set('');
      this.accountsSaved.set('Saved.');
      this.accounts = { smart_user: '', smart_password: '', lock_user: '', lock_password: '' };
      await this.load();
    } else {
      this.error.set(result.error);
    }
  }

  // what the operator runs on the link: the comparison of today, the report of the rooms and suites (nothing is changed), and the synchronisation itself
  async check(action: 'compare' | 'sync' | 'sync_apply') {
    if (action === 'sync_apply' && !confirm('Synchronise this hotel with its PMS now? The rooms are linked, the reservations are brought in and the state of every linked room is sent to the PMS. It is safe to run again.')) {
      return;
    }
    this.checked.set('Working...');
    const result = await this.api.post('hotels/' + this.id + '/pms/check', { action });
    if (!result.ok) {
      this.checked.set('');
      this.error.set(result.error);
      return;
    }
    this.error.set('');
    if (action === 'compare') {
      this.checked.set('Compared ' + result.data.day + ': ' + result.data.differences + ' difference(s).');
    } else {
      const r = result.data.report;
      const problems = [...(r.rooms.unmapped || []).map((c: string) => 'room ' + c + ' is not linked'), ...(r.suites.problems || [])];
      const states = r.room_states ? ' Room states to the PMS (' + r.room_states.flow + '): ' + r.room_states.sent + (r.dry ? ' would be sent' : ' sent') + ', ' + r.room_states.occupied_skipped + ' occupied.' : '';
      const reservations = action === 'sync_apply' ? ' Reservations: ' + r.reservations.accepted + ' accepted of ' + r.reservations.total + '.' : '';
      const note = action === 'sync_apply' && r.dry ? ' (a report only: the reservations of this hotel are not live)' : '';
      this.checked.set('Rooms: ' + r.rooms.linked + (r.dry ? ' to link, ' : ' linked, ') + r.rooms.already + ' already linked. Suites: ' + r.suites.linked + (r.dry ? ' to link, ' : ' linked, ') + r.suites.already + ' already linked.' + reservations + states + note + (problems.length ? ' ' + problems.join('; ') : ''));
    }
    await this.loadPms();
  }

  async rotate() {
    if (!this.confirmKeys) {
      this.error.set('Type your password in the field "Your password (to confirm)" first.');
      return;
    }
    if (this.pms.credentials.length && !confirm('Make new keys? The old keys stop working at once: the PMS must be given the new ones.')) {
      return;
    }
    const result = await this.api.post('hotels/' + this.id + '/pms/credentials', { action: 'rotate', confirm_password: this.confirmKeys });
    if (result.ok) {
      this.shownKeys.set(result.data.credentials);
      this.confirmKeys = '';
      await this.load();
    } else {
      this.error.set(result.error);
    }
  }

  async revoke() {
    if (!this.confirmKeys) {
      this.error.set('Type your password in the field "Your password (to confirm)" first.');
      return;
    }
    if (!confirm('Stop the keys of this hotel? The link stops until new keys are made.')) {
      return;
    }
    const result = await this.api.post('hotels/' + this.id + '/pms/credentials', { action: 'revoke', confirm_password: this.confirmKeys });
    this.shownKeys.set(null);
    this.error.set(result.ok ? '' : result.error);
    this.confirmKeys = '';
    await this.load();
  }

  // the keys that the PMS made: the operator types them (the two directions) and the hotel keeps them
  async enterKeys() {
    this.keysSaved.set('');
    if (!this.confirmKeys) {
      this.error.set('Type your password in the field "Your password (to confirm)" first.');
      return;
    }
    const result = await this.api.post('hotels/' + this.id + '/pms/credentials', { action: 'set', in: this.typed.in, out: this.typed.out, confirm_password: this.confirmKeys });
    if (!result.ok) {
      this.error.set(result.error);
      return;
    }
    this.error.set('');
    this.shownKeys.set(null);
    this.typed = { in: { key_id: '', secret: '' }, out: { key_id: '', secret: '' } };
    this.confirmKeys = '';
    this.keysSaved.set('Saved. Press "Compare today with the PMS now" to test the link.');
    await this.load();
  }

  async toggleGuestApp() {
    const on = !this.hotel().guest_app;
    const result = await this.api.post('hotels/' + this.id + '/guest-app', { active: on });
    if (!result.ok) {
      this.error.set(result.error);
      return;
    }
    this.error.set('');
    this.guestAppNote.set(result.data.database_updated ? '' : 'Saved, but the database of the tablets did not answer: it follows when it is reached again.');
    await this.load();
  }

  // a moment of the server (UTC) as the operator's clock shows it
  when(iso: string): string {
    return new Date(iso).toLocaleString();
  }

  info(flag: string) {
    return ATTENTION[flag] || { text: flag, level: 'warn' as const };
  }

  // a line chart of one number over the days that were kept
  line(key: string): string {
    const days: any[] = this.hotel().history;
    const values = days.map((d) => Number(d[key]) || 0);
    const max = Math.max(1, ...values);
    return values.map((v, i) => (i * 300) / Math.max(1, values.length - 1) + ',' + (56 - (v * 52) / max)).join(' ');
  }
}
