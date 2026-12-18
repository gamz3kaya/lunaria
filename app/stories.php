<?php
declare(strict_types=1);

/* ---------------------------------------------------------------
   Travel stories: data access, photo processing, safe rendering
   --------------------------------------------------------------- */

const STORY_MAX_PHOTOS = 12;
const STORY_PHOTO_MAX_BYTES = 15 * 1024 * 1024;
const STORY_PHOTO_LONG = 2000;     // long side of the large version
const STORY_PHOTO_THUMB = 640;

/** One story with its author and photos, or null. */
function story_get(int $id): ?array
{
    $st = db()->prepare('SELECT s.*, u.username, u.display_name, u.avatar, u.bio AS author_bio
                         FROM stories s JOIN users u ON u.id = s.user_id WHERE s.id = ?');
    $st->execute([$id]);
    $s = $st->fetch();
    return $s ? story_hydrate($s, true) : null;
}

/**
 * Published stories (newest first). Filters: user_id, country_iso, city_slug, exclude.
 * Owners may also see their drafts with ['with_drafts_of' => userId].
 */
function stories_list(array $f = [], int $limit = 24, int $offset = 0): array
{
    $where = [];
    $args = [];
    if (!empty($f['with_drafts_of'])) { $where[] = "(s.status = 'published' OR s.user_id = ?)"; $args[] = (int) $f['with_drafts_of']; }
    else $where[] = "s.status = 'published'";
    foreach (['user_id' => 's.user_id', 'country_iso' => 's.country_iso', 'city_slug' => 's.city_slug'] as $k => $col) {
        if (isset($f[$k]) && $f[$k] !== '') { $where[] = "$col = ?"; $args[] = $f[$k]; }
    }
    if (!empty($f['exclude'])) { $where[] = 's.id <> ?'; $args[] = (int) $f['exclude']; }
    if (isset($f['user_ids'])) {                       // "following" feed: only these authors (empty list = nothing)
        $ids = array_values(array_map('intval', $f['user_ids']));
        $where[] = $ids ? 's.user_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')' : '1 = 0';
        array_push($args, ...$ids);
    }
    if (!empty($f['q'])) {
        $where[] = '(LOWER(s.title) LIKE ? OR LOWER(s.city) LIKE ? OR LOWER(s.body) LIKE ?)';
        $q = '%' . mb_strtolower($f['q']) . '%';
        array_push($args, $q, $q, $q);
    }
    $sql = 'SELECT s.*, u.username, u.display_name, u.avatar FROM stories s JOIN users u ON u.id = s.user_id
            WHERE ' . implode(' AND ', $where) . ' ORDER BY COALESCE(s.published_at, s.updated_at) DESC, s.id DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
    $st = db()->prepare($sql);
    $st->execute($args);
    return array_map(fn($s) => story_hydrate($s, false), $st->fetchAll());
}

function stories_count(array $f = []): int
{
    $where = ["status = 'published'"];
    $args = [];
    foreach (['user_id', 'country_iso', 'city_slug'] as $k) if (isset($f[$k]) && $f[$k] !== '') { $where[] = "$k = ?"; $args[] = $f[$k]; }
    $st = db()->prepare('SELECT COUNT(*) FROM stories WHERE ' . implode(' AND ', $where));
    $st->execute($args);
    return (int) $st->fetchColumn();
}

/** Countries that have published stories: iso => count */
function stories_countries(): array
{
    $out = [];
    foreach (db()->query("SELECT country_iso, COUNT(*) n FROM stories WHERE status = 'published' AND country_iso IS NOT NULL GROUP BY country_iso ORDER BY n DESC") as $r) {
        $out[$r['country_iso']] = (int) $r['n'];
    }
    return $out;
}

function story_photos(int $storyId): array
{
    $st = db()->prepare('SELECT * FROM story_photos WHERE story_id = ? ORDER BY sort, id');
    $st->execute([$storyId]);
    return $st->fetchAll();
}

function story_hydrate(array $s, bool $withPhotos): array
{
    $s['tips'] = j($s['tips']);
    $s['photos'] = $withPhotos ? story_photos((int) $s['id']) : [];
    $cover = null;
    if ($s['cover_id']) {
        $st = db()->prepare('SELECT * FROM story_photos WHERE id = ? AND story_id = ?');
        $st->execute([$s['cover_id'], $s['id']]);
        $cover = $st->fetch() ?: null;
    }
    if (!$cover) {
        $st = db()->prepare('SELECT * FROM story_photos WHERE story_id = ? ORDER BY sort, id LIMIT 1');
        $st->execute([$s['id']]);
        $cover = $st->fetch() ?: null;
    }
    $s['cover'] = $cover;
    $st = db()->prepare('SELECT COUNT(*) FROM story_photos WHERE story_id = ?');
    $st->execute([$s['id']]);
    $s['photo_count'] = (int) $st->fetchColumn();
    $s['country_name'] = $s['country_iso'] ? (world_countries()[$s['country_iso']] ?? null) : null;
    $n = db()->prepare('SELECT (SELECT COUNT(*) FROM story_likes WHERE story_id = ?), (SELECT COUNT(*) FROM comments WHERE story_id = ?)');
    $n->execute([$s['id'], $s['id']]);
    [$s['likes'], $s['comments']] = array_map('intval', $n->fetch(PDO::FETCH_NUM));
    return $s;
}

function story_url(array $s): string
{
    return 'story.php?id=' . (int) $s['id'];
}

function story_photo_url(int $storyId, string $file, int $w = 2000): string
{
    return 'uploads/stories/' . $storyId . '/' . rawurlencode($file) . '-' . ($w <= STORY_PHOTO_THUMB ? STORY_PHOTO_THUMB : STORY_PHOTO_LONG) . '.webp';
}

function story_cover_url(array $s, int $w = 2000): string
{
    return $s['cover'] ? story_photo_url((int) $s['id'], $s['cover']['file'], $w) : '';
}

/** "12–15 Oct 2026" from two dates (either may be empty). */
function story_dates(array $s): string
{
    $d = array_values(array_filter([$s['travel_start'], $s['travel_end'] ?: $s['travel_start']]));
    return $d ? range_label(array_values(array_unique($d))) : '';
}

/** Minutes to read (≈ 200 words per minute). */
function reading_time(string $text): int
{
    return max(1, (int) round(str_word_count(strip_tags($text)) / 200));
}

/**
 * Render the story text safely: everything is escaped first, then
 * blank lines become paragraphs, "## " lines become subheadings, **x** bold and *x* italic.
 * Returns a list of HTML blocks so photos can be placed between them.
 */
function story_blocks(string $body): array
{
    $body = str_replace(["\r\n", "\r"], "\n", trim($body));
    $blocks = [];
    foreach (preg_split("~\n\s*\n~", $body) as $chunk) {
        $chunk = trim($chunk);
        if ($chunk === '') continue;
        if (str_starts_with($chunk, '## ')) {
            $blocks[] = '<h2 class="st-h">' . e(trim(substr($chunk, 3))) . '</h2>';
            continue;
        }
        $html = e($chunk);
        $html = preg_replace('~\*\*(.+?)\*\*~s', '<strong>$1</strong>', $html);
        $html = preg_replace('~(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])~s', '<em>$1</em>', $html);
        $blocks[] = '<p>' . nl2br($html, false) . '</p>';
    }
    return $blocks;
}

/** Match a free-text city to one of the atlas cities (by name or slug, accents ignored). */
function story_match_city(string $city): ?string
{
    $norm = fn($s) => strtolower(trim((string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s)));
    $n = $norm($city);
    if ($n === '') return null;
    foreach (atlas_cities() as $c) {
        if ($n === $norm($c['name']) || $n === $c['id']) return $c['id'];
    }
    $aliases = ['prague' => 'prague', 'praha' => 'prague', 'krakow' => 'krakow', 'cracow' => 'krakow', 'berlin' => 'berlin'];
    return isset($aliases[$n], atlas_cities()[$aliases[$n]]) ? $aliases[$n] : null;
}

/** $_FILES['x'] with multiple files -> list of single-file arrays. */
function files_list(?array $f): array
{
    if (!$f || !isset($f['name'])) return [];
    if (!is_array($f['name'])) return [$f];
    $out = [];
    foreach ($f['name'] as $i => $_) {
        if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $out[] = ['name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

/**
 * Validate one uploaded photo and save two WebP sizes. The original is never kept
 * (re-encoding strips EXIF data such as GPS location).
 * Returns [['file'=>, 'width'=>, 'height'=>, 'color'=>], null] or [null, error].
 */
function story_photo_save(int $storyId, array $file): array
{
    $label = '“' . mb_substr((string) ($file['name'] ?? 'photo'), 0, 40) . '”';
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, "$label could not be uploaded (too large?)."];
    if ($file['size'] > STORY_PHOTO_MAX_BYTES) return [null, "$label is larger than 15 MB."];
    if (!is_uploaded_file($file['tmp_name'])) return [null, "$label is not a valid upload."];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $loaders = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'];
    if (!isset($loaders[$mime])) return [null, "$label is not a JPG, PNG or WebP image."];
    $info = @getimagesize($file['tmp_name']);
    if (!$info || $info[0] < 300 || $info[1] < 200 || $info[0] * $info[1] > 60_000_000) return [null, "$label is too small or too large."];

    @ini_set('memory_limit', '512M');
    $src = @$loaders[$mime]($file['tmp_name']);
    if (!$src) return [null, "$label could not be read."];
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $o = (@exif_read_data($file['tmp_name'])['Orientation'] ?? 1);
        $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($rot) $src = imagerotate($src, $rot, 0);
    }
    $w = imagesx($src); $h = imagesy($src);
    $dir = ROOT_DIR . '/public/uploads/stories/' . $storyId;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(10));
    foreach ([STORY_PHOTO_LONG => 80, STORY_PHOTO_THUMB => 74] as $long => $q) {
        $scale = min(1, $long / max($w, $h));
        $nw = max(1, (int) round($w * $scale)); $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagewebp($dst, "$dir/$name-$long.webp", $q);
        imagedestroy($dst);
    }
    $px = imagecreatetruecolor(1, 1);                                   // average colour for the placeholder
    imagecopyresampled($px, $src, 0, 0, 0, 0, 1, 1, $w, $h);
    $rgb = imagecolorat($px, 0, 0);
    imagedestroy($px); imagedestroy($src);
    return [['file' => $name, 'width' => $w, 'height' => $h, 'color' => sprintf('#%06x', $rgb & 0xFFFFFF)], null];
}

function story_photo_delete(int $storyId, string $file): void
{
    if (!preg_match('~^[a-f0-9]{20}$~', $file)) return;
    foreach ([STORY_PHOTO_LONG, STORY_PHOTO_THUMB] as $w) @unlink(ROOT_DIR . "/public/uploads/stories/$storyId/$file-$w.webp");
}

function story_delete(int $storyId): void
{
    foreach (story_photos($storyId) as $p) story_photo_delete($storyId, $p['file']);
    @rmdir(ROOT_DIR . '/public/uploads/stories/' . $storyId);
    foreach (['story_photos' => 'story_id', 'story_likes' => 'story_id', 'comments' => 'story_id'] as $t => $col) {
        db()->prepare("DELETE FROM $t WHERE $col = ?")->execute([$storyId]);
    }
    db()->prepare("DELETE FROM saves WHERE kind = 'story' AND ref = ?")->execute([(string) $storyId]);
    db()->prepare('DELETE FROM stories WHERE id = ?')->execute([$storyId]);
}
