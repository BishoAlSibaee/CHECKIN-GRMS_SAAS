import { platformBrowserDynamic } from '@angular/platform-browser-dynamic';

import { AppModule } from './app/app.module';
import { loadAppConfig } from './app/app-config';

// the application starts after assets/config.json (the address of the hotel's server and the name of the hotel) is read
loadAppConfig()
  .then(() => platformBrowserDynamic().bootstrapModule(AppModule))
  .catch(err => {
    console.error(err);
    document.body.innerHTML = '<p style="font-family:sans-serif;padding:24px">The application is not set up for this hotel: ' + (err && err.message ? err.message : err) + '</p>';
  });
