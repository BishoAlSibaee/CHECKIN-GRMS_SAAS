<?php

/*
 * The routes of the controllers that do not ask for a login token.
 *
 * public:  a person gives a password to get a token (nothing to protect them with)
 * pending: not protected yet, see docs/open-routes.md. Protect one (token:staff, token:device ...) and take it out of this list,
 *          the test RouteProtectionTest fails when a route is on this list and is protected, or is open and not on this list.
 */

return [
    'public' => [
        'POST api/admin/login',
        'POST api/installer/login',
        'GET api/facilitys/getfacilitys',
        'GET api/facilitys/getfacilitytypes',
        'POST api/facilitys/changeFacilityUserPassword',
        'GET api/reservations/getLogo',
        'POST api/facilitys/loginFacilityUser',
        'POST api/reservations/login',
        'POST api/reservations/resendGuestCode',
        'POST api/roomsManagement/pairControlDevice',
        'POST api/roomsManagement/pairRoom',
        'POST api/roomsManagement/refreshControlDeviceToken',
        'POST api/roomsManagement/refreshRoomToken',
        'POST api/users/login',
        'POST api/users/loginProject',
    ],
    'pending' => [
    ],
];
