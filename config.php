<?php
/**
 * DealsIndia configuration.
 * SQLite works out of the box (no setup). To use MySQL instead, change 'driver'
 * to 'mysql' and fill in host/name/user/pass — tables are created automatically.
 */
return [
    'db' => [
        'driver' => 'sqlite',                          // 'sqlite' or 'mysql'
        'path'   => __DIR__ . '/data/dealsindia.sqlite', // SQLite file
        'host'   => 'localhost',                       // MySQL only
        'name'   => 'dealsindia',
        'user'   => 'root',
        'pass'   => '',
    ],
    'timezone' => 'Asia/Kolkata',
    'debug'    => false,   // true shows PHP errors (turn off on a live site)
    // Secret used to protect cron.php when called over the web: cron.php?key=...
    'cron_key' => 'change-this-cron-key',
];
