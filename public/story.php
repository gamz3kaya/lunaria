<?php
require __DIR__ . '/../app/bootstrap.php';

$id    = (int) ($_GET['id'] ?? 0);
$story = $id > 0 ? story_get($id) : null;
$me    = current_user();
$isOwner = $story && $me && (int) $me['id'] === (int) $story['user_id'];
if (!$story || ($story['status'] !== 'published' && !$isOwner)) not_found('story');

$blocks = story_blocks($story['body']);
$photos = $story['photos'];
$cover  = $story['cover'];
$rest   = array_values(array_filter($photos, fn($p) => !$cover || (int) $p['id'] !== (int) $cover['id']));
$sid    = (int) $story['id'];
$atlasCity = $story['city_slug'] ? atlas_city($story['city_slug']) : null;
$more   = stories_list(['user_id' => $story['user_id'], 'exclude' => $sid], 3);
$others = stories_list(['exclude' => $sid], 3);
$comments = comments_list($sid);

/* place photos between paragraphs: after every 2nd block, alternating a wide photo and a pair */
$flow = [];
$pi = 0;
$paras = 0;
$slots = 0;
foreach ($blocks as $i => $b) {
    $flow[] = ['html', $b];
    if (!str_starts_with($b, '<p')) continue;            // never put a photo straight after a subheading
    $paras++;
    $nextIsHeading = isset($blocks[$i + 1]) && str_starts_with($blocks[$i + 1], '<h2');
    if (($paras % 2 === 0 || $nextIsHeading) && $pi < count($rest)) {
        $pair = ($slots % 2 === 1 && $pi + 1 < count($rest));
        $flow[] = ['photos', array_slice($rest, $pi, $pair ? 2 : 1)];
        $pi += $pair ? 2 : 1;
        $slots++;
    }
}
$leftover = array_slice($rest, $pi);

/* items for the lightbox (all photos in reading order) */
$lb = array_map(fn($p) => ['src' => story_photo_url($sid, $p['file'], 2000), 'thumb' => story_photo_url($sid, $p['file'], 640), 'caption' => (string) $p['caption']], array_merge($cover ? [$cover] : [], $rest));
$lbIndex = [];
foreach (array_merge($cover ? [$cover] : [], $rest) as $k => $p) $lbIndex[$p['id']] = $k;

$photoFig = function (array $p, string $cls = '') use ($sid, $lbIndex) { ?>
  <figure class="st-ph <?= e($cls) ?>" data-reveal>
    <a href="<?= e(story_photo_url($sid, $p['file'], 2000)) ?>" data-lb="<?= (int) $lbIndex[$p['id']] ?>" data-cursor="View" style="background:<?= e($p['color']) ?>;aspect-ratio:<?= (int) $p['width'] ?>/<?= (int) $p['height'] ?>">
      <img src="<?= e(story_photo_url($sid, $p['file'], 2000)) ?>" loading="lazy" alt="<?= e((string) $p['caption']) ?>">
    </a>
    <?php if ($p['caption']): ?><figcaption><?= e($p['caption']) ?></figcaption><?php endif ?>
  </figure>
<?php };

view('layout/head', [
    'title' => $story['title'] . ' — a travel story by ' . $story['display_name'] . ' · Lunaria',
    'desc'  => $story['subtitle'] ?: mb_substr(preg_replace('~\s+~', ' ', $story['body']), 0, 160),
    'page'  => 'story',
    'ogImageRaw' => $cover ? story_cover_url($story, 2000) : null,
    'noindex' => $story['status'] !== 'published',
    'ogType'  => 'article',
    'jsonld'  => ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $story['title'], 'description' => (string) $story['subtitle'],
                  'author' => ['@type' => 'Person', 'name' => $story['display_name']], 'datePublished' => str_replace(' ', 'T', (string) $story['published_at']),
                  'image' => $cover ? [base_url() . '/' . story_cover_url($story, 2000)] : []],
]);
?>
<main id="top" class="st">
  <section class="st-hero">
    <?php if ($cover): ?><div class="st-hero__img"><img src="<?= e(story_cover_url($story, 2000)) ?>" alt="" data-hero-img></div><?php endif ?>
    <div class="cp-hero__shade"></div>
    <nav class="crumbs" aria-label="Breadcrumb"><a href="stories.php">Stories</a><i>/</i><?php if ($story['country_name']): ?><a href="stories.php?country=<?= e($story['country_iso']) ?>"><?= e($story['country_name']) ?></a><i>/</i><?php endif ?><span aria-current="page">Story</span></nav>
    <div class="st-hero__inner">
      <?php if ($story['status'] !== 'published'): ?><p class="st-draft">Draft — only you can see this page</p><?php endif ?>
      <p class="eyebrow"><?= e(implode(' · ', array_filter([$story['city'], $story['country_name'], story_dates($story)]))) ?></p>
      <h1 class="st-title" data-split><?= e($story['title']) ?></h1>
      <?php if ($story['subtitle']): ?><p class="st-sub"><?= e($story['subtitle']) ?></p><?php endif ?>
      <a class="st-author" href="profile.php?u=<?= e(urlencode($story['username'])) ?>" data-label="<?= e($story['display_name']) ?>">
        <span class="avatar avatar--sm"><?php if ($story['avatar']): ?><img src="<?= e(avatar_url($story)) ?>" alt=""><?php else: ?><?= e(initials($story)) ?><?php endif ?></span>
        <span><b><?= e($story['display_name']) ?></b><small><?= reading_time($story['body']) ?> min read · <?= count($photos) ?> photos<?= $story['published_at'] ? ' · ' . e(date('j M Y', strtotime($story['published_at']))) : '' ?></small></span>
      </a>
    </div>
  </section>

  <?php if ($isOwner): ?>
  <div class="st-owner">
    <span>This is your story.</span>
    <a class="btn btn--small" href="story_edit.php?id=<?= $sid ?>">Edit story</a>
  </div>
  <?php endif ?>
  <?php foreach (flashes() as [$type, $msg]): ?><p class="alert alert--<?= e($type) ?> st-alert" role="status"><?= e($msg) ?></p><?php endforeach ?>

  <article class="st-body">
    <?php foreach ($flow as [$type, $val]): ?>
      <?php if ($type === 'html'): ?>
        <?= $val /* already escaped by story_blocks() */ ?>
      <?php elseif (count($val) === 2): ?>
        <div class="st-pair"><?php $photoFig($val[0]); $photoFig($val[1]); ?></div>
      <?php else: ?>
        <?php $photoFig($val[0], 'st-ph--wide'); ?>
      <?php endif ?>
    <?php endforeach ?>
  </article>

  <?php if ($leftover): ?>
  <section class="st-gal">
    <p class="eyebrow">More from the camera roll</p>
    <div class="st-gal__grid"><?php foreach ($leftover as $p) $photoFig($p); ?></div>
  </section>
  <?php endif ?>

  <?php if ($story['status'] === 'published'): ?>
  <div class="st-actions" id="actions">
    <?php btn_like($story, $me); ?>
    <?php btn_save('story', (string) $sid, $me, 'story.php?id=' . $sid); ?>
    <a class="act__btn act__btn--link" href="#comments"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/></svg><span class="act__label"><b data-comment-count><?= count($comments) ?></b> <span data-comment-noun><?= count($comments) === 1 ? 'comment' : 'comments' ?></span></span></a>
    <button type="button" class="act__btn" id="shareBtn" data-url="<?= e('story.php?id=' . $sid) ?>"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 3v12M7 8l5-5 5 5M5 14v6h14v-6"/></svg><span class="act__label" data-state>Share</span></button>
  </div>
  <?php endif ?>

  <?php if ($story['tips'] || $atlasCity): ?>
  <section class="st-tips">
    <?php if ($story['tips']): ?>
    <div class="st-tips__box" data-reveal>
      <p class="eyebrow">Recommendations</p>
      <h2>If you go</h2>
      <ol><?php foreach ($story['tips'] as $i => $t): ?><li><b><?= sprintf('%02d', $i + 1) ?></b><?= e($t) ?></li><?php endforeach ?></ol>
    </div>
    <?php endif ?>
    <?php if ($atlasCity): ?>
    <a class="st-guide" href="<?= url('city', ['c' => $atlasCity['id']]) ?>" data-label="<?= e($atlasCity['name']) ?>" data-reveal>
      <img src="<?= e(media($atlasCity['cover'], 1280)) ?>" alt="" loading="lazy">
      <span class="eyebrow">City guide</span><b><?= e($atlasCity['name']) ?></b><small>History, landmarks, food and tips &rarr;</small>
    </a>
    <?php endif ?>
  </section>
  <?php endif ?>

  <?php if ($story['status'] === 'published'): ?>
  <section class="st-comments" id="comments">
    <header><p class="eyebrow">Conversation</p><h2><span data-comment-count><?= count($comments) ?></span> <span data-comment-noun><?= count($comments) === 1 ? 'comment' : 'comments' ?></span></h2></header>
    <ul class="cm-list" id="commentList">
      <?php foreach ($comments as $c) view('stories/comment', ['c' => $c, 'me' => $me, 'storyOwner' => $story['user_id']]); ?>
    </ul>
    <p class="cm-empty" id="commentEmpty"<?= $comments ? ' hidden' : '' ?>>No comments yet — be the first to say something.</p>
    <?php if ($me): ?>
    <form method="post" action="api.php" class="cm-form" id="commentForm" data-api="comment">
      <?= csrf_field() ?><input type="hidden" name="action" value="comment"><input type="hidden" name="story" value="<?= $sid ?>"><input type="hidden" name="back" value="story.php?id=<?= $sid ?>#comments">
      <span class="avatar avatar--sm"><?php if ($me['avatar']): ?><img src="<?= e(avatar_url($me)) ?>" alt=""><?php else: ?><?= e(initials($me)) ?><?php endif ?></span>
      <label class="field"><span class="sr">Your comment</span><textarea name="body" rows="3" maxlength="<?= COMMENT_MAX_LEN ?>" placeholder="Share a thought, a question or a tip…" required></textarea></label>
      <button class="btn btn--solid" type="submit">Post comment <span>&rarr;</span></button>
    </form>
    <?php else: ?>
    <p class="cm-login"><a class="btn btn--solid" href="login.php?next=<?= e(urlencode('story.php?id=' . $sid)) ?>">Sign in to comment <span>&rarr;</span></a> <a href="register.php">or create a free account</a></p>
    <?php endif ?>
  </section>
  <?php endif ?>

  <section class="st-authorbox" data-reveal>
    <span class="avatar avatar--lg"><?php if ($story['avatar']): ?><img src="<?= e(avatar_url($story)) ?>" alt=""><?php else: ?><?= e(initials($story)) ?><?php endif ?></span>
    <div>
      <p class="eyebrow">Written by</p>
      <h2><a href="profile.php?u=<?= e(urlencode($story['username'])) ?>"><?= e($story['display_name']) ?></a></h2>
      <?php if ($story['author_bio']): ?><p><?= e($story['author_bio']) ?></p><?php endif ?>
    </div>
  </section>

  <?php $list = $more ?: $others; if ($list): ?>
  <section class="st-more">
    <header><p class="eyebrow"><?= $more ? 'More by ' . e($story['display_name']) : 'More stories' ?></p></header>
    <div class="feed feed--row"><?php foreach ($list as $s) view('stories/card', ['s' => $s, 'size' => '']); ?></div>
  </section>
  <?php endif ?>
</main>
<?php
$payload = atlas_payload(false, false);
$payload['page'] = ['lightbox' => $lb];
view('layout/foot', ['atlas' => $payload, 'scripts' => ['pages.js', 'social.js']]);
