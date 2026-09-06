<?php

/**
 * MOVA Framework - Database Configuration
 */

return [
    'default' => env('DB_CONNECTION', 'mysql'),
    
    'connections' => [
        'mysql' => [
            'driver'    => 'mysql',
            'host'      => env('DB_HOST', '127.0.0.1'),
            'port'      => env('DB_PORT', '3306'),
            'database'  => env('DB_DATABASE', 'mova_db'),
            'username'  => env('DB_USERNAME', 'root'),
            'password'  => env('DB_PASSWORD', ''),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ],
        
        'pgsql' => [
            'driver'    => 'pgsql',
            'host'      => env('DB_HOST', '127.0.0.1'),
            'port'      => env('DB_PORT', '5432'),
            'database'  => env('DB_DATABASE', 'mova_db'),
            'username'  => env('DB_USERNAME', 'root'),
            'password'  => env('DB_PASSWORD', ''),
            'charset'   => 'utf8',
        ],
        
        'sqlite' => [
            'driver'    => 'sqlite',
            'database'  => __DIR__ . '/../database/mova.sqlite',
        ],
        
        // Multi-tenant connection (optional)
        'tenant' => [
            'driver'    => env('DB_TENANT_CONNECTION', 'mysql'),
            'host'      => env('DB_TENANT_HOST', '127.0.0.1'),
            'port'      => env('DB_TENANT_PORT', '3306'),
            'database'  => env('DB_TENANT_DATABASE', 'mova_tenant_{tenant}'),
            'username'  => env('DB_TENANT_USERNAME', 'root'),
            'password'  => env('DB_TENANT_PASSWORD', ''),
            // When the tenant driver is sqlite, this path wins over
            // `database` above (supports the {tenant} placeholder).
            'sqlite_path' => env('DB_TENANT_SQLITE_PATH', null),
            // Tenant resolution behaviour (see TenantManager).
            'enabled'   => env('MULTI_TENANT', false),
            'resolver'  => env('TENANT_RESOLVER', 'subdomain'), // subdomain|header|fixed
            'header'    => 'X-Tenant-ID',
            'default'   => env('TENANT_DEFAULT', 'public'),
        ],
    ],
    
    'migrations_table' => 'migrations',
];