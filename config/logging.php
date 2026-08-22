<?php

return [
    'default' => 'stack',
    
    'channels' => [
        'stack' => [
            'driver' => 'stack',
            'channels' => ['daily'],
        ],
        
        'daily' => [
            'driver' => 'daily',
            'path' => storage_path('logs'),
            'days' => 14,
        ],
    ],
];