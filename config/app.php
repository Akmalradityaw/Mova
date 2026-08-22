<?php

/**
 * MOVA Framework - Application Configuration
 */

return [
    'name'      => env('APP_NAME', 'MOVA'),
    'env'       => env('APP_ENV', 'production'),
    'debug'     => env('APP_DEBUG', false),
    'url'       => env('APP_URL', 'http://localhost'),
    'timezone'  => 'Asia/Jakarta',
    'locale'    => 'id',
    
    'key'       => env('APP_KEY', ''),
    
    'providers' => [
        // Service providers to be loaded
    ],
    
    'aliases'   => [
        // Class aliases
        'Route'     => \Mova\Routing\Route::class,
        'View'      => \Mova\View\View::class,
        'Session'   => \Mova\Session\Session::class,
        'DB'        => \Mova\Database\Database::class,
        'Auth'      => \Mova\Auth\Auth::class,
        'Event'     => \Mova\Events\Event::class,
        'Queue'     => \Mova\Queue\Queue::class,
    ],
];