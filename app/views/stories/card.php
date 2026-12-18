<?php /** @var array $s  story   @var string $size  card size class (lg, tall, wide or '') */ ?>
<a class="scard<?= !empty($size) ? ' scard--' . e($size) : '' ?>" href="<?= e(story_url($s)) ?>" data-label="<?= e($s['title']) ?>" data-cursor="Read">
  <figure class="scard__img" style="background:<?= e($s['cover']['color'] ?? '#1b1b21') ?>">
    <?php if ($s['cover']): ?><img src="<?= e(story_cover_url($s, !empty($size) && $size !== 'tall' ? 2000 : 640)) ?>" loading="lazy" alt=""><?php endif ?>
    <?php if ($s['status'] !== 'published'): ?><span class="scard__draft">Draft</span><?php endif ?>
  </figure>
  <div class="scard__body">
    <p class="scard__where"><?= e(implode(' · ', array_filter([$s['city'], $s['country_name']]))) ?><?= story_dates($s) ? ' · ' . e(story_dates($s)) : '' ?></p>
    <h3 class="scard__title"><?= e($s['title']) ?></h3>
    <?php if (!empty($s['subtitle']) && !empty($size)): ?><p class="scard__sub"><?= e($s['subtitle']) ?></p><?php endif ?>
    <p class="scard__by">
      <span class="avatar avatar--sm"><?php if ($s['avatar']): ?><img src="<?= e(avatar_url($s)) ?>" alt=""><?php else: ?><?= e(initials($s)) ?><?php endif ?></span>
      <?= e($s['display_name']) ?><i>·</i><?= (int) $s['photo_count'] ?> photos<?php if (!empty($s['likes']) || !empty($s['comments'])): ?><i>·</i>♥ <?= (int) $s['likes'] ?><i>·</i>💬 <?= (int) $s['comments'] ?><?php endif ?>
    </p>
  </div>
</a>
