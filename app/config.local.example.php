<?php
/**
 * Live-server settings. Copy this file to config.local.php (same folder) and fill it in.
 */
return [
    'debug'    => false,
    'base_url' => 'https://www.YOUR-DOMAIN.com',     // no trailing slash

    // Needed only once: lets you open https://YOUR-DOMAIN/install.php?key=... to create the tables.
    // Use a long random string, then delete install.php and this line when the site works.
    'install_key' => 'PUT-A-LONG-RANDOM-STRING-HERE',

    // MySQL / MariaDB from your hosting control panel:
    'db' => [
        'dsn'  => 'mysql:host=localhost;dbname=DATABASE_NAME;charset=utf8mb4',
        'user' => 'DATABASE_USER',
        'pass' => 'DATABASE_PASSWORD',
    ],
];