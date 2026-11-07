import { Component, OnDestroy, OnInit, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ApiService } from '../api.service';
import { ATTENTION } from '../labels';

@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [RouterLink],
  template: `
    <div class="row">
      <h2>Hotels</h2>
      <span class="spacer"></span>
      <button (click)="load()">Refresh</button>
    </div>
    @if (error()) {
      <p class="error">{{ error() }}</p>
    }

    @if (summary(); as s) {
      <section class="cards">
        <div class="stat"><b>{{ s.hotels }}</b><span>hotels ({{ s.active }} active)</span></div>
        <div class="stat"><b>{{ s.rooms_occupied }} / {{ s.rooms_total }}</b><span>rooms occupied</span></div>
        <div class="stat"><b>{{ s.linked_to_pms }}</b><span>linked to a PMS</span></div>
        <div class="stat" [class.bad]="s.pms_review_open > 0"><b>{{ s.pms_review_open }}</b><span>PMS items need a decision</span></div>
        <div class="stat" [class.bad]="s.needing_attention.length > 0"><b>{{ s.needing_attention.length }}</b><span>hotels need attention</span></div>
      </section>
    }

    <table class="grid">
      <thead>
        <tr><th>Hotel</th><th>Rooms</th><th>Tablets online</th><th>Reservations today</th><th>PMS</th><th>Attention</th></tr>
      </thead>
      <tbody>
        @for (h of hotels(); track h.id) {
          <tr [class.muted-row]="!h.active">
            <td><a [routerLink]="['/hotels', h.id]">{{ h.name }}</a><div class="muted small">{{ h.slug }}</div></td>
            <td>{{ h.today ? h.today.rooms_occupied + ' / ' + h.today.rooms_total : '-' }}</td>
            <td>{{ h.today ? h.today.tablets_online : '-' }}</td>
            <td>{{ h.today ? h.today.reservations_created : '-' }}</td>
            <td>
              @if (h.pms.protocol === 'v1') {
                <span class="chip" [class.ok]="h.pms.linked">{{ h.pms.linked ? 'linked' : 'v1' }}</span>
                <span class="muted small">{{ modes(h.pms.modes) }}</span>
              } @else {
                <span class="muted">none</span>
              }
            </td>
            <td>
              @for (a of h.attention; track a) {
                <span class="chip" [class.bad]="info(a).level === 'bad'" [class.warn]="info(a).level === 'warn'">{{ info(a).text }}</span>
              } @empty {
                <span class="muted">-</span>
              }
            </td>
          </tr>
        } @empty {
          <tr><td colspan="6" class="muted">No hotel yet.</td></tr>
        }
      </tbody>
    </table>
  `,
})
export class DashboardComponent implements OnInit, OnDestroy {
  private api = inject(ApiService);
  summary = signal<any>(null);
  hotels = signal<any[]>([]);
  error = signal('');
  private timer: any;

  ngOnInit() {
    this.load();
    this.timer = setInterval(() => this.load(), 60000);
  }

  ngOnDestroy() {
    clearInterval(this.timer);
  }

  async load() {
    const [summary, hotels] = await Promise.all([this.api.get('summary'), this.api.get('hotels')]);
    this.error.set(summary.ok && hotels.ok ? '' : summary.error || hotels.error);
    if (summary.ok) {
      this.summary.set(summary.data);
    }
    if (hotels.ok) {
      this.hotels.set(hotels.data.hotels);
    }
  }

  info(flag: string) {
    return ATTENTION[flag] || { text: flag, level: 'warn' as const };
  }

  modes(m: any): string {
    return m ? m.reservations + '/' + m.stays + '/' + m.housekeeping + '/' + m.charges : '';
  }
}
