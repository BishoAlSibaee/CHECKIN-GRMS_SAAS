import { Routes } from '@angular/router';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { AuthService } from './auth.service';
import { ApiService } from './api.service';
import { LoginComponent } from './login/login.component';
import { ShellComponent } from './shell/shell.component';
import { DashboardComponent } from './dashboard/dashboard.component';
import { HotelComponent } from './hotel/hotel.component';
import { NewHotelComponent } from './new-hotel/new-hotel.component';
import { AccountComponent } from './account/account.component';
import { InstallersComponent } from './installers/installers.component';
import { InstallerAuditComponent } from './installer-audit/installer-audit.component';
import { OperatorsComponent } from './operators/operators.component';

// a screen that needs a session: the operator is asked once for who he is (a page that is reloaded keeps its session while the tab is open)
const needsSession = async () => {
  const auth = inject(AuthService);
  const router = inject(Router);
  if (!auth.token) {
    return router.parseUrl('/login');
  }
  if (auth.operator()) {
    return true;
  }
  const me = await inject(ApiService).get('me');
  if (me.ok) {
    auth.operator.set(me.data.operator);
    return true;
  }
  return router.parseUrl('/login');
};

export const routes: Routes = [
  { path: 'login', component: LoginComponent },
  {
    path: '',
    component: ShellComponent,
    canActivate: [needsSession],
    children: [
      { path: '', component: DashboardComponent },
      { path: 'hotels/new', component: NewHotelComponent },
      { path: 'hotels/:id', component: HotelComponent },
      { path: 'installers', component: InstallersComponent },
      { path: 'installer-audit', component: InstallerAuditComponent },
      { path: 'operators', component: OperatorsComponent },
      { path: 'account', component: AccountComponent },
    ],
  },
  { path: '**', redirectTo: '' },
];
