<?php /** @var array $c comment row  @var ?array $me  @var int $storyOwner */
$mine = $me && ((int) $me['id'] === (int) $c['user_id'] || (int) $me['id'] === (int) $storyOwner); ?>
<li class="cm" id="comment-<?= (int) $c['id'] ?>">
  <a class="cm__av" href="profile.php?u=<?= e(urlencode($c['username'])) ?>" tabindex="-1" aria-hidden="true"><span class="avatar avatar--sm"><?php if ($c['avatar']): ?><img src="<?= e(avatar_url($c)) ?>" alt=""><?php else: ?><?= e(initials($c)) ?><?php endif ?></span></a>
  <div class="cm__main">
    <p class="cm__head"><a href="profile.php?u=<?= e(urlencode($c['username'])) ?>"><b><?= e($c['display_name']) ?></b></a>
      <?php if ((int) $c['user_id'] === (int) $storyOwner): ?><i class="tag">Author</i><?php endif ?>
      <time datetime="<?= e($c['created_at']) ?>"><?= e(time_ago($c['created_at'])) ?></time></p>
    <p class="cm__body"><?= nl2br(e($c['body']), false) ?></p>
  </div>
  <?php if ($mine): ?>
  <form method="post" action="api.php" class="cm__del" data-api="uncomment">
    <?= csrf_field() ?><input type="hidden" name="action" value="uncomment"><input type="hidden" name="comment" value="<?= (int) $c['id'] ?>">
    <input type="hidden" name="back" value="story.php?id=<?= (int) $c['story_id'] ?>#comments">
    <button type="submit" aria-label="Delete comment" title="Delete comment">&times;</button>
  </form>
  <?php endif ?>
</li>
