import { SlicePipe } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService } from '../api.service';

/** What the installers did: who, in which hotel, what, on what. Only the operators of the platform read it. */
@Component({
  selector: 'app-installer-audit',
  standalone: true,
  imports: [FormsModule, SlicePipe],
  template: `
    <div class="row">
      <h2>Installer audit</h2>
      <span class="spacer"></span>
      <button (click)="search(1)">Refresh</button>
    </div>
    <form class="row" (ngSubmit)="search(1)">
      <select name="installer" [(ngModel)]="installerId"><option value="">All installers</option>@for (i of installers(); track i.id) { <option [value]="i.id">{{ i.name }}</option> }</select>
      <select name="hotel" [(ngModel)]="hotelId"><option value="">All hotels</option>@for (h of hotels(); track h.id) { <option [value]="h.id">{{ h.name }}</option> }</select>
      <select name="type" [(ngModel)]="actorType"><option value="">Installers and hotel users</option><option value="installer">Installers of the platform</option><option value="hotel_user">Hotel users</option></select>
      <input name="action" placeholder="Action (device, scenario, api...)" [(ngModel)]="action" />
      <input name="from" type="date" [(ngModel)]="from" /> <input name="to" type="date" [(ngModel)]="to" />
      <button class="primary" type="submit">Search</button>
    </form>
    @if (error()) { <p class="error">{{ error() }}</p> }
    <p class="muted small">{{ total() }} entries</p>

    <table class="grid">
      <thead><tr><th>When</th><th>Who</th><th>Hotel</th><th>Action</th><th>On what</th><th>Detail</th></tr></thead>
      <tbody>
        @for (e of entries(); track e.id) {
          <tr>
            <td class="small">{{ e.created_at | slice:0:19 }}</td>
            <td>{{ e.actor_name }}<div class="muted small">{{ e.actor_type === 'installer' ? 'installer' : 'hotel user' }}</div></td>
            <td>{{ hotelName(e.hotel_id) }}</td>
            <td><code>{{ e.action }}</code><div class="muted small">{{ e.source === 'app' ? 'told by the app' : 'seen by the server' }}</div></td>
            <td>{{ e.target || '-' }}</td>
            <td class="small">{{ detail(e.detail) }}</td>
          </tr>
        } @empty {
          <tr><td colspan="6" class="muted">Nothing found.</td></tr>
        }
      </tbody>
    </table>
    <div class="row">
      <button (click)="search(page() - 1)" [disabled]="page() <= 1">Newer</button>
      <span class="muted small">page {{ page() }} of {{ lastPage() }}</span>
      <button (click)="search(page() + 1)" [disabled]="page() >= lastPage()">Older</button>
    </div>
  `,
})
export class InstallerAuditComponent implements OnInit {
  private api = inject(ApiService);
  entries = signal<any[]>([]);
  installers = signal<any[]>([]);
  hotels = signal<any[]>([]);
  total = signal(0);
  page = signal(1);
  lastPage = signal(1);
  error = signal('');
  installerId = '';
  hotelId = '';
  actorType = '';
  action = '';
  from = '';
  to = '';

  async ngOnInit() {
    const [i, h] = await Promise.all([this.api.get('installers'), this.api.get('hotels')]);
    if (i.ok) {
      this.installers.set(i.data.installers);
    }
    if (h.ok) {
      this.hotels.set(h.data.hotels);
    }
    this.search(1);
  }

  async search(page: number) {
    const q = new URLSearchParams({ page: String(page), per_page: '50' });
    const filters: Record<string, string> = { installer_id: this.installerId, hotel_id: this.hotelId, actor_type: this.actorType, action: this.action, from: this.from, to: this.to };
    for (const k of Object.keys(filters)) {
      if (filters[k]) {
        q.set(k, filters[k]);
      }
    }
    const r = await this.api.get('installer-audit?' + q.toString());
    this.error.set(r.ok ? '' : r.error);
    if (r.ok) {
      this.entries.set(r.data.entries);
      this.total.set(r.data.total);
      this.page.set(r.data.page);
      this.lastPage.set(r.data.last_page);
    }
  }

  hotelName(id: number | null): string {
    return this.hotels().find((h) => h.id === id)?.name || (id ? '#' + id : '-');
  }

  detail(d: any): string {
    if (!d) {
      return '';
    }
    const o = typeof d === 'string' ? JSON.parse(d) : d;
    return Object.keys(o).map((k) => k + ': ' + o[k]).join(', ');
  }
}
