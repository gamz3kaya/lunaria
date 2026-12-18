<?php
require __DIR__ . '/../app/bootstrap.php';

$me    = require_login();
$saved = saves_for((int) $me['id']);
$world = world_countries();

view('layout/head', ['title' => 'Saved · Lunaria', 'page' => 'saved', 'desc' => 'Your saved stories and cities.']);
?>
<main id="top" class="sv">
  <header class="sf__head">
    <p class="eyebrow">Your collection</p>
    <h1 class="dc__title" data-split>Saved</h1>
    <p class="dc__sub"><?= count($saved['stories']) ?> <?= count($saved['stories']) === 1 ? 'story' : 'stories' ?> · <?= count($saved['cities']) ?> <?= count($saved['cities']) === 1 ? 'city' : 'cities' ?>. Bookmark things you want to come back to.</p>
  </header>

  <?php if ($saved['cities']): ?>
  <section class="cc">
    <header><p class="eyebrow">Cities</p></header>
    <div class="cc__grid">
      <?php foreach ($saved['cities'] as $c): ?>
        <a class="ccard" href="<?= url('city', ['c' => $c['id']]) ?>" data-label="<?= e($c['name']) ?>" data-cursor="Open">
          <figure><img src="<?= e(media($c['cover'], 1280)) ?>" loading="lazy" alt="<?= e($c['name']) ?>"></figure>
          <div class="ccard__body"><p class="ccard__meta"><?= e(atlas_country($c['country'])['name'] ?? '') ?></p><h3><?= e($c['name']) ?></h3><?php if ($c['tagline']): ?><p><?= e($c['tagline']) ?></p><?php endif ?></div>
        </a>
      <?php endforeach ?>
    </div>
  </section>
  <?php endif ?>

  <?php if ($saved['stories']): ?>
  <section class="home-stories">
    <header class="arc__head"><div><p class="eyebrow">Stories</p></div></header>
    <div class="feed feed--row"><?php foreach ($saved['stories'] as $s) view('stories/card', ['s' => $s, 'size' => '']); ?></div>
  </section>
  <?php endif ?>

  <?php if (!$saved['stories'] && !$saved['cities']): ?>
  <section class="sf__empty" data-reveal="kids">
    <p class="eyebrow">Nothing here yet</p>
    <h2 class="display">Save what you want to <em>come back</em> to</h2>
    <p>Use the Save button on a city guide or a travel story and it will appear here.</p>
    <div class="nf__links"><a class="btn btn--solid" href="discover.php">Discover places <span>&rarr;</span></a><a class="btn" href="stories.php">Read stories</a></div>
  </section>
  <?php endif ?>
</main>
<?php view('layout/foot', ['scripts' => ['pages.js', 'social.js']]);
