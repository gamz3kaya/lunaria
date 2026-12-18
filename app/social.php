<?php
declare(strict_types=1);

/* ---------------------------------------------------------------
   Social features: likes, comments, follows, saves.
   Every function takes the acting user id explicitly; permission
   checks live here so no page can forget them.
   --------------------------------------------------------------- */

const COMMENT_MAX_LEN = 1000;
const COMMENT_RATE_PER_MINUTE = 6;

/* ---------- likes ---------- */

/** Toggle a like. Returns [liked(bool), count]. Only published stories can be liked. */
function like_toggle(int $uid, int $storyId): array
{
    $st = db()->prepare("SELECT 1 FROM stories WHERE id = ? AND status = 'published'");
    $st->execute([$storyId]);
    if (!$st->fetchColumn()) throw new RuntimeException('Story not found');

    $has = db()->prepare('SELECT 1 FROM story_likes WHERE user_id = ? AND story_id = ?');
    $has->execute([$uid, $storyId]);
    if ($has->fetchColumn()) {
        db()->prepare('DELETE FROM story_likes WHERE user_id = ? AND story_id = ?')->execute([$uid, $storyId]);
        $liked = false;
    } else {
        db()->prepare('INSERT INTO story_likes (user_id, story_id, created_at) VALUES (?, ?, ?)')->execute([$uid, $storyId, date('Y-m-d H:i:s')]);
        $liked = true;
    }
    return [$liked, like_count($storyId)];
}

function like_count(int $storyId): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM story_likes WHERE story_id = ?');
    $st->execute([$storyId]);
    return (int) $st->fetchColumn();
}

function story_liked_by(?int $uid, int $storyId): bool
{
    if (!$uid) return false;
    $st = db()->prepare('SELECT 1 FROM story_likes WHERE user_id = ? AND story_id = ?');
    $st->execute([$uid, $storyId]);
    return (bool) $st->fetchColumn();
}

/* ---------- comments ---------- */

function comments_list(int $storyId): array
{
    $st = db()->prepare('SELECT c.*, u.username, u.display_name, u.avatar FROM comments c JOIN users u ON u.id = c.user_id
                         WHERE c.story_id = ? ORDER BY c.created_at, c.id');
    $st->execute([$storyId]);
    return $st->fetchAll();
}

function comment_count(int $storyId): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM comments WHERE story_id = ?');
    $st->execute([$storyId]);
    return (int) $st->fetchColumn();
}

/** Add a comment. Returns [commentId|null, errorMessage|null]. */
function comment_add(int $uid, int $storyId, string $body): array
{
    $body = trim(str_replace("\r", '', $body));
    $body = preg_replace("~\n{3,}~", "\n\n", $body);
    if ($body === '') return [null, 'Write something first.'];
    if (mb_strlen($body) > COMMENT_MAX_LEN) return [null, 'Please keep comments under ' . COMMENT_MAX_LEN . ' characters.'];

    $st = db()->prepare("SELECT 1 FROM stories WHERE id = ? AND status = 'published'");
    $st->execute([$storyId]);
    if (!$st->fetchColumn()) return [null, 'This story is not available.'];

    $since = date('Y-m-d H:i:s', time() - 60);
    $rate = db()->prepare('SELECT COUNT(*) FROM comments WHERE user_id = ? AND created_at >= ?');
    $rate->execute([$uid, $since]);
    if ((int) $rate->fetchColumn() >= COMMENT_RATE_PER_MINUTE) return [null, 'Slow down a little — please wait a minute before commenting again.'];

    $dup = db()->prepare('SELECT 1 FROM comments WHERE user_id = ? AND story_id = ? AND body = ? AND created_at >= ?');
    $dup->execute([$uid, $storyId, $body, date('Y-m-d H:i:s', time() - 300)]);
    if ($dup->fetchColumn()) return [null, 'You already posted that comment.'];

    db()->prepare('INSERT INTO comments (story_id, user_id, body, created_at) VALUES (?, ?, ?, ?)')->execute([$storyId, $uid, $body, date('Y-m-d H:i:s')]);
    return [(int) db()->lastInsertId(), null];
}

/** A comment can be deleted by its author or by the owner of the story. */
function comment_delete(int $uid, int $commentId): bool
{
    $st = db()->prepare('SELECT c.user_id, s.user_id AS story_owner FROM comments c JOIN stories s ON s.id = c.story_id WHERE c.id = ?');
    $st->execute([$commentId]);
    $r = $st->fetch();
    if (!$r || ((int) $r['user_id'] !== $uid && (int) $r['story_owner'] !== $uid)) return false;
    db()->prepare('DELETE FROM comments WHERE id = ?')->execute([$commentId]);
    return true;
}

/* ---------- photographs (archive and city pages): likes and comments ---------- */

/** The two photo tables are new; create them on first use so an already installed site needs no re-install. */
function ensure_photo_tables(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db()->query('SELECT 1 FROM photo_comments LIMIT 1');
        db()->query('SELECT 1 FROM photo_likes LIMIT 1');
    } catch (PDOException $e) {
        db_install();   // runs the CREATE TABLE IF NOT EXISTS statements of database/schema.sql
    }
}

function photo_valid(string $id): bool
{
    if (!preg_match('~^[a-z0-9_-]{1,64}/[a-z0-9_-]{1,64}/[a-z0-9_.-]{1,100}$~', $id)) return false;
    $st = db()->prepare('SELECT 1 FROM photos WHERE id = ?');
    $st->execute([$id]);
    return (bool) $st->fetchColumn();
}

/** Likes, whether $me liked it, and the comments of one photograph. */
function photo_social(string $id, ?array $me): array
{
    ensure_photo_tables();
    $n = db()->prepare('SELECT COUNT(*) FROM photo_likes WHERE photo_id = ?');
    $n->execute([$id]);
    $liked = false;
    if ($me) {
        $h = db()->prepare('SELECT 1 FROM photo_likes WHERE user_id = ? AND photo_id = ?');
        $h->execute([(int) $me['id'], $id]);
        $liked = (bool) $h->fetchColumn();
    }
    $st = db()->prepare('SELECT c.id, c.user_id, c.body, c.created_at, u.username, u.display_name, u.avatar FROM photo_comments c
                         JOIN users u ON u.id = c.user_id WHERE c.photo_id = ? ORDER BY c.created_at, c.id LIMIT 200');
    $st->execute([$id]);
    $comments = [];
    foreach ($st->fetchAll() as $c) {
        $comments[] = [
            'id' => (int) $c['id'], 'username' => $c['username'], 'name' => $c['display_name'],
            'avatar' => avatar_url($c), 'initials' => initials($c), 'body' => $c['body'],
            'time' => time_ago($c['created_at']), 'mine' => $me && (int) $c['user_id'] === (int) $me['id'],
        ];
    }
    return ['id' => $id, 'likes' => (int) $n->fetchColumn(), 'liked' => $liked, 'comments' => $comments];
}

/** Toggle a like on a photograph. Returns [liked(bool), count]. */
function photo_like_toggle(int $uid, string $id): array
{
    ensure_photo_tables();
    if (!photo_valid($id)) throw new RuntimeException('Photograph not found');
    $has = db()->prepare('SELECT 1 FROM photo_likes WHERE user_id = ? AND photo_id = ?');
    $has->execute([$uid, $id]);
    if ($has->fetchColumn()) {
        db()->prepare('DELETE FROM photo_likes WHERE user_id = ? AND photo_id = ?')->execute([$uid, $id]);
        $liked = false;
    } else {
        db()->prepare('INSERT INTO photo_likes (user_id, photo_id, created_at) VALUES (?, ?, ?)')->execute([$uid, $id, date('Y-m-d H:i:s')]);
        $liked = true;
    }
    $n = db()->prepare('SELECT COUNT(*) FROM photo_likes WHERE photo_id = ?');
    $n->execute([$id]);
    return [$liked, (int) $n->fetchColumn()];
}

/** Add a comment to a photograph. Returns [commentId|null, errorMessage|null]. */
function photo_comment_add(int $uid, string $id, string $body): array
{
    ensure_photo_tables();
    $body = trim(str_replace("\r", '', $body));
    $body = preg_replace("~\n{3,}~", "\n\n", $body);
    if ($body === '') return [null, 'Write something first.'];
    if (mb_strlen($body) > COMMENT_MAX_LEN) return [null, 'Please keep comments under ' . COMMENT_MAX_LEN . ' characters.'];
    if (!photo_valid($id)) return [null, 'This photograph is not available.'];

    $rate = db()->prepare('SELECT COUNT(*) FROM photo_comments WHERE user_id = ? AND created_at >= ?');
    $rate->execute([$uid, date('Y-m-d H:i:s', time() - 60)]);
    if ((int) $rate->fetchColumn() >= COMMENT_RATE_PER_MINUTE) return [null, 'Slow down a little — please wait a minute before commenting again.'];

    $dup = db()->prepare('SELECT 1 FROM photo_comments WHERE user_id = ? AND photo_id = ? AND body = ? AND created_at >= ?');
    $dup->execute([$uid, $id, $body, date('Y-m-d H:i:s', time() - 300)]);
    if ($dup->fetchColumn()) return [null, 'You already posted that comment.'];

    db()->prepare('INSERT INTO photo_comments (photo_id, user_id, body, created_at) VALUES (?, ?, ?, ?)')->execute([$id, $uid, $body, date('Y-m-d H:i:s')]);
    return [(int) db()->lastInsertId(), null];
}

/** Only the author of a photo comment can delete it. */
function photo_comment_delete(int $uid, int $commentId): bool
{
    ensure_photo_tables();
    $st = db()->prepare('SELECT user_id FROM photo_comments WHERE id = ?');
    $st->execute([$commentId]);
    $owner = $st->fetchColumn();
    if ($owner === false || (int) $owner !== $uid) return false;
    db()->prepare('DELETE FROM photo_comments WHERE id = ?')->execute([$commentId]);
    return true;
}

/** "5 min ago", "yesterday", or a date. */
function time_ago(string $ts): string
{
    $d = time() - strtotime($ts);
    if ($d < 60) return 'just now';
    if ($d < 3600) return intdiv($d, 60) . ' min ago';
    if ($d < 86400) return intdiv($d, 3600) . ' h ago';
    if ($d < 172800) return 'yesterday';
    if ($d < 2592000) return intdiv($d, 86400) . ' days ago';
    return date('j M Y', strtotime($ts));
}

/* ---------- follows ---------- */

/** Toggle following. Returns [following(bool), followerCount]. You cannot follow yourself. */
function follow_toggle(int $uid, int $targetId): array
{
    if ($uid === $targetId) throw new RuntimeException('You cannot follow yourself');
    $st = db()->prepare('SELECT 1 FROM users WHERE id = ?');
    $st->execute([$targetId]);
    if (!$st->fetchColumn()) throw new RuntimeException('User not found');

    if (is_following($uid, $targetId)) {
        db()->prepare('DELETE FROM follows WHERE follower_id = ? AND followed_id = ?')->execute([$uid, $targetId]);
        $now = false;
    } else {
        db()->prepare('INSERT INTO follows (follower_id, followed_id, created_at) VALUES (?, ?, ?)')->execute([$uid, $targetId, date('Y-m-d H:i:s')]);
        $now = true;
    }
    return [$now, follow_counts($targetId)['followers']];
}

function is_following(?int $uid, int $targetId): bool
{
    if (!$uid) return false;
    $st = db()->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND followed_id = ?');
    $st->execute([$uid, $targetId]);
    return (bool) $st->fetchColumn();
}

function follow_counts(int $uid): array
{
    $a = db()->prepare('SELECT COUNT(*) FROM follows WHERE followed_id = ?');
    $a->execute([$uid]);
    $b = db()->prepare('SELECT COUNT(*) FROM follows WHERE follower_id = ?');
    $b->execute([$uid]);
    return ['followers' => (int) $a->fetchColumn(), 'following' => (int) $b->fetchColumn()];
}

/** People who follow $uid ('followers') or whom $uid follows ('following'). */
function follow_list(int $uid, string $which): array
{
    $sql = $which === 'followers'
        ? 'SELECT u.id, u.username, u.display_name, u.avatar, u.bio FROM follows f JOIN users u ON u.id = f.follower_id WHERE f.followed_id = ? ORDER BY f.created_at DESC'
        : 'SELECT u.id, u.username, u.display_name, u.avatar, u.bio FROM follows f JOIN users u ON u.id = f.followed_id WHERE f.follower_id = ? ORDER BY f.created_at DESC';
    $st = db()->prepare($sql . ' LIMIT 200');
    $st->execute([$uid]);
    return $st->fetchAll();
}

function following_ids(int $uid): array
{
    $st = db()->prepare('SELECT followed_id FROM follows WHERE follower_id = ?');
    $st->execute([$uid]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/* ---------- saves (stories and atlas cities) ---------- */

/** Toggle a bookmark. $kind is 'story' or 'city'. Returns [saved(bool)]. */
function save_toggle(int $uid, string $kind, string $ref): array
{
    if ($kind === 'story') {
        $st = db()->prepare("SELECT 1 FROM stories WHERE id = ? AND status = 'published'");
        $st->execute([(int) $ref]);
        if (!$st->fetchColumn()) throw new RuntimeException('Story not found');
        $ref = (string) (int) $ref;
    } elseif ($kind === 'city') {
        if (!atlas_city($ref)) throw new RuntimeException('City not found');
    } else {
        throw new RuntimeException('Unknown item');
    }
    if (is_saved($uid, $kind, $ref)) {
        db()->prepare('DELETE FROM saves WHERE user_id = ? AND kind = ? AND ref = ?')->execute([$uid, $kind, $ref]);
        return [false];
    }
    db()->prepare('INSERT INTO saves (user_id, kind, ref, created_at) VALUES (?, ?, ?, ?)')->execute([$uid, $kind, $ref, date('Y-m-d H:i:s')]);
    return [true];
}

function is_saved(?int $uid, string $kind, string $ref): bool
{
    if (!$uid) return false;
    $st = db()->prepare('SELECT 1 FROM saves WHERE user_id = ? AND kind = ? AND ref = ?');
    $st->execute([$uid, $kind, $ref]);
    return (bool) $st->fetchColumn();
}

/** Saved items, newest first: ['stories' => [...], 'cities' => [...]] */
function saves_for(int $uid): array
{
    $st = db()->prepare('SELECT kind, ref FROM saves WHERE user_id = ? ORDER BY created_at DESC');
    $st->execute([$uid]);
    $stories = [];
    $cities = [];
    foreach ($st->fetchAll() as $r) {
        if ($r['kind'] === 'story') {
            $s = story_get((int) $r['ref']);
            if ($s && $s['status'] === 'published') $stories[] = $s;
        } elseif ($c = atlas_city($r['ref'])) {
            $cities[] = $c;
        }
    }
    return ['stories' => $stories, 'cities' => $cities];
}

/**
 * Delete an account and everything that belongs to it (stories with their photos, comments,
 * likes, follows, saves, avatar). Done explicitly so it behaves the same on SQLite and MySQL.
 */
function user_delete(array $user): void
{
    $id = (int) $user['id'];
    foreach (stories_list(['user_id' => $id, 'with_drafts_of' => $id], 100000) as $s) story_delete((int) $s['id']);
    avatar_delete($user['avatar']);
    $pdo = db();
    ensure_photo_tables();
    foreach ([['photo_comments', 'user_id'], ['photo_likes', 'user_id'], ['comments', 'user_id'], ['story_likes', 'user_id'], ['saves', 'user_id'], ['user_countries', 'user_id'], ['follows', 'follower_id'], ['follows', 'followed_id']] as [$t, $col]) {
        $pdo->prepare("DELETE FROM $t WHERE $col = ?")->execute([$id]);
    }
    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
}
