<?php
/**
 * Small reusable buttons. Each is a real <form> posting to api.php (works without JavaScript);
 * social.js upgrades them to instant, in-place updates.
 */

/** Like button for a story. */
function btn_like(array $story, ?array $me): void
{
    $liked = story_liked_by($me ? (int) $me['id'] : null, (int) $story['id']);
    $n = (int) $story['likes']; ?>
    <form method="post" action="api.php" data-api="like" class="act">
      <?= csrf_field() ?><input type="hidden" name="action" value="like"><input type="hidden" name="story" value="<?= (int) $story['id'] ?>">
      <input type="hidden" name="back" value="story.php?id=<?= (int) $story['id'] ?>">
      <button type="submit" class="act__btn<?= $liked ? ' is-on' : '' ?>" aria-pressed="<?= $liked ? 'true' : 'false' ?>" data-cursor="<?= $liked ? 'Unlike' : 'Like' ?>">
        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.5-9.2C1.2 8.6 3 5 6.5 5c2 0 3.5 1.2 5.5 3.2C14 6.2 15.5 5 17.5 5 21 5 22.8 8.6 21.5 11.8 19.5 16.4 12 21 12 21z"/></svg>
        <span class="act__label"><b data-count><?= $n ?></b> <span data-noun><?= $n === 1 ? 'like' : 'likes' ?></span></span>
      </button>
    </form>
<?php }

/** Bookmark button for a story or an atlas city. */
function btn_save(string $kind, string $ref, ?array $me, string $back, bool $compact = false): void
{
    $saved = is_saved($me ? (int) $me['id'] : null, $kind, $ref); ?>
    <form method="post" action="api.php" data-api="save" class="act">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="kind" value="<?= e($kind) ?>"><input type="hidden" name="ref" value="<?= e($ref) ?>">
      <input type="hidden" name="back" value="<?= e($back) ?>">
      <button type="submit" class="act__btn<?= $saved ? ' is-on' : '' ?><?= $compact ? ' act__btn--compact' : '' ?>" aria-pressed="<?= $saved ? 'true' : 'false' ?>" data-cursor="<?= $saved ? 'Unsave' : 'Save' ?>">
        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4.5L5 21V4a1 1 0 0 1 1-1z"/></svg>
        <span class="act__label" data-state><?= $saved ? 'Saved' : 'Save' ?></span>
      </button>
    </form>
<?php }

/** Follow button for a traveller (not shown on your own profile). */
function btn_follow(array $user, ?array $me, string $back): void
{
    if ($me && (int) $me['id'] === (int) $user['id']) return;
    $on = is_following($me ? (int) $me['id'] : null, (int) $user['id']); ?>
    <form method="post" action="api.php" data-api="follow" class="act">
      <?= csrf_field() ?><input type="hidden" name="action" value="follow"><input type="hidden" name="user" value="<?= (int) $user['id'] ?>">
      <input type="hidden" name="back" value="<?= e($back) ?>">
      <button type="submit" class="btn<?= $on ? '' : ' btn--solid' ?> act__follow<?= $on ? ' is-on' : '' ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>" data-cursor="<?= $on ? 'Unfollow' : 'Follow' ?>">
        <span data-state><?= $on ? 'Following' : 'Follow' ?></span>
      </button>
    </form>
<?php }
