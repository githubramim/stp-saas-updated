<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Two-factor authentication
    |--------------------------------------------------------------------------
    |
    | Privileged accounts must verify a one-time code delivered to their email
    | after entering a password. Email delivery is used instead of adding an
    | external authenticator dependency; roles listed below are challenged on
    | every login. Set enabled=false only for a controlled legacy rollout.
    |
    */
    'two_factor' => [
        'enabled' => env('TWO_FACTOR_ENABLED', true),
        'roles' => ['admin'],
        'code_length' => 6,
        'ttl_minutes' => 5,
        'challenge_ttl_minutes' => 10,
    ],

];
