<?php

use App\Models\Pilot;

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | Pilots and administrators share one account table and one sign-in. The
    | "pilot" guard is the only guard; administrators are pilot accounts with
    | the is_admin flag and pass the admin middleware to reach /admin.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'pilot'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'pilots'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    */

    'guards' => [
        'pilot' => [
            'driver' => 'session',
            'provider' => 'pilots',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    */

    'providers' => [
        'pilots' => [
            'driver' => 'eloquent',
            'model' => Pilot::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    */

    'passwords' => [
        'pilots' => [
            'provider' => 'pilots',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
