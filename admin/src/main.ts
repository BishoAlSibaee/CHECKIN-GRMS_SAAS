import { bootstrapApplication } from '@angular/platform-browser';
import { appConfig } from './app/app.config';
import { AppComponent } from './app/app.component';
import { Config } from './app/config';

// where the server is comes from config.json (one build for every installation)
Config.load()
  .then(() => bootstrapApplication(AppComponent, appConfig))
  .catch((err) => {
    console.error(err);
    document.body.innerText = 'The dashboard is not set up (config.json).';
  });
