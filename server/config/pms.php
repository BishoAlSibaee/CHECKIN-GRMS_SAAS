<?php

return [

    /*
    |--------------------------------------------------------------------------
    | The events of a PMS and the flow that switches each on
    |--------------------------------------------------------------------------
    |
    | docs/pms-contract.md, sections 5 and 8. A hotel has a mode (off / shadow / live) for each flow.
    |
    */

    'events' => [
        'reservation.created' => 'reservations',
        'reservation.updated' => 'reservations',
        'reservation.cancelled' => 'reservations',
        'guest.updated' => 'reservations',
        'stay.checked_in' => 'stays',
        'stay.checked_out' => 'stays',
        'stay.extended' => 'stays',
        'stay.shortened' => 'stays',
        'room.moved' => 'stays',
        'room.blocked' => 'housekeeping',
        'room.unblocked' => 'housekeeping',
    ],

    // the classes (App\Services\Pms\PmsEventHandler) that apply the events
    'handlers' => [
        \App\Services\Pms\ReservationHandler::class,
        \App\Services\Pms\StayHandler::class,
    ],

    // the flow that switches on each event GRMS sends
    'outbound' => [
        'room.housekeeping_status_changed' => 'housekeeping',
    ],

    // the wait before each new try of an event the PMS could not take (seconds); after the last one the event goes to the review
    'retry_seconds' => [10, 60, 300, 1800, 7200, 21600],

    // most events in one request
    'max_events' => 50,

];
