<?php
declare(strict_types=1);

/**
 * Create all tables from database/schema.sql on the configured database.
 * The schema is written for SQLite; for MySQL/MariaDB it is converted on the fly:
 *   AUTOINCREMENT -> AUTO_INCREMENT, utf8mb4 + InnoDB, "CREATE INDEX IF NOT EXISTS" -> plain CREATE INDEX
 *   (an already existing index is simply skipped).
 * Returns the number of statements that were run.
 */
function db_install(): int
{
    $pdo = db();
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $schema = preg_replace('~--[^\n]*~', '', (string) file_get_contents(ROOT_DIR . '/database/schema.sql'));
    $n = 0;
    foreach (array_filter(array_map('trim', explode(';', $schema))) as $sql) {
        if ($driver === 'mysql') {
            $sql = str_replace('AUTOINCREMENT', 'AUTO_INCREMENT', $sql);
            if (str_starts_with($sql, 'CREATE TABLE')) {
                $sql = preg_replace('~\s*REFERENCES\s+\w+\(\w+\)(\s+ON DELETE CASCADE)?~', '', $sql);   // inline FKs are ignored by MySQL anyway
                $sql .= ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            } elseif (str_starts_with($sql, 'CREATE INDEX IF NOT EXISTS')) {
                $sql = str_replace('CREATE INDEX IF NOT EXISTS', 'CREATE INDEX', $sql);
            }
        }
        try { $pdo->exec($sql); $n++; }
        catch (PDOException $e) { if ($driver === 'mysql' && ($e->errorInfo[1] ?? 0) === 1061) continue; throw $e; }  // duplicate index name
    }
    if ($driver === 'mysql') {
        // A first install attempt may have created notes.id without AUTO_INCREMENT; make sure it has it.
        try { $pdo->exec('ALTER TABLE notes MODIFY id INT NOT NULL AUTO_INCREMENT'); } catch (PDOException $e) { /* already fine */ }
    }
    return $n;
}

/**
 * Import content/places.json + database/photos.json into the database (replaces the content tables;
 * users, stories, comments etc. are never touched). Returns [summary string, list of warnings].
 */
function import_content(): array
{
    global $CONFIG;
    $content = json_decode((string) file_get_contents(ROOT_DIR . '/content/places.json'), true, 512, JSON_THROW_ON_ERROR);
    $photos  = json_decode((string) file_get_contents(ROOT_DIR . '/database/photos.json'), true, 512, JSON_THROW_ON_ERROR);

    db_install();
    $pdo = db();
    $warn = [];
    $J = fn($v) => json_encode($v ?? [], JSON_UNESCAPED_UNICODE);

    $pdo->beginTransaction();
    foreach (['notes', 'photos', 'cities', 'countries', 'settings'] as $t) $pdo->exec("DELETE FROM $t");

    $st = $pdo->prepare('INSERT INTO settings (name, value) VALUES (?, ?)');
    foreach (['home', 'trips', 'hero', 'finale', 'featuredDay'] as $k) if (isset($content[$k])) $st->execute([$k, $J($content[$k])]);

    $countries = $content['countries'] ?? [];
    foreach ($photos as $p) {
        if (!isset($countries[$p['country']])) {
            $countries[$p['country']] = ['name' => ucwords(str_replace('-', ' ', $p['country']))];
            $warn[] = "country '{$p['country']}' has photos but no entry in places.json (add name + iso code)";
        }
    }
    $st = $pdo->prepare('INSERT INTO countries (slug,name,iso,cover,capital,population,currency,language,eu_since,intro,traditions,foods,geography,facts) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    foreach ($countries as $slug => $c) {
        $st->execute([$slug, $c['name'], $c['iso'] ?? null, $c['cover'] ?? null, $c['capital'] ?? null, $c['population'] ?? null,
            $c['currency'] ?? null, $c['language'] ?? null, $c['euSince'] ?? null, $c['intro'] ?? null,
            $J($c['traditions'] ?? []), $J($c['foods'] ?? []), $J($c['geography'] ?? []), $J($c['facts'] ?? [])]);
    }

    $cities = [];
    foreach ($content['cities'] ?? [] as $c) $cities[$c['id']] = $c;
    foreach ($photos as $p) {
        if (!isset($cities[$p['city']])) {
            $cities[$p['city']] = ['id' => $p['city'], 'country' => $p['country'], 'name' => ucwords(str_replace('-', ' ', $p['city'])), 'cover' => $p['id']];
            $warn[] = "city '{$p['city']}' has photos but no entry in places.json (add coordinates, texts and guide)";
        }
    }
    $ids = array_column($photos, 'id', 'id');
    $st = $pdo->prepare('INSERT INTO cities (slug,country_slug,name,lat,lng,tagline,intro,duration,cover,guide_cover,highlights,guide,timeline,landmarks,extras) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    foreach ($cities as $c) {
        foreach (['cover', 'guideCover'] as $k) if (!empty($c[$k]) && !isset($ids[$c[$k]])) $warn[] = "{$c['id']}.$k '{$c[$k]}' is not an optimised photo";
        foreach ($c['landmarks'] ?? [] as $l) if (!empty($l['photo']) && !isset($ids[$l['photo']])) $warn[] = "{$c['id']} landmark photo '{$l['photo']}' missing";
        $st->execute([$c['id'], $c['country'], $c['name'], $c['ll'][1] ?? null, $c['ll'][0] ?? null, $c['tagline'] ?? null, $c['intro'] ?? null,
            $c['duration'] ?? null, $c['cover'] ?? null, $c['guideCover'] ?? null, $J($c['highlights'] ?? []), $J($c['guide'] ?? []),
            $J($c['timeline'] ?? []), $J($c['landmarks'] ?? []), $J($c['extras'] ?? (object) [])]);
    }

    $st = $pdo->prepare('INSERT INTO notes (city_slug, photo, title, body, sort) VALUES (?,?,?,?,?)');
    foreach ($content['notes'] ?? [] as $i => $n) {
        if (!isset($ids[$n['photo']])) $warn[] = "note photo '{$n['photo']}' missing";
        $st->execute([$n['city'], $n['photo'], $n['title'], $n['text'], $i]);
    }

    $st = $pdo->prepare('INSERT INTO photos (id,country,city,file,taken,landscape,color,width,height,lat,lng) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    foreach ($photos as $p) {
        $st->execute([$p['id'], $p['country'], $p['city'], $p['file'], $p['taken'] ?: null, $p['orientation'] === 'landscape' ? 1 : 0,
            $p['color'], $p['width'], $p['height'], $p['lat'], $p['lng']]);
    }
    $pdo->commit();

    return [sprintf('Imported %d countries, %d cities, %d notes, %d photos', count($countries), count($cities), count($content['notes'] ?? []), count($photos)), $warn];
}
