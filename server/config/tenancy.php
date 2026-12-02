<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Hotel resolution
    |--------------------------------------------------------------------------
    |
    | Every API request belongs to one hotel. It is found from the request host
    | (hotels.domain), then from the header below (hotels.slug). When neither is
    | present, default_hotel (a hotel id) is used. Leave default_hotel empty in
    | production so that a request that names no hotel is refused.
    |
    */

    'default_hotel' => env('TENANCY_DEFAULT_HOTEL'),

    'header' => 'X-Hotel',

    // seconds a hotel row is kept in the cache
    'cache_seconds' => 300,

    /*
    |--------------------------------------------------------------------------
    | Tables that belong to a hotel
    |--------------------------------------------------------------------------
    |
    | table => the column that holds the hotel id. Models of these tables only
    | see the rows of the current hotel. facilitytypes and elevator_floors are
    | lists shared by all hotels.
    |
    */

    'tables' => [
        'buildings' => 'hotel_id',
        'floors' => 'hotel_id',
        'rooms' => 'hotel',
        'suites' => 'Hotel',
        'roomtypes' => 'hotelId',
        'clients' => 'Hotel',
        'bookings' => 'Hotel',
        'projectsvariables' => 'Hotel',
        'facilitys' => 'Hotel',
        'facilityusers' => 'hotel_id',
        'restaurantmenues' => 'Hotel',
        'restaurantitems' => 'Hotel',
        'restaurantorders' => 'Hotel',
        'restaurantorderitems' => 'hotel_id',
        'serviceemployees' => 'hotel_id',
        'serviceorders' => 'Hotel',
        'serverdevices' => 'hotel_id',
        'doorsopens' => 'hotel_id',
        'otherinvoices' => 'hotel_id',
        'laundryitems' => 'Hotel',
        'coffeeshopmenues' => 'Hotel',
        'coffeeshopitems' => 'Hotel',
        'parkings' => 'hotel_id',
        'elevators' => 'hotel_id',
        'room_moves' => 'hotel_id',
        'pms_settings' => 'hotel_id',
        'pms_events' => 'hotel_id',
        'pms_entity_versions' => 'hotel_id',
        'pms_room_map' => 'hotel_id',
        'pms_suite_map' => 'hotel_id',
        'pms_outbox' => 'hotel_id',
        'pms_item_map' => 'hotel_id',
        'pms_charges' => 'hotel_id',
        'pms_differences' => 'hotel_id',
        'pms_revenue_codes' => 'hotel_id',
        'maintenance_requests' => 'hotel_id',
        'maintenance_request_events' => 'hotel_id',
        'maintenance_request_photos' => 'hotel_id',
        'assistant_conversations' => 'hotel_id',
        'assistant_messages' => 'hotel_id',
    ],

];
