import { bootstrapApplication } from '@angular/platform-browser';
import { appConfig } from './app/app.config';
import { AppComponent } from './app/app.component';
import { loadAppConfig } from './app/app-config';

// the address of the server and the name of the hotel come from assets/config.json: they must be known before anything else starts
loadAppConfig()
  .then(() => bootstrapApplication(AppComponent, appConfig))
  .catch((err) => {
    console.error(err);
    document.body.innerText = 'The application is not set up for this hotel (assets/config.json).';
  });
