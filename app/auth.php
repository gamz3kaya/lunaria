<?php
declare(strict_types=1);

/* ---------------------------------------------------------------
   Accounts: sessions, CSRF protection, users, login throttling, avatars
   --------------------------------------------------------------- */

const LOGIN_MAX_ATTEMPTS = 5;      // per window, per account name and per IP
const LOGIN_WINDOW       = 900;    // seconds (15 minutes)
const AVATAR_MAX_BYTES   = 5 * 1024 * 1024;
const AVATAR_SIZE        = 400;

function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    session_name('wa_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,      // not readable from JavaScript
        'samesite' => 'Lax',     // not sent on cross-site POSTs
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    session_boot();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Stop the request if the submitted token is missing or wrong. */
function csrf_check(): void
{
    session_boot();
    $sent = (string) ($_POST['csrf'] ?? '');
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(400);
        exit('Your session expired. Please go back, reload the page and try again.');
    }
}

/* ---------- flash messages & old input ---------- */

function flash(string $type, string $msg): void
{
    session_boot();
    $_SESSION['flash'][] = [$type, $msg];
}

function flashes(): array
{
    session_boot();
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

/** Only allow redirects to our own pages (prevents open redirects). */
function safe_next(?string $next, string $fallback = 'index.php'): string
{
    $next = (string) $next;
    return preg_match('~^[a-z][a-z_]*\.php(\?[A-Za-z0-9=&_%.-]*)?(#[A-Za-z0-9_-]*)?$~', $next) ? $next : $fallback;
}

/* ---------- current user ---------- */

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    session_boot();
    $user = null;
    if (!empty($_SESSION['uid'])) {
        $user = user_by_id((int) $_SESSION['uid']);
        if (!$user) unset($_SESSION['uid']);
    }
    return $user;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('info', 'Please sign in first.');
        redirect('login.php?next=' . urlencode(basename($_SERVER['SCRIPT_NAME']) . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING'])));
    }
    return $u;
}

function login_user(int $id): void
{
    session_boot();
    session_regenerate_id(true);           // new session id after login (prevents session fixation)
    $_SESSION['uid'] = $id;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    db()->prepare('UPDATE users SET last_login = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), $id]);
}

function logout_user(): void
{
    session_boot();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ---------- users ---------- */

function user_by_id(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$id]);
    return user_hydrate($st->fetch() ?: null);
}

function user_by_username(string $username): ?array
{
    $st = db()->prepare('SELECT * FROM users WHERE username = ?');
    $st->execute([mb_strtolower($username)]);
    return user_hydrate($st->fetch() ?: null);
}

function user_by_login(string $login): ?array
{
    $login = mb_strtolower(trim($login));
    $st = db()->prepare('SELECT * FROM users WHERE username = ? OR email = ?');
    $st->execute([$login, $login]);
    return user_hydrate($st->fetch() ?: null);
}

function user_hydrate(?array $u): ?array
{
    if (!$u) return null;
    $u['favourites'] = j($u['favourites']);
    $st = db()->prepare('SELECT iso FROM user_countries WHERE user_id = ?');
    $st->execute([$u['id']]);
    $u['countries'] = $st->fetchAll(PDO::FETCH_COLUMN);
    return $u;
}

function avatar_url(?array $u): string
{
    return ($u && $u['avatar']) ? 'uploads/avatars/' . rawurlencode($u['avatar']) : '';
}

/** Two-letter initials for users without a photo. */
function initials(array $u): string
{
    $parts = preg_split('~\s+~u', trim($u['display_name'])) ?: [$u['username']];
    $s = mb_substr($parts[0], 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '');
    return mb_strtoupper($s);
}

/** All countries of the world, ISO numeric => name (same codes as the world map). */
function world_countries(): array
{
    static $c = null;
    return $c ??= json_decode(file_get_contents(APP_DIR . '/data/countries.json'), true);
}

/* ---------- validation ---------- */

function validate_username(string $u, ?int $exceptId = null): ?string
{
    if (!preg_match('~^[a-z0-9_.]{3,24}$~', $u)) return 'Use 3–24 characters: lowercase letters, numbers, dots or underscores.';
    if (in_array($u, ['admin', 'root', 'wanderatlas', 'lunaria', 'support', 'login', 'register', 'account', 'profile'], true)) return 'That username is reserved.';
    $st = db()->prepare('SELECT id FROM users WHERE username = ?');
    $st->execute([$u]);
    $id = $st->fetchColumn();
    return ($id && (int) $id !== $exceptId) ? 'That username is already taken.' : null;
}

function validate_email(string $e, ?int $exceptId = null): ?string
{
    if (!filter_var($e, FILTER_VALIDATE_EMAIL) || mb_strlen($e) > 190) return 'Please enter a valid email address.';
    $st = db()->prepare('SELECT id FROM users WHERE email = ?');
    $st->execute([$e]);
    $id = $st->fetchColumn();
    return ($id && (int) $id !== $exceptId) ? 'An account with this email already exists.' : null;
}

function validate_password(string $p): ?string
{
    if (strlen($p) < 8) return 'Use at least 8 characters.';
    if (strlen($p) > 72) return 'Use at most 72 characters.';
    if (!preg_match('~[A-Za-z]~', $p) || !preg_match('~[0-9]~', $p)) return 'Mix letters and at least one number.';
    return null;
}

/* ---------- login throttling ---------- */

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function login_blocked(string $login): bool
{
    $since = time() - LOGIN_WINDOW;
    db()->prepare('DELETE FROM login_attempts WHERE created_at < ?')->execute([$since]);
    $st = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ident = ? AND created_at >= ?');
    foreach ([mb_strtolower(trim($login)), 'ip:' . client_ip()] as $ident) {
        $st->execute([$ident, $since]);
        $limit = str_starts_with($ident, 'ip:') ? LOGIN_MAX_ATTEMPTS * 4 : LOGIN_MAX_ATTEMPTS;   // an IP may try a few accounts
        if ((int) $st->fetchColumn() >= $limit) return true;
    }
    return false;
}

function login_failed(string $login): void
{
    $st = db()->prepare('INSERT INTO login_attempts (ident, created_at) VALUES (?, ?)');
    $st->execute([mb_strtolower(trim($login)), time()]);
    $st->execute(['ip:' . client_ip(), time()]);
}

function login_clear(string $login): void
{
    db()->prepare('DELETE FROM login_attempts WHERE ident = ?')->execute([mb_strtolower(trim($login))]);
}

/* ---------- avatars ---------- */

/**
 * Validate an uploaded image and save it as a square 400×400 WebP.
 * The original file is never stored: it is decoded and re-encoded, which also strips metadata.
 * Returns [fileName, null] on success or [null, errorMessage].
 */
function avatar_save(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'The upload failed. Please try a smaller image.'];
    if ($file['size'] > AVATAR_MAX_BYTES) return [null, 'Please choose an image under 5 MB.'];
    if (!is_uploaded_file($file['tmp_name'])) return [null, 'Invalid upload.'];

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $loaders = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'];
    if (!isset($loaders[$mime])) return [null, 'Please upload a JPG, PNG or WebP image.'];
    $info = @getimagesize($file['tmp_name']);
    if (!$info || $info[0] < 64 || $info[1] < 64 || $info[0] * $info[1] > 40_000_000) return [null, 'That image is too small or too large.'];

    $src = @$loaders[$mime]($file['tmp_name']);
    if (!$src) return [null, 'That image could not be read.'];
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {           // respect phone camera rotation
        $o = (@exif_read_data($file['tmp_name'])['Orientation'] ?? 1);
        $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($rot) $src = imagerotate($src, $rot, 0);
    }
    $w = imagesx($src); $h = imagesy($src); $side = min($w, $h);
    $dst = imagecreatetruecolor(AVATAR_SIZE, AVATAR_SIZE);
    imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), AVATAR_SIZE, AVATAR_SIZE, $side, $side);

    $dir = ROOT_DIR . '/public/uploads/avatars';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.webp';
    $ok = imagewebp($dst, $dir . '/' . $name, 82);
    imagedestroy($src); imagedestroy($dst);
    return $ok ? [$name, null] : [null, 'The image could not be saved.'];
}

function avatar_delete(?string $name): void
{
    if ($name && preg_match('~^[a-f0-9]{24}\.webp$~', $name)) {
        @unlink(ROOT_DIR . '/public/uploads/avatars/' . $name);
    }
}
