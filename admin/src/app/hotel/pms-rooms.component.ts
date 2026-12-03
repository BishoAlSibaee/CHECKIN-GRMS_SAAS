import { Component, Input, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService } from '../api.service';

/**
 * The rooms of a hotel and the code each has at the PMS. "Link by number" links every code of the PMS that matches the number of a room (it works
 * before the flows are live, nothing else is brought in or sent); a room that does not match is linked here by hand.
 */
@Component({
  selector: 'app-pms-rooms',
  standalone: true,
  imports: [FormsModule],
  template: `
    <h3>Rooms linked to the PMS</h3>
    <p class="muted small">
      {{ linked() }} of {{ rooms().length }} rooms are linked. A room that is not linked can not receive the reservations of the PMS.
    </p>
    <p>
      <button class="primary" (click)="auto()" [disabled]="busy()">Link by number (asks the PMS for its rooms)</button>
      @if (message()) { <span class="ok-text">{{ message() }}</span> }
    </p>
    @if (error()) {
      <p class="error">{{ error() }}</p>
    }
    @if (rooms().length) {
      <details>
        <summary>The rooms one by one ({{ rooms().length }})</summary>
        <table class="grid small-grid">
          <thead><tr><th>Room of GRMS</th><th>Code at the PMS</th><th></th></tr></thead>
          <tbody>
            @for (r of rooms(); track r.id) {
              <tr>
                <td>{{ r.number }}</td>
                <td><input [name]="'code' + r.id" [(ngModel)]="r.edit" placeholder="not linked" /></td>
                <td><button (click)="save(r)" [disabled]="(r.edit || '') === (r.code || '')">Save</button></td>
              </tr>
            }
          </tbody>
        </table>
      </details>
    }
  `,
})
export class PmsRoomsComponent implements OnInit {
  @Input({ required: true }) hotelId!: number;
  private api = inject(ApiService);

  rooms = signal<any[]>([]);
  error = signal('');
  message = signal('');
  busy = signal(false);

  linked() {
    return this.rooms().filter((r) => r.code).length;
  }

  ngOnInit() {
    this.load();
  }

  async load() {
    const result = await this.api.get('hotels/' + this.hotelId + '/pms/rooms');
    if (!result.ok) {
      this.error.set(result.error);
      return;
    }
    this.rooms.set(result.data.rooms.map((r: any) => ({ ...r, edit: r.code || '' })));
  }

  async auto() {
    this.busy.set(true);
    this.message.set('');
    const result = await this.api.post('hotels/' + this.hotelId + '/pms/rooms/link');
    this.busy.set(false);
    if (!result.ok) {
      this.error.set(result.error);
      return;
    }
    this.error.set('');
    const report = result.data.report;
    const left = report.unmapped.length ? ' Not linked (no room with this number here): ' + report.unmapped.join(', ') + '.' : '';
    this.message.set(report.linked + ' linked, ' + report.already + ' were already linked.' + left);
    await this.load();
  }

  async save(r: any) {
    const result = await this.api.post('hotels/' + this.hotelId + '/pms/rooms/set', { room_id: r.id, code: (r.edit || '').trim() });
    this.error.set(result.ok ? '' : result.error);
    await this.load();
  }
}
