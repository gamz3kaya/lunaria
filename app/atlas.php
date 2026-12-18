<?php
declare(strict_types=1);

/* ---------------------------------------------------------------
   Data access for countries, cities, notes and photos.
   All queries use prepared statements; JSON columns are decoded here.
   --------------------------------------------------------------- */

function atlas_setting(string $name, $default = null)
{
    $st = db()->prepare('SELECT value FROM settings WHERE name = ?');
    $st->execute([$name]);
    $v = $st->fetchColumn();
    return $v === false ? $default : json_decode($v, true);
}

/** All cities that have photos, in order of the first visit, with photo statistics. */
function atlas_cities(): array
{
    static $cache = null;
    if ($cache !== null) return $cache;

    $stats = [];
    foreach (db()->query('SELECT city, COUNT(*) AS n, MIN(taken) AS first, MAX(taken) AS last FROM photos GROUP BY city') as $r) {
        $stats[$r['city']] = ['count' => (int) $r['n'], 'first' => $r['first'], 'last' => $r['last'], 'dates' => []];
    }
    foreach (db()->query('SELECT DISTINCT city, SUBSTR(taken, 1, 10) AS d FROM photos WHERE taken IS NOT NULL ORDER BY d') as $r) {
        $stats[$r['city']]['dates'][] = $r['d'];
    }

    $home = atlas_setting('home');
    $cache = [];
    foreach (db()->query('SELECT * FROM cities') as $c) {
        if (empty($stats[$c['slug']])) continue;            // no photos yet -> not published
        $s = $stats[$c['slug']];
        $s['days'] = count($s['dates']);
        $ll = ($c['lat'] !== null && $c['lng'] !== null) ? [(float) $c['lng'], (float) $c['lat']] : null;
        $cache[$c['slug']] = [
            'id'         => $c['slug'],
            'country'    => $c['country_slug'],
            'name'       => $c['name'],
            'll'         => $ll,
            'tagline'    => $c['tagline'],
            'intro'      => $c['intro'],
            'duration'   => $c['duration'],
            'cover'      => $c['cover'],
            'guideCover' => $c['guide_cover'] ?: $c['cover'],
            'highlights' => j($c['highlights']),
            'guide'      => j($c['guide']),
            'timeline'   => j($c['timeline']),
            'landmarks'  => j($c['landmarks']),
            'extras'     => j($c['extras']),
            'stats'      => $s,
            'km'         => ($home && $ll) ? km_between($home['ll'], $ll) : null,
        ];
    }
    uasort($cache, fn($a, $b) => strcmp((string) $a['stats']['first'], (string) $b['stats']['first']));
    return $cache;
}

function atlas_city(string $slug): ?array
{
    return atlas_cities()[$slug] ?? null;
}

/** Countries that have at least one published city, in order of the first visit. */
function atlas_countries(): array
{
    static $cache = null;
    if ($cache !== null) return $cache;
    $rows = [];
    foreach (db()->query('SELECT * FROM countries') as $r) $rows[$r['slug']] = $r;
    $cache = [];
    foreach (atlas_cities() as $c) {
        $k = $c['country'];
        if (!isset($cache[$k])) {
            $r = $rows[$k] ?? ['slug' => $k, 'name' => ucfirst($k)];
            $cache[$k] = [
                'id' => $k, 'name' => $r['name'], 'iso' => $r['iso'] ?? null, 'cover' => ($r['cover'] ?? null) ?: $c['cover'],
                'capital' => $r['capital'] ?? null, 'population' => $r['population'] ?? null, 'currency' => $r['currency'] ?? null,
                'language' => $r['language'] ?? null, 'euSince' => $r['eu_since'] ?? null, 'intro' => $r['intro'] ?? '',
                'traditions' => j($r['traditions'] ?? null), 'foods' => j($r['foods'] ?? null),
                'geography' => j($r['geography'] ?? null), 'facts' => j($r['facts'] ?? null),
                'cities' => [], 'photos' => 0, 'dates' => [],
            ];
        }
        $cache[$k]['cities'][] = $c['id'];
        $cache[$k]['photos'] += $c['stats']['count'];
        $cache[$k]['dates'] = array_values(array_unique(array_merge($cache[$k]['dates'], $c['stats']['dates'])));
        sort($cache[$k]['dates']);
    }
    return $cache;
}

function atlas_country(string $slug): ?array
{
    return atlas_countries()[$slug] ?? null;
}

function atlas_notes(?string $city = null): array
{
    $sql = 'SELECT city_slug AS city, photo, title, body AS text FROM notes' . ($city ? ' WHERE city_slug = ?' : '') . ' ORDER BY sort, id';
    $st = db()->prepare($sql);
    $st->execute($city ? [$city] : []);
    $published = atlas_cities();
    return array_values(array_filter($st->fetchAll(), fn($n) => isset($published[$n['city']])));
}

/** Compact photo list: [country, city, file, taken, landscape(0/1), color] */
function atlas_photos(?string $city = null): array
{
    $sql = 'SELECT country, city, file, taken, landscape, color FROM photos' . ($city ? ' WHERE city = ?' : '') . ' ORDER BY taken, file';
    $st = db()->prepare($sql);
    $st->execute($city ? [$city] : []);
    return array_map(fn($r) => [$r['country'], $r['city'], $r['file'], (string) $r['taken'], (int) $r['landscape'], $r['color']], $st->fetchAll());
}

/** Frames for the "one day" flipbook. */
function atlas_day(): array
{
    $fd = atlas_setting('featuredDay', []);
    $city = $fd['city'] ?? null;
    $date = $fd['date'] ?? null;
    if (!$city || !atlas_city($city)) {   // fallback: the busiest single day
        $r = db()->query('SELECT city, SUBSTR(taken,1,10) AS d, COUNT(*) AS n FROM photos WHERE taken IS NOT NULL GROUP BY city, d ORDER BY n DESC LIMIT 1')->fetch();
        if (!$r) return ['city' => null, 'date' => null, 'count' => 0, 'frames' => []];
        [$city, $date] = [$r['city'], $r['d']];
    }
    $st = db()->prepare('SELECT id, taken, landscape FROM photos WHERE city = ? AND taken LIKE ? ORDER BY taken');
    $st->execute([$city, $date . '%']);
    $all = $st->fetchAll();
    $land = array_values(array_filter($all, fn($r) => (int) $r['landscape'] === 1));
    $step = max(1, intdiv(count($land), 60));
    $frames = [];
    foreach ($land as $i => $r) if ($i % $step === 0) $frames[] = [$r['id'], substr($r['taken'], 11, 5)];
    $last = end($land);
    $lastFrame = $frames ? $frames[count($frames) - 1][0] : null;
    if ($last && $lastFrame !== $last['id']) $frames[] = [$last['id'], substr($last['taken'], 11, 5)];
    return ['city' => $city, 'date' => $date, 'count' => count($all), 'frames' => $frames];
}

/** Everything the front-end scripts need, as one array (sent to the page as window.ATLAS). */
function atlas_payload(bool $withPhotos = true, bool $withDay = true): array
{
    $hero = atlas_setting('hero', []);
    if (!empty($hero['photo'])) {
        $st = db()->prepare('SELECT taken, city FROM photos WHERE id = ?');
        $st->execute([$hero['photo']]);
        if ($r = $st->fetch()) { $hero['taken'] = $r['taken']; $hero['city'] = $r['city']; }
    }
    $countries = [];
    foreach (atlas_countries() as $k => $c) $countries[$k] = ['name' => $c['name'], 'iso' => $c['iso']];
    $cities = [];
    foreach (atlas_cities() as $c) {
        $cities[] = array_intersect_key($c, array_flip(['id', 'country', 'name', 'll', 'tagline', 'cover', 'guideCover', 'highlights', 'guide', 'stats']));
    }
    return [
        'home'      => atlas_setting('home'),
        'trips'     => atlas_setting('trips', []),
        'hero'      => $hero,
        'countries' => $countries,
        'cities'    => $cities,
        'notes'     => atlas_notes(),
        'day'       => $withDay ? atlas_day() : ['frames' => []],
        'photos'    => $withPhotos ? atlas_photos() : [],
    ];
}

/** Great-circle distance in km between two [lng, lat] points. */
function km_between(array $a, array $b): int
{
    $r = M_PI / 180;
    $dLat = ($b[1] - $a[1]) * $r;
    $dLon = ($b[0] - $a[0]) * $r;
    $h = sin($dLat / 2) ** 2 + cos($a[1] * $r) * cos($b[1] * $r) * sin($dLon / 2) ** 2;
    return (int) round(6371 * 2 * atan2(sqrt($h), sqrt(1 - $h)));
}

/** "2026-11-04","2026-11-06" -> "4–6 Nov 2026" */
function range_label(array $dates, bool $withYear = true): string
{
    if (!$dates) return '';
    $a = explode('-', $dates[0]);
    $b = explode('-', end($dates));
    $m = fn($x) => date('M', mktime(0, 0, 0, (int) $x, 1));
    if (count($dates) === 1) $s = (int) $a[2] . ' ' . $m($a[1]);
    elseif ($a[0] === $b[0] && $a[1] === $b[1]) $s = (int) $a[2] . '–' . (int) $b[2] . ' ' . $m($a[1]);
    else $s = (int) $a[2] . ' ' . $m($a[1]) . ' – ' . (int) $b[2] . ' ' . $m($b[1]);
    return $withYear ? $s . ' ' . $b[0] : $s;
}
