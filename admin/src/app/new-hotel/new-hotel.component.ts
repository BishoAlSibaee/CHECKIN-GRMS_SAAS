import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ApiService } from '../api.service';

@Component({
  selector: 'app-new-hotel',
  standalone: true,
  imports: [FormsModule, RouterLink],
  template: `
    <h2>Add a hotel</h2>
    @if (created(); as c) {
      <div class="secret">
        <p><b>{{ c.hotel.name }}</b> was added. These are shown only now: write them down and give them to the hotel.</p>
        <p>Project password: <code>{{ c.project_password }}</code></p>
        <p>Secret for tablets and control devices: <code>{{ c.enrollment_secret }}</code></p>
        <p><a [routerLink]="['/hotels', c.hotel.id]">Open the hotel</a> to add its administrator (who logs in to the reception), link it with a PMS and set its accounts.</p>
      </div>
    } @else {
      <form class="form" (ngSubmit)="create()">
        <label>Name <input name="name" [(ngModel)]="form.name" required /></label>
        <label>Short name (slug) <input name="slug" placeholder="made from the name when empty" [(ngModel)]="form.slug" /></label>
        <label>Domain the apps use <input name="domain" placeholder="grand.example.com" [(ngModel)]="form.domain" /></label>
        <label>Node in Firebase <input name="firebase_prefix" placeholder="the slug when empty" [(ngModel)]="form.firebase_prefix" /></label>
        <label>Country (2 letters) <input name="country" maxlength="2" [(ngModel)]="form.country" /></label>
        <label>Time zone <input name="timezone" [(ngModel)]="form.timezone" /></label>
        @if (error()) {
          <p class="error">{{ error() }}</p>
        }
        <button class="primary" type="submit" [disabled]="busy()">Add the hotel</button>
      </form>
    }
  `,
})
export class NewHotelComponent {
  private api = inject(ApiService);
  form: any = { name: '', slug: '', domain: '', firebase_prefix: '', country: 'SA', timezone: 'Asia/Riyadh' };
  created = signal<any>(null);
  error = signal('');
  busy = signal(false);

  async create() {
    this.busy.set(true);
    const body: any = {};
    for (const key of Object.keys(this.form)) {
      if (this.form[key]) {
        body[key] = this.form[key];
      }
    }
    const result = await this.api.post('hotels', body);
    this.busy.set(false);
    if (result.ok) {
      this.created.set(result.data);
    } else {
      this.error.set(result.error);
    }
  }
}
