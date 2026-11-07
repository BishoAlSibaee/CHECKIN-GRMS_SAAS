# Routes that do not ask for a token yet

Counted on the code, route by route: 265 routes of the controllers. **252 ask for a token** in the route file (see authentication.md; a route may take two or more kinds, `token:a|b`)
and **13 are open on purpose**, listed in `tests/ledgers/open-routes.php` (`public`): the logins (`users/login`, `users/loginProject`, `reservations/login`, `facilitys/loginFacilityUser`),
the pairing and renewing of devices (`pairRoom`, `refreshRoomToken`, `pairControlDevice`, `refreshControlDeviceToken`), `resendGuestCode`, `changeFacilityUserPassword` (it asks for the old password),
and three that carry nothing private: `getLogo`, `getfacilitys` and `getfacilitytypes` (the facility app shows the list before its login).

Nothing is pending any more. `RouteProtectionTest` fails when a new route is open and is not on the `public` list, so a route can not be forgotten.
