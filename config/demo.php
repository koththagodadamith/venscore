<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Demonstration Account Passwords
    |--------------------------------------------------------------------------
    |
    | Set these environment variables only when running DatabaseSeeder.
    | No hardcoded public passwords are stored in the repository.
    |
    */
    'passwords' => [
        'admin' => env('DEMO_ADMIN_PASSWORD'),
        'buyer' => env('DEMO_BUYER_PASSWORD'),
        'reviewer' => env('DEMO_REVIEWER_PASSWORD'),
    ],

    'reset_passwords' => (bool) env('DEMO_RESET_PASSWORDS', false),
];

