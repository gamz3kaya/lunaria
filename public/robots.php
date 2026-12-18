<?php
require __DIR__ . '/../app/bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\n";
foreach (['/api.php', '/login.php', '/register.php', '/logout.php', '/account.php', '/saved.php', '/story_edit.php', '/uploads/avatars/', '/_v1/'] as $p) echo "Disallow: $p\n";
echo "\nSitemap: " . base_url() . "/sitemap.xml\n";