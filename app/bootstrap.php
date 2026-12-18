<?php
declare(strict_types=1);

/* ---------------------------------------------------------------
   Lunaria — application bootstrap
   Every public page starts with:  require __DIR__ . '/../app/bootstrap.php';
   --------------------------------------------------------------- */

define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));

$CONFIG = require APP_DIR . '/config.php';

/* ---------- error handling: friendly page + private log in production ---------- */
@mkdir(ROOT_DIR . '/storage', 0755, true);
ini_set('log_errors', '1');
ini_set('error_log', ROOT_DIR . '/storage/error.log');
ini_set('display_errors', $CONFIG['debug'] ? '1' : '0');
error_reporting(E_ALL);
if (!$CONFIG['debug']) {
    set_exception_handler(function (Throwable $e) {
        error_log(get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        if (!headers_sent()) { http_response_code(500); header('Content-Type: text/html; charset=utf-8'); }
        $f = __DIR__ . '/views/500.php';
        echo is_file($f) ? file_get_contents($f) : 'Something went wrong. Please try again later.';
    });
}

/* ---------- security headers (sent on every page) ---------- */
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header("Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src https://fonts.gstatic.com; "
        . "img-src 'self' data: blob:; "
        . "connect-src 'self' https://cdn.jsdelivr.net; "
        . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') header('Strict-Transport-Security: max-age=31536000');
}

/** Shared PDO connection (lazy). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        global $CONFIG;
        $pdo = new PDO($CONFIG['db']['dsn'], $CONFIG['db']['user'], $CONFIG['db']['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }
    }
    return $pdo;
}

/** Escape for HTML output. */
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Output trusted, editor-written HTML from the content file (only <b>, <em>, <i> and entities are allowed).
 * Anything else is escaped, so content can never inject scripts.
 */
function rich(?string $s): string
{
    $out = preg_replace('~&lt;(/?)(b|em|i)&gt;~', '<$1$2>', e($s));                                   // allowed tags
    return preg_replace('~&amp;(mdash|ndash|amp|rsquo|lsquo|ldquo|rdquo|hellip);~', '&$1;', $out);   // allowed entities
}

/** Decode a JSON column into an array. */
function j(?string $json): array
{
    if ($json === null || $json === '') return [];
    $v = json_decode($json, true);
    return is_array($v) ? $v : [];
}

/** URL of an optimised photo ("country/city/file") at a given width (640, 1280, 2200). */
function media(?string $id, int $w = 1280): string
{
    global $CONFIG;
    return $id ? $CONFIG['media_url'] . $id . '-' . $w . '.webp' : '';
}

/** Build an internal URL:  url('city', ['c' => 'krakow'])  ->  city.php?c=krakow */
function url(string $page, array $params = [], string $hash = ''): string
{
    $u = ($page === 'home' ? 'index' : $page) . '.php';
    if ($params) $u .= '?' . http_build_query($params);
    return $u . ($hash ? '#' . $hash : '');
}

/** Render a template from app/views with the given variables. */
function view(string $name, array $vars = []): void
{
    global $CONFIG;
    extract($vars, EXTR_SKIP);
    require APP_DIR . '/views/' . $name . '.php';
}

/** Absolute site address without trailing slash (from config, else from the current request). */
function base_url(): string
{
    global $CONFIG;
    if (!empty($CONFIG['base_url'])) return rtrim($CONFIG['base_url'], '/');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir;
}

/** Send a 404 page and stop. */
function not_found(string $what = 'page'): never
{
    http_response_code(404);
    view('404', ['what' => $what]);
    exit;
}

require APP_DIR . '/atlas.php';
require APP_DIR . '/auth.php';
require APP_DIR . '/stories.php';
require APP_DIR . '/social.php';
require APP_DIR . '/views/partials/actions.php';
require APP_DIR . '/install.php';
