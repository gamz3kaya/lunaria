<?php
require __DIR__ . '/../app/bootstrap.php';

$slug    = (string) ($_GET['c'] ?? '');
$country = preg_match('~^[a-z0-9-]{1,64}$~', $slug) ? atlas_country($slug) : null;
if (!$country) not_found('country');

$all       = array_values(atlas_countries());
$idx       = array_search($country['id'], array_column($all, 'id'), true);
$next      = $all[($idx + 1) % count($all)];
$cities    = array_map('atlas_city', $country['cities']);
$photos    = array_values(array_filter(atlas_photos(), fn($p) => $p[0] === $country['id']));
// a spread-out selection for the strip (every n-th landscape photo)
$land      = array_values(array_filter($photos, fn($p) => $p[4] === 1));
$step      = max(1, intdiv(count($land), 14));
$strip     = array_slice(array_values(array_filter($land, fn($p, $i) => $i % $step === 0, ARRAY_FILTER_USE_BOTH)), 0, 14);

$coStories = $country['iso'] ? stories_list(['country_iso' => $country['iso']], 6) : [];
$sections = [
    ['Traditions', $country['traditions']],
    ['Food & drink', $country['foods']],
    ['Geography', $country['geography']],
    ['Good to know', $country['facts']],
];

view('layout/head', [
    'title'   => $country['name'] . ' — travel guide · Lunaria',
    'desc'    => mb_substr(strip_tags($country['intro'] ?? ''), 0, 160),
    'page'    => 'country',
    'ogImage' => $country['cover'],
]);
?>
<main id="top">

  <section class="cp-hero cp-hero--country">
    <div class="cp-hero__img"><img src="<?= e(media($country['cover'], 2200)) ?>" sizes="100vw" alt="<?= e($country['name']) ?>" fetchpriority="high" data-hero-img></div>
    <div class="cp-hero__shade"></div>
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= url('discover') ?>">Discover</a><i>/</i><span aria-current="page"><?= e($country['name']) ?></span></nav>
    <div class="cp-hero__inner">
      <p class="eyebrow">Country · <?= count($cities) ?> <?= count($cities) === 1 ? 'city' : 'cities' ?> explored · <?= $country['photos'] ?> photographs</p>
      <h1 class="cp-title" data-split><?= e($country['name']) ?></h1>
    </div>
    <dl class="cp-facts">
      <?php foreach (['Capital' => $country['capital'], 'Population' => $country['population'], 'Currency' => $country['currency'], 'Language' => $country['language'], 'In the EU since' => $country['euSince']] as $k => $v): ?>
        <?php if ($v): ?><div><dt><?= e($k) ?></dt><dd><?= e((string) $v) ?></dd></div><?php endif ?>
      <?php endforeach ?>
    </dl>
  </section>

  <section class="cp-intro cp-intro--map">
    <div>
      <p class="eyebrow">About <?= e($country['name']) ?></p>
      <p class="cp-intro__text" data-words><?= e($country['intro']) ?></p>
    </div>
    <figure class="cmap" id="countryMap" data-iso="<?= e((string) $country['iso']) ?>" aria-label="Map of <?= e($country['name']) ?> with the cities visited"></figure>
  </section>

  <section class="cc" id="cities">
    <header data-reveal="kids"><p class="eyebrow">Cities explored</p><h2 class="display">Where I&rsquo;ve <em>been</em></h2></header>
    <div class="cc__grid">
      <?php foreach ($cities as $i => $c): ?>
        <a class="ccard" href="<?= url('city', ['c' => $c['id']]) ?>" data-label="<?= e($c['name']) ?>" data-cursor="Open" data-reveal>
          <figure><img src="<?= e(media($c['cover'], 1280)) ?>" loading="lazy" alt="<?= e($c['name']) ?>"></figure>
          <div class="ccard__body">
            <p class="ccard__meta"><?= sprintf('%02d', $i + 1) ?> · <?= e(range_label($c['stats']['dates'])) ?> · <?= $c['stats']['count'] ?> photos</p>
            <h3><?= e($c['name']) ?></h3>
            <?php if ($c['tagline']): ?><p><?= e($c['tagline']) ?></p><?php endif ?>
            <span class="ccard__go">Open the city guide &rarr;</span>
          </div>
        </a>
      <?php endforeach ?>
    </div>
  </section>

  <section class="cp-guide">
    <header class="cp-guide__head" data-reveal="kids"><p class="eyebrow">Culture &amp; facts</p><h2 class="display">Getting to know<br><em><?= e($country['name']) ?></em></h2></header>
    <div class="cp-guide__grid cp-guide__grid--4">
      <?php foreach ($sections as $i => $sec): if (!$sec[1]) continue; ?>
        <article class="gcard" data-reveal>
          <p class="gcard__k"><i><?= sprintf('%02d', $i + 1) ?></i><?= e($sec[0]) ?></p>
          <ul><?php foreach ($sec[1] as $li): ?><li><?= rich($li) ?></li><?php endforeach ?></ul>
        </article>
      <?php endforeach ?>
    </div>
  </section>

  <?php if ($coStories): ?>
  <section class="cc">
    <header data-reveal="kids"><p class="eyebrow">From the community</p><h2 class="display">Stories from <em><?= e($country['name']) ?></em></h2></header>
    <div class="feed feed--row"><?php foreach ($coStories as $s) view('stories/card', ['s' => $s, 'size' => '']); ?></div>
    <div class="nf__links" style="margin-top:2rem"><a class="btn" href="stories.php?country=<?= e($country['iso']) ?>">All stories from <?= e($country['name']) ?> &rarr;</a></div>
  </section>
  <?php endif ?>

  <?php if ($strip): ?>
  <section class="strip" aria-label="Photographs from <?= e($country['name']) ?>">
    <div class="strip__track" data-strip>
      <?php foreach (array_merge($strip, $strip) as $k => $p): ?>
        <figure><img src="<?= e(media($p[0] . '/' . $p[1] . '/' . $p[2], 640)) ?>" loading="lazy" alt=""<?= $k >= count($strip) ? ' aria-hidden="true"' : '' ?>></figure>
      <?php endforeach ?>
    </div>
  </section>
  <?php endif ?>

  <?php if ($next['id'] !== $country['id']): ?>
  <nav class="cp-next" aria-label="Next country">
    <a class="cp-next__link" href="<?= url('country', ['c' => $next['id']]) ?>" data-label="<?= e($next['name']) ?>" data-cursor="Go">
      <img src="<?= e(media($next['cover'], 1280)) ?>" alt="" loading="lazy">
      <span class="eyebrow">Next country &rarr;</span><b><?= e($next['name']) ?></b>
    </a>
  </nav>
  <?php endif ?>
</main>

<?php
$payload = atlas_payload(false, false);
$payload['page'] = ['country' => $country['id']];
view('layout/foot', ['atlas' => $payload, 'maps' => true, 'scripts' => ['pages.js']]);
