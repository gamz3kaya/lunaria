<?php
require __DIR__ . '/../app/bootstrap.php';

$world   = world_countries();
$country = (string) ($_GET['country'] ?? '');
if ($country !== '' && !isset($world[$country])) $country = '';
$q       = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60);
$page    = max(1, (int) ($_GET['page'] ?? 1));
$per     = 12;

$me      = current_user();
$tab     = (($_GET['feed'] ?? '') === 'following' && $me) ? 'following' : 'all';
$filters = ['country_iso' => $country, 'q' => $q];
if ($tab === 'following') $filters['user_ids'] = following_ids((int) $me['id']);
$stories = stories_list($filters, $per + 1, ($page - 1) * $per);
$hasMore = count($stories) > $per;
$stories = array_slice($stories, 0, $per);
$countries = stories_countries();
$total   = stories_count();

/* a rhythm of card sizes so the feed reads like a magazine spread, not a grid of identical cards */
$rhythm = ['lg', '', 'tall', '', '', 'wide', '', 'tall', '', ''];

$qs = fn(array $extra) => '?' . http_build_query(array_filter(array_merge(['country' => $country, 'q' => $q, 'feed' => $tab === 'following' ? 'following' : null], $extra), fn($v) => $v !== '' && $v !== null));

view('layout/head', [
    'title' => ($country ? 'Travel stories from ' . $world[$country] : 'Travel stories') . ' · Lunaria',
    'desc'  => 'Real travel stories from the Lunaria community: photographs, routes and recommendations from people who have been there.',
    'page'  => 'stories',
]);
?>
<main id="top" class="sf">
  <header class="sf__head">
    <p class="eyebrow">Community · <?= $total ?> <?= $total === 1 ? 'story' : 'stories' ?></p>
    <h1 class="dc__title" data-split>Stories from <em>the road</em></h1>
    <p class="dc__sub">Real trips, real photographs, written by travellers who have been there.</p>
    <div class="sf__tools">
      <form class="dc__filter" method="get" role="search">
        <svg viewBox="0 0 24 24" width="18" height="18"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
        <?php if ($country): ?><input type="hidden" name="country" value="<?= e($country) ?>"><?php endif ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search stories, cities…" aria-label="Search stories">
      </form>
      <a class="btn btn--solid" href="<?= $me ? 'story_edit.php' : 'login.php?next=story_edit.php' ?>">Write a story <span>&rarr;</span></a>
    </div>
    <nav class="sf__tabs" aria-label="Feed">
      <a class="<?= $tab === 'all' ? 'is-on' : '' ?>" href="stories.php">Everyone</a>
      <?php if ($me): ?><a class="<?= $tab === 'following' ? 'is-on' : '' ?>" href="stories.php?feed=following">Following</a><?php else: ?><a href="login.php?next=<?= e(urlencode('stories.php?feed=following')) ?>">Following</a><?php endif ?>
    </nav>
    <?php if ($countries): ?>
      <nav class="arc__filters sf__chips" aria-label="Filter by country">
        <a class="chip<?= $country === '' ? ' is-on' : '' ?>" href="<?= e($qs(['country' => ''])) ?>">All <sup><?= $total ?></sup></a>
        <?php foreach ($countries as $iso => $n): ?>
          <a class="chip<?= $country === (string) $iso ? ' is-on' : '' ?>" href="<?= e($qs(['country' => $iso])) ?>"><?= e($world[$iso] ?? $iso) ?> <sup><?= $n ?></sup></a>
        <?php endforeach ?>
      </nav>
    <?php endif ?>
  </header>

  <?php if ($stories): ?>
    <section class="feed" aria-label="Stories">
      <?php foreach ($stories as $i => $s) view('stories/card', ['s' => $s, 'size' => $rhythm[$i % count($rhythm)]]); ?>
    </section>
    <nav class="sf__pager" aria-label="Pages">
      <?php if ($page > 1): ?><a class="btn" href="<?= e($qs(['page' => $page - 1])) ?>">&larr; Newer stories</a><?php endif ?>
      <?php if ($hasMore): ?><a class="btn" href="<?= e($qs(['page' => $page + 1])) ?>">Older stories &rarr;</a><?php endif ?>
    </nav>
  <?php else: ?>
    <section class="sf__empty" data-reveal="kids">
      <p class="eyebrow"><?= $tab === 'following' ? 'Your feed' : (($q || $country) ? 'Nothing found' : 'Be the first') ?></p>
      <h2 class="display"><?= $tab === 'following' ? 'Follow travellers to <em>fill</em> this feed' : (($q || $country) ? 'No stories <em>match</em> yet' : 'The first story is <em>yours</em> to write') ?></h2>
      <p><?= ($q || $country) ? 'Try another search, or write the story that is missing.' : 'Share a trip: a few paragraphs, a handful of photographs and the tips you wish you had known.' ?></p>
      <div class="nf__links">
        <a class="btn btn--solid" href="<?= $me ? 'story_edit.php' : 'register.php' ?>"><?= $me ? 'Write a story' : 'Create a free account' ?> <span>&rarr;</span></a>
        <?php if ($q || $country): ?><a class="btn" href="stories.php">Show all stories</a><?php endif ?>
      </div>
    </section>
  <?php endif ?>
</main>
<?php view('layout/foot', ['scripts' => ['pages.js']]);
