<?php
/**
 * Default configuration (works as-is on a local computer).
 * On a server, copy app/config.local.example.php to app/config.local.php and edit it —
 * config.local.php is never overwritten by updates and must never be shared.
 */
$config = [
    'site_name' => 'Lunaria',
    'debug'     => true,          // show PHP errors (local only); config.local.php sets false for the live site
    'base_url'  => '',            // e.g. https://www.example.com  — empty = detect from the request
    'db' => [
        'dsn'  => 'sqlite:' . dirname(__DIR__) . '/database/atlas.sqlite',
        'user' => null,
        'pass' => null,
    ],
    'media_url' => 'media/',
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}
return $config;