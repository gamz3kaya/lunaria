<?php
require __DIR__ . '/../app/bootstrap.php';

$countries = atlas_countries();
$cities    = atlas_cities();
$total     = array_sum(array_map(fn($c) => $c['stats']['count'], $cities));

view('layout/head', [
    'title'   => 'Discover — every country and city · Lunaria',
    'desc'    => 'Browse every country and city in Lunaria: city guides with history, landmarks, food, transport and hidden gems.',
    'page'    => 'discover',
    'ogImage' => ($c = reset($cities)) ? $c['cover'] : null,
]);
?>
<main id="top" class="dc">
  <header class="dc__head">
    <p class="eyebrow">Discover</p>
    <h1 class="dc__title" data-split>Where to <em>next?</em></h1>
    <p class="dc__sub"><?= count($countries) ?> <?= count($countries) === 1 ? 'country' : 'countries' ?> · <?= count($cities) ?> <?= count($cities) === 1 ? 'city' : 'cities' ?> · <?= $total ?> photographs — and more on the way.</p>
    <label class="dc__filter">
      <svg viewBox="0 0 24 24" width="18" height="18"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
      <input type="search" id="dcFilter" placeholder="Filter by country or city…" autocomplete="off">
    </label>
  </header>

  <?php foreach ($countries as $k => $co): ?>
    <section class="dc__country" data-filter="<?= e(mb_strtolower($co['name'] . ' ' . implode(' ', array_map(fn($id) => $cities[$id]['name'] . ' ' . $id, $co['cities'])))) ?>">
      <a class="dc__cname" href="<?= url('country', ['c' => $k]) ?>" data-label="<?= e($co['name']) ?>" data-cursor="Open">
        <span class="eyebrow"><?= count($co['cities']) ?> <?= count($co['cities']) === 1 ? 'city' : 'cities' ?> · <?= e(range_label($co['dates'])) ?></span>
        <b><?= e($co['name']) ?></b><i>&rarr;</i>
      </a>
      <div class="dc__cities">
        <?php foreach ($co['cities'] as $cid): $c = $cities[$cid]; ?>
          <a class="ccard" href="<?= url('city', ['c' => $cid]) ?>" data-label="<?= e($c['name']) ?>" data-cursor="Open" data-filter="<?= e(mb_strtolower($c['name'] . ' ' . $cid . ' ' . $co['name'])) ?>">
            <figure><img src="<?= e(media($c['cover'], 1280)) ?>" loading="lazy" alt="<?= e($c['name']) ?>"></figure>
            <div class="ccard__body">
              <p class="ccard__meta"><?= e(range_label($c['stats']['dates'])) ?> · <?= $c['stats']['count'] ?> photos<?= $c['duration'] ? ' · stay ' . e($c['duration']) : '' ?></p>
              <h3><?= e($c['name']) ?></h3>
              <?php if ($c['tagline']): ?><p><?= e($c['tagline']) ?></p><?php endif ?>
            </div>
          </a>
        <?php endforeach ?>
      </div>
    </section>
  <?php endforeach ?>

  <p class="dc__empty" id="dcEmpty" hidden>Not on the map yet. New countries arrive as soon as the photographs do.</p>

  <section class="dc__soon" data-reveal="kids">
    <p class="eyebrow">Coming next</p>
    <h2 class="display">More countries are <em>on the way</em></h2>
    <p>Every new trip lands here automatically: a country page, a city guide, a place on the map and a new stop in the archive.</p>
  </section>
</main>

<?php view('layout/foot', ['scripts' => ['pages.js']]);
