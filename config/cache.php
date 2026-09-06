<?php

return [
    'driver' => env('CACHE_DRIVER', 'file'),
    'default_ttl' => env('CACHE_TTL', 300),
    'prefix' => env('CACHE_PREFIX', ''),
];
