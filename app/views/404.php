<?php view('layout/head', ['title' => 'Not found — Lunaria', 'page' => 'notfound']); ?>
<main id="top" class="nf">
  <p class="eyebrow">404 · Off the map</p>
  <h1 class="display display--xl">This <?= e($what ?? 'page') ?> isn&rsquo;t <em>on the map</em> yet</h1>
  <p class="nf__sub">Maybe it is still a place I haven&rsquo;t been to. Try one of these instead:</p>
  <div class="nf__links">
    <a class="btn" href="<?= url('discover') ?>">Discover all places <span>&rarr;</span></a>
    <a class="btn" href="<?= url('home') ?>">Back home <span>&rarr;</span></a>
  </div>
</main>
<?php view('layout/foot'); ?>
