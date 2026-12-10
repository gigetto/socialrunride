<?php

/*
| Subscription plans. Everyone is on "free" today and nothing is limited
| (null = unlimited). When paid tiers arrive, add plans here and set limits;
| the app already checks these values when creating events and RSVPs.
*/

return [
    'default' => 'free',

    'plans' => [
        'free' => [
            'name' => 'Free',
            'max_upcoming_events' => null,
            'max_attendees_per_event' => null,
        ],
    ],
];
