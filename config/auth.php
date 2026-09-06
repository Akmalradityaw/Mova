<?php

return [
    'defaults' => [
        'guard' => 'web',
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    'providers' => [
        'users' => [
            'model' => env('AUTH_MODEL', \App\Entities\User::class),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Roles & Permissions (RBAC, config-driven)
    |--------------------------------------------------------------------------
    |
    | Map each role to its permissions. The '*' permission grants everything.
    | A user's roles resolve from (in order): getRoles() method override,
    | the `role` attribute (string or array), then the `user_roles` map
    | below keyed by user identifier or email.
    |
    */

    'roles' => [
        'admin'  => ['*'],
        'editor' => ['posts.view', 'posts.create', 'posts.edit'],
        'viewer' => ['posts.view'],
    ],

    'user_roles' => [
        // 'user-id-or-email' => ['editor'],
    ],
];