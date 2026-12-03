import { Component, inject } from '@angular/core';
import { Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { ApiService } from '../api.service';
import { AuthService } from '../auth.service';

@Component({
  selector: 'app-shell',
  standalone: true,
  imports: [RouterOutlet, RouterLink, RouterLinkActive],
  template: `
    <header class="bar">
      <a class="brand" routerLink="/">GRMS <span class="muted">Administration</span></a>
      <nav>
        <a routerLink="/" routerLinkActive="active" [routerLinkActiveOptions]="{ exact: true }">Hotels</a>
        <a routerLink="/hotels/new" routerLinkActive="active">Add a hotel</a>
        <a routerLink="/installers" routerLinkActive="active">Installers</a>
        <a routerLink="/installer-audit" routerLinkActive="active">Installer audit</a>
        <a routerLink="/operators" routerLinkActive="active">Operators</a>
        <a routerLink="/account" routerLinkActive="active">Account</a>
      </nav>
      <span class="spacer"></span>
      <span class="who">{{ auth.operator()?.name }}</span>
      <button (click)="logout()">Log out</button>
    </header>
    <main class="page"><router-outlet /></main>
  `,
})
export class ShellComponent {
  auth = inject(AuthService);
  private api = inject(ApiService);
  private router = inject(Router);

  async logout() {
    await this.api.post('logout');
    this.auth.clear();
    this.router.navigate(['/login']);
  }
}
