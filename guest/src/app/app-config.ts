import { AppComponent } from './app.component';

/**
 * What changes from a hotel to another. It is read from assets/config.json when the page starts, so one build of the
 * application serves every hotel: only that file is different.
 *
 *  subDomain, domain  the address of the server of the hotel is https://<subDomain>.<domain>   (used when apiBase is empty)
 *  apiBase            the address of the server when it is not built from the two above, for example https://api.checkin-grms.com
 *  hotelSlug          the name of the hotel on the server (header X-Hotel). Leave empty when the address of the server already names the hotel
 *  hotel              the node of the hotel in Firebase (hotels.firebase_prefix on the server)
 *  guestUrl           the address of this application, for the QR code of the share dialog (empty: the address of the page)
 */
export interface AppConfig {
  subDomain: string;
  domain: string;
  apiBase?: string;
  hotelSlug?: string;
  hotel: string;
  guestUrl?: string;
}

export async function loadAppConfig(): Promise<void> {
  const response = await fetch('assets/config.json', { cache: 'no-store' });
  if (!response.ok) {
    throw new Error('assets/config.json could not be read (' + response.status + ')');
  }
  const config = (await response.json()) as AppConfig;
  if (!config.hotel || (!config.apiBase && (!config.subDomain || !config.domain))) {
    throw new Error('assets/config.json needs hotel and either apiBase or subDomain + domain');
  }
  AppComponent.applyConfig(config);
}
