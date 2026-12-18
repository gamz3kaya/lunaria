<?php
require __DIR__ . '/../app/bootstrap.php';
/*
 * One-time web installer / content updater for servers without a terminal.
 * Works only when app/config.local.php defines 'install_key' (a long random string):
 *     https://YOUR-DOMAIN/install.php?key=THE_SECRET
 * DELETE THIS FILE (or remove install_key) as soon as the site works.
 */
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
$key = (string) ($CONFIG['install_key'] ?? '');
if (strlen($key) < 16) { http_response_code(404); exit("Not available.\n"); }
if (!hash_equals($key, (string) ($_GET['key'] ?? ''))) { http_response_code(403); exit("Forbidden.\n"); }

try {
    [$summary, $warnings] = import_content();
    echo "OK  $summary\n";
    foreach ($warnings as $w) echo "  ! $w\n";
    echo "\nDatabase: " . db()->getAttribute(PDO::ATTR_DRIVER_NAME) . "\n";
    echo "Now delete public/install.php from the server (and install_key from config.local.php).\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo "FAILED: " . $e->getMessage() . "\n";
}