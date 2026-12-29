<?php

$postgres = [
    'driver' => 'pgsql',
    'host' => '127.0.0.1',
    'port' => '5432',
    'charset' => 'utf8',
    'prefix' => '',
    'prefix_indexes' => true,
    'search_path' => 'public',
    'sslmode' => 'prefer', // Neon's URL overrides this with sslmode=require
];

return [

    'default' => env('DB_CONNECTION', 'pgsql'),

    // The url holds the host, database, user and password, and overrides the values above.
    'connections' => [
        'pgsql' => [...$postgres, 'url' => env('DB_URL')],

        // Used only by the automated tests (see phpunit.xml and tests/TestCase.php).
        'pgsql_test' => [...$postgres, 'url' => env('TEST_DB_URL')],
    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

];
