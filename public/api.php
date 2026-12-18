<?php
require __DIR__ . '/../app/bootstrap.php';

/*
 * One endpoint for every social action. POST only, CSRF-protected, login required.
 * With JavaScript (fetch, "Accept: application/json") it answers JSON; plain HTML forms
 * get a redirect back to the page they came from, so everything also works without JS.
 */
$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function respond(bool $ok, array $data, bool $json, string $back, int $status = 200): never
{
    if ($json) {
        http_response_code($ok ? $status : max($status, 400));
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['ok' => $ok] + $data, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!empty($data['message'])) flash($ok ? 'ok' : 'error', $data['message']);
    redirect($back);
}

/* Public read: likes + comments of one photograph (anyone can read; the token is only sent to signed-in users). */
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'photo_info') {
    session_boot();
    $viewer = current_user();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $pid = (string) ($_GET['id'] ?? '');
    if (!photo_valid($pid)) { http_response_code(404); exit(json_encode(['ok' => false, 'message' => 'Photograph not found'])); }
    echo json_encode(['ok' => true, 'loggedIn' => (bool) $viewer, 'csrf' => $viewer ? csrf_token() : null] + photo_social($pid, $viewer), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');

session_boot();
// where to go back to in the no-JS case (own pages only)
$back = safe_next(basename(parse_url((string) ($_POST['back'] ?? ''), PHP_URL_PATH) ?: '') .
    (($q = parse_url((string) ($_POST['back'] ?? ''), PHP_URL_QUERY)) ? '?' . $q : '') .
    (($h = parse_url((string) ($_POST['back'] ?? ''), PHP_URL_FRAGMENT)) ? '#' . $h : ''), 'index.php');

$sent = (string) ($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
    respond(false, ['error' => 'expired', 'message' => 'Your session expired. Please reload the page and try again.'], $wantsJson, $back, 400);
}

$me = current_user();
if (!$me) {
    respond(false, ['error' => 'login', 'login' => 'login.php?next=' . urlencode($back), 'message' => 'Please sign in first.'], $wantsJson, 'login.php?next=' . urlencode($back), 401);
}
$uid = (int) $me['id'];
$action = (string) ($_POST['action'] ?? '');

try {
    switch ($action) {
        case 'like':
            [$liked, $n] = like_toggle($uid, (int) ($_POST['story'] ?? 0));
            respond(true, ['liked' => $liked, 'count' => $n], $wantsJson, $back);

        case 'save':
            [$saved] = save_toggle($uid, (string) ($_POST['kind'] ?? ''), (string) ($_POST['ref'] ?? ''));
            respond(true, ['saved' => $saved, 'message' => $saved ? 'Saved to your list.' : 'Removed from your saved items.'], $wantsJson, $back);

        case 'follow':
            [$following, $n] = follow_toggle($uid, (int) ($_POST['user'] ?? 0));
            respond(true, ['following' => $following, 'followers' => $n, 'message' => $following ? 'You are now following this traveller.' : 'You unfollowed this traveller.'], $wantsJson, $back);

        case 'comment':
            $sid = (int) ($_POST['story'] ?? 0);
            [$id, $err] = comment_add($uid, $sid, (string) ($_POST['body'] ?? ''));
            if ($err) respond(false, ['error' => 'invalid', 'message' => $err], $wantsJson, $back, 422);
            $html = '';
            if ($wantsJson) { ob_start(); view('stories/comment', ['c' => array_values(array_filter(comments_list($sid), fn($c) => (int) $c['id'] === $id))[0], 'me' => $me, 'storyOwner' => story_get($sid)['user_id']]); $html = ob_get_clean(); }
            respond(true, ['html' => $html, 'count' => comment_count($sid), 'message' => 'Comment posted.'], $wantsJson, $back . (str_contains($back, '#') ? '' : '#comments'), 201);

        case 'uncomment':
            $ok = comment_delete($uid, (int) ($_POST['comment'] ?? 0));
            respond($ok, ['message' => $ok ? 'Comment deleted.' : 'You cannot delete this comment.'], $wantsJson, $back, $ok ? 200 : 403);

        case 'photo_like':
            [$liked, $n] = photo_like_toggle($uid, (string) ($_POST['photo'] ?? ''));
            respond(true, ['liked' => $liked, 'count' => $n], $wantsJson, $back);

        case 'photo_comment':
            $pid = (string) ($_POST['photo'] ?? '');
            [$id, $err] = photo_comment_add($uid, $pid, (string) ($_POST['body'] ?? ''));
            if ($err) respond(false, ['error' => 'invalid', 'message' => $err], $wantsJson, $back, 422);
            respond(true, ['message' => 'Comment posted.'] + photo_social($pid, $me), $wantsJson, $back, 201);

        case 'photo_uncomment':
            $ok = photo_comment_delete($uid, (int) ($_POST['comment'] ?? 0));
            respond($ok, ['message' => $ok ? 'Comment deleted.' : 'You cannot delete this comment.'], $wantsJson, $back, $ok ? 200 : 403);

        default:
            respond(false, ['message' => 'Unknown action.'], $wantsJson, $back, 400);
    }
} catch (RuntimeException $e) {
    respond(false, ['message' => $e->getMessage()], $wantsJson, $back, 404);
}
