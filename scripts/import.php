<?php
/**
 * Imports content/places.json and database/photos.json into the database.
 *   tools\php\php.exe scripts\import.php
 * Workflow for new photos / places:
 *   1) photos-raw/<country>/<city>/...           (add the photographs)
 *   2) venv python scripts/optimize_photos.py    (WebP sizes + database/photos.json)
 *   3) content/places.json                       (add the country / city texts)
 *   4) php scripts/import.php                    (this script)
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
require __DIR__ . '/../app/bootstrap.php';
[$summary, $warnings] = import_content();
echo $summary . ' into ' . $CONFIG['db']['dsn'] . "\n";
foreach ($warnings as $w) fwrite(STDERR, "  ! $w\n");