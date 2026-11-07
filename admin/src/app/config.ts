/** What changes from an installation to another: the address of the GRMS server (public/config.json, read before the application starts). */
export class Config {
  static apiBase = '';

  static async load(): Promise<void> {
    const response = await fetch('config.json', { cache: 'no-store' });
    if (!response.ok) {
      throw new Error('config.json could not be read (' + response.status + ')');
    }
    const data = await response.json();
    if (!data.apiBase) {
      throw new Error('config.json needs apiBase');
    }
    Config.apiBase = String(data.apiBase).replace(/\/+$/, '');
  }
}
