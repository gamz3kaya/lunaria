<?php
require __DIR__ . '/../app/bootstrap.php';

/* ---------- load the city (?c=slug) ---------- */
$slug = (string) ($_GET['c'] ?? '');
$city = preg_match('~^[a-z0-9-]{1,64}$~', $slug) ? atlas_city($slug) : null;
if (!$city) not_found('city');

$country = atlas_country($city['country']);
$cities  = array_values(atlas_cities());
$idx     = array_search($city['id'], array_column($cities, 'id'), true);
$next    = $cities[($idx + 1) % count($cities)];
$prev    = $cities[($idx - 1 + count($cities)) % count($cities)];
$notes   = atlas_notes($city['id']);
$photos  = atlas_photos($city['id']);
$s       = $city['stats'];
$home    = atlas_setting('home');
$cStories = stories_list(['city_slug' => $city['id']], 6);
$me      = current_user();

/* guide = core sections + extra sections (museums, shopping, free, day trips) */
$guide = $city['guide'];
foreach ($city['extras'] as $title => $items) $guide[] = [$title, $items];

view('layout/head', [
    'title'   => $city['name'] . ', ' . $country['name'] . ' — city guide · Lunaria',
    'desc'    => trim(($city['tagline'] ?? '') . ' ' . mb_substr(strip_tags($city['intro'] ?? ''), 0, 140)),
    'page'    => 'city',
    'ogImage' => $city['cover'],
    'jsonld'  => ['@context' => 'https://schema.org', '@type' => 'TouristDestination', 'name' => $city['name'], 'description' => strip_tags((string) $city['intro']), 'image' => base_url() . '/' . media($city['cover'], 1280),
                  'containedInPlace' => ['@type' => 'Country', 'name' => $country['name']]],
]);
?>
<main id="top">

  <!-- HERO -->
  <section class="cp-hero">
    <div class="cp-hero__img"><img src="<?= e(media($city['cover'], 2200)) ?>" srcset="<?= e(media($city['cover'], 1280)) ?> 1280w, <?= e(media($city['cover'], 2200)) ?> 2200w" sizes="100vw" alt="<?= e($city['name']) ?>" fetchpriority="high" data-hero-img></div>
    <div class="cp-hero__shade"></div>
    <nav class="crumbs" aria-label="Breadcrumb">
      <a href="<?= url('discover') ?>">Discover</a><i>/</i><a href="<?= url('country', ['c' => $country['id']]) ?>"><?= e($country['name']) ?></a><i>/</i><span aria-current="page"><?= e($city['name']) ?></span>
    </nav>
    <div class="cp-hero__inner">
      <p class="eyebrow"><?= e($country['name']) ?> · visited <?= e(range_label($s['dates'])) ?></p>
      <h1 class="cp-title" data-split><?= e($city['name']) ?></h1>
      <?php if ($city['tagline']): ?><p class="cp-hero__tag"><?= e($city['tagline']) ?></p><?php endif ?>
      <div class="cp-hero__act"><?php if ($me): btn_save('city', $city['id'], $me, 'city.php?c=' . $city['id']); else: ?><a class="act__btn" href="login.php?next=<?= e(urlencode('city.php?c=' . $city['id'])) ?>"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4.5L5 21V4a1 1 0 0 1 1-1z"/></svg><span class="act__label">Save this city</span></a><?php endif ?></div>
    </div>
    <dl class="cp-facts">
      <div><dt>Country</dt><dd><a href="<?= url('country', ['c' => $country['id']]) ?>"><?= e($country['name']) ?></a></dd></div>
      <div><dt>Photographs</dt><dd><?= $s['count'] ?></dd></div>
      <div><dt>Days spent</dt><dd><?= $s['days'] ?></dd></div>
      <?php if ($city['duration']): ?><div><dt>Suggested stay</dt><dd><?= e($city['duration']) ?></dd></div><?php endif ?>
      <?php if ($city['km'] !== null && $home): ?><div><dt>From <?= e($home['name']) ?></dt><dd><?= number_format($city['km']) ?> km</dd></div><?php endif ?>
    </dl>
  </section>

  <!-- INTRO -->
  <section class="cp-intro">
    <p class="eyebrow">Welcome to <?= e($city['name']) ?></p>
    <p class="cp-intro__text" data-words><?= e($city['intro']) ?></p>
    <?php if ($city['highlights']): ?>
      <ul class="cp-intro__hl" data-reveal="kids">
        <?php foreach ($city['highlights'] as $i => $h): ?><li><b><?= sprintf('%02d', $i + 1) ?></b><?= e($h) ?></li><?php endforeach ?>
      </ul>
    <?php endif ?>
  </section>

  <!-- TIMELINE -->
  <?php if ($city['timeline']): ?>
  <section class="cp-time" id="history">
    <div class="cp-time__sticky" aria-hidden="true"><span class="cp-time__year" id="bigYear"><?= e($city['timeline'][0][0]) ?></span></div>
    <div class="cp-time__body">
      <header><p class="eyebrow">Through time</p><h2 class="display">A short history<br>of <em><?= e($city['name']) ?></em></h2></header>
      <ol class="cp-time__list">
        <?php foreach ($city['timeline'] as $t): ?>
          <li data-year="<?= e($t[0]) ?>"><b><?= e($t[0]) ?></b><p><?= e($t[1]) ?></p></li>
        <?php endforeach ?>
      </ol>
    </div>
  </section>
  <?php endif ?>

  <!-- LANDMARKS -->
  <?php if ($city['landmarks']): ?>
  <section class="cp-sights" id="sights">
    <header class="cp-sights__head">
      <div><p class="eyebrow">Must see</p><h2 class="display">Landmarks worth<br>the <em>walk</em></h2></div>
      <div class="cp-sights__nav"><button class="round" data-dir="-1" aria-label="Previous landmark">&larr;</button><button class="round" data-dir="1" aria-label="Next landmark">&rarr;</button></div>
    </header>
    <div class="cp-sights__row" id="sightsRow" data-cursor="Drag">
      <?php foreach ($city['landmarks'] as $i => $l): ?>
        <article class="sight">
          <figure class="sight__img"><img src="<?= e(media($l['photo'] ?? $city['cover'], 1280)) ?>" loading="lazy" alt="<?= e($l['name']) ?>"></figure>
          <p class="sight__no"><?= sprintf('%02d', $i + 1) ?></p>
          <h3 class="sight__name"><?= e($l['name']) ?></h3>
          <p class="sight__txt"><?= e($l['text']) ?></p>
        </article>
      <?php endforeach ?>
    </div>
  </section>
  <?php endif ?>

  <!-- GUIDE -->
  <section class="cp-guide" id="guide">
    <header class="cp-guide__head" data-reveal="kids">
      <p class="eyebrow">City guide</p>
      <h2 class="display">Everything you need<br>in <em><?= e($city['name']) ?></em></h2>
      <?php if ($city['duration']): ?><p class="cp-guide__stay">Suggested stay <b><?= e($city['duration']) ?></b></p><?php endif ?>
    </header>
    <div class="cp-guide__grid">
      <?php foreach ($guide as $i => $g): ?>
        <article class="gcard" data-reveal>
          <p class="gcard__k"><i><?= sprintf('%02d', $i + 1) ?></i><?= e($g[0]) ?></p>
          <ul><?php foreach ($g[1] as $li): ?><li><?= rich($li) ?></li><?php endforeach ?></ul>
        </article>
      <?php endforeach ?>
    </div>
  </section>

  <!-- FIELD NOTES FROM THIS CITY -->
  <?php if ($notes): ?>
  <section class="cp-notes">
    <header data-reveal="kids"><p class="eyebrow">Field notes</p><h2 class="display">Stories from<br><em><?= e($city['name']) ?></em></h2></header>
    <div class="cp-notes__grid">
      <?php foreach ($notes as $n): ?>
        <article class="cnote" data-reveal>
          <figure><img src="<?= e(media($n['photo'], 1280)) ?>" loading="lazy" alt=""></figure>
          <h3><?= rich($n['title']) ?></h3>
          <p><?= e($n['text']) ?></p>
        </article>
      <?php endforeach ?>
    </div>
  </section>
  <?php endif ?>

  <!-- GALLERY -->
  <section class="cp-gal" id="photos">
    <header class="cp-gal__head" data-reveal="kids">
      <p class="eyebrow">From the camera roll</p>
      <h2 class="display"><?= count($photos) ?> photographs<br>of <em><?= e($city['name']) ?></em></h2>
    </header>
    <div class="cp-gal__grid" id="gallery" data-city="<?= e($city['id']) ?>"></div>
    <div class="cp-gal__more"><button class="btn" id="galMore" hidden>Show more photographs <span>&darr;</span></button></div>
  </section>

  <!-- COMMUNITY STORIES -->
  <section class="cp-comm" id="stories">
    <?php if ($cStories): ?>
      <header class="cp-gal__head" data-reveal="kids"><p class="eyebrow">From the community</p><h2 class="display">Travellers on <em><?= e($city['name']) ?></em></h2></header>
      <div class="feed feed--row"><?php foreach ($cStories as $s) view('stories/card', ['s' => $s, 'size' => '']); ?></div>
    <?php endif ?>
    <div class="cp-comm__box" data-reveal="kids">
      <p class="eyebrow">Travellers' stories</p>
      <h2 class="display">Been to <?= e($city['name']) ?>? <em>Tell</em> the next traveller.</h2>
      <p>Write a story with your photographs and recommendations. Stories tagged with <?= e($city['name']) ?> appear on this page.</p>
      <div class="nf__links"><a class="btn btn--solid" href="<?= $me ? 'story_edit.php' : 'register.php' ?>"><?= $me ? 'Write a story' : 'Join and write a story' ?> <span>&rarr;</span></a><a class="btn" href="stories.php">Read all stories</a></div>
    </div>
  </section>

  <!-- NEXT / PREVIOUS -->
  <nav class="cp-next" aria-label="More cities">
    <?php if ($prev['id'] !== $city['id']): ?>
    <a class="cp-next__link cp-next__link--prev" href="<?= url('city', ['c' => $prev['id']]) ?>" data-label="<?= e($prev['name']) ?>" data-cursor="Go">
      <img src="<?= e(media($prev['cover'], 1280)) ?>" alt="" loading="lazy">
      <span class="eyebrow">&larr; Previous city</span><b><?= e($prev['name']) ?></b>
    </a>
    <?php endif ?>
    <a class="cp-next__link" href="<?= url('city', ['c' => $next['id']]) ?>" data-label="<?= e($next['name']) ?>" data-cursor="Go">
      <img src="<?= e(media($next['cover'], 1280)) ?>" alt="" loading="lazy">
      <span class="eyebrow">Next city &rarr;</span><b><?= e($next['name']) ?></b>
    </a>
  </nav>
</main>

<?php
$payload = atlas_payload(false, false);
$payload['page'] = ['city' => $city['id'], 'photos' => $photos];
view('layout/foot', ['atlas' => $payload, 'scripts' => ['pages.js', 'social.js']]);
