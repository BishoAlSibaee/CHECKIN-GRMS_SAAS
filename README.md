# GRMS

Multi-hotel guest room management system.

- `server/` Laravel API (multi-tenant, PMS link)
- `reception/` Angular reception app
- `guest/` Angular guest app
- `admin/` Angular admin dashboard
- `android/` Android apps (installer, controller, housekeeping, restaurant, core)

Secrets are never committed: `.env`, Firebase service account and google-services files, keystores. See `server/.env.example` and `android/keystore.properties.example`.
