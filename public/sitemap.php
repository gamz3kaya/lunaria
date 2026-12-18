<?php
require __DIR__ . '/../app/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');

$base = base_url();
$urls = [['/', null, 'weekly', '1.0'], ['/discover.php', null, 'weekly', '0.9'], ['/stories.php', null, 'daily', '0.8']];
foreach (atlas_countries() as $k => $c) $urls[] = ['/country.php?c=' . $k, null, 'monthly', '0.7'];
foreach (atlas_cities() as $id => $c) $urls[] = ['/city.php?c=' . $id, substr((string) $c['stats']['last'], 0, 10), 'monthly', '0.8'];
foreach (stories_list([], 5000) as $s) $urls[] = ['/story.php?id=' . $s['id'], substr((string) $s['updated_at'], 0, 10), 'monthly', '0.6'];
// public profiles only for people who have published at least one story
foreach (db()->query("SELECT DISTINCT u.username FROM users u JOIN stories s ON s.user_id = u.id WHERE s.status = 'published'") as $r) $urls[] = ['/profile.php?u=' . $r['username'], null, 'weekly', '0.4'];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$path, $mod, $freq, $prio]) {
    echo '  <url><loc>' . htmlspecialchars($base . $path, ENT_XML1) . '</loc>' . ($mod ? '<lastmod>' . $mod . '</lastmod>' : '') . '<changefreq>' . $freq . '</changefreq><priority>' . $prio . '</priority></url>' . "\n";
}
echo '</urlset>' . "\n";