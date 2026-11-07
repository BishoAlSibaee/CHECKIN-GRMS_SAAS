import { ApplicationConfig, ENVIRONMENT_INITIALIZER, makeEnvironmentProviders, provideZoneChangeDetection } from '@angular/core';
import { provideRouter } from '@angular/router';
import { routes } from './app.routes';
import { provideAnimationsAsync } from '@angular/platform-browser/animations/async';
import { HTTP_INTERCEPTORS, provideHttpClient, withInterceptorsFromDi } from '@angular/common/http';
import { ApiInterceptor } from './api.interceptor';
import { RoomComponent } from './room/room.component';
import { RoomPageComponent } from './room-page/room-page.component';
import { AngularFireModule } from '@angular/fire/compat';
import { environment } from '../enviroments/environment.prod';
import { AngularFireDatabaseModule } from '@angular/fire/compat/database';
import { FirebaseAppModule, initializeApp, provideFirebaseApp } from '@angular/fire/app';
import { FIREBASE_OPTIONS } from '@angular/fire/compat';
import { HashLocationStrategy, LocationStrategy } from '@angular/common';

export const appConfig: ApplicationConfig = {
  providers: [provideZoneChangeDetection({ eventCoalescing: true }), provideRouter(routes), provideAnimationsAsync(), provideHttpClient(withInterceptorsFromDi()), { provide: HTTP_INTERCEPTORS, useClass: ApiInterceptor, multi: true },
    RoomComponent,RoomPageComponent,provideFirebaseApp(() => initializeApp(environment.firebase)),{ provide: FIREBASE_OPTIONS, useValue: environment.firebase },
    {provide: LocationStrategy,useClass:HashLocationStrategy}
  ],
};
