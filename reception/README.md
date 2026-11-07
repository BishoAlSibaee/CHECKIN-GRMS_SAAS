# CheckinSamples

This project was generated with [Angular CLI](https://github.com/angular/angular-cli) version 15.1.2.

## Development server

Run `ng serve` for a dev server. Navigate to `http://localhost:4200/`. The application will automatically reload if you change any of the source files.

## Code scaffolding

Run `ng generate component component-name` to generate a new component. You can also use `ng generate directive|pipe|service|class|guard|interface|enum|module`.

## Build

Run `ng build` to build the project. The build artifacts will be stored in the `dist/` directory.

## Running unit tests

Run `ng test` to execute the unit tests via [Karma](https://karma-runner.github.io).

## Running end-to-end tests

Run `ng e2e` to execute the end-to-end tests via a platform of your choice. To use this command, you need to first add a package that implements end-to-end testing capabilities.

## Further help

To get more help on the Angular CLI use `ng help` or go check out the [Angular CLI Overview and Command Reference](https://angular.io/cli) page.

## Configuration of a hotel

One build serves every hotel. What changes from a hotel to another is in `src/assets/config.json` (copied to `assets/config.json` of the build, it can be edited on the server without building again):

| field | meaning |
|---|---|
| `subDomain`, `domain` | the server of the hotel is `https://<subDomain>.<domain>` (used when `apiBase` is empty) |
| `apiBase` | the address of the server when it is not built from the two above, for example `https://api.checkin-grms.com` |
| `hotelSlug` | the name of the hotel on the server (header `X-Hotel`); leave empty when the address of the server already names the hotel |
| `hotel` | the node of the hotel in Firebase (`hotels.firebase_prefix` on the server) |
| `hotelId`, `ratcoProjectId` | the numbers of the hotel in the older services |

The requests to the server go through `src/app/api.interceptor.ts`: it adds `Authorization: Bearer <token>` and `X-Hotel`, and answers 401 (login ended: back to the login), 403 and 429 with one message.

## Tests

The old `*.spec.ts` files of the generated components do not compile any more. The tests that are kept up to date run with
`npx ng test --watch=false --browsers=ChromeHeadless --ts-config tsconfig.spec.api.json --include src/app/api.interceptor.spec.ts`
(Chrome is needed: set `CHROME_BIN`).
