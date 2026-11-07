# GRMS Admin (the dashboard of the operators)

Angular 18, a page of the browser only. It talks to `/api/admin` of the GRMS server (see `docs/grms-changes-for-pms.md` and `docs/admin.md` in the backend repository).

* `public/config.json` has `apiBase`, the address of the GRMS server: one build for every installation.
* Login: email + password, and the code of an authenticator app when the operator turned the second step on (Account > Turn it on).
* Screens: the hotels with the numbers of today and what needs attention, one hotel (history, tablets secret, the link with its PMS and its keys), add a hotel, the account (password, second step).
* `npm start` for development, `npm run build` for production (`dist/grms-admin/browser`).
* Operators are made on the server: `php artisan admin:create <email> <name>` (a password is shown once). A lost phone and lost recovery codes: `php artisan admin:create <email> x --no-second-step`.
