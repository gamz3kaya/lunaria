<?php
/** @var string $title  @var string $desc  @var string $page  @var ?string $ogImage  @var bool $pagesCss */
$title    = $title ?? $CONFIG['site_name'];
$desc     = $desc ?? 'A travel journal, city guide and travel community.';
$page     = $page ?? 'page';
$pagesCss = $pagesCss ?? true;
// pages that should never appear in search results
$noindex  = $noindex ?? in_array($page, ['auth', 'account', 'saved', 'editor', 'notfound'], true);
// canonical address: the page plus only the query parameters that change its content
$keep = array_intersect_key($_GET, array_flip(['c', 'id', 'u', 'country', 'page']));
$canonical = base_url() . '/' . ltrim(basename(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: 'index.php'), '/');
$canonical = preg_replace('~/(index\.php)?$~', '/', $canonical) === base_url() . '/' ? base_url() . '/' : $canonical;
if ($keep) $canonical .= '?' . http_build_query($keep);
$ogUrl = $canonical;
$ogImageUrl = !empty($ogImageRaw) ? base_url() . '/' . $ogImageRaw : (!empty($ogImage) ? base_url() . '/' . media($ogImage, 1280) : '');
$cities    = atlas_cities();
$countries = atlas_countries();
$me        = current_user();      // starts the session before any output
?><!doctype html>
<html lang="en" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="theme-color" content="#08080a">
<link rel="canonical" href="<?= e($canonical) ?>">
<?php if ($noindex): ?><meta name="robots" content="noindex, nofollow"><?php endif ?>
<meta property="og:site_name" content="<?= e($CONFIG['site_name']) ?>">
<meta property="og:url" content="<?= e($ogUrl) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<?php if ($ogImageUrl): ?><meta property="og:image" content="<?= e($ogImageUrl) ?>"><meta name="twitter:image" content="<?= e($ogImageUrl) ?>"><?php endif ?>
<?php if (!empty($jsonld)): ?><script type="application/ld+json"><?= json_encode($jsonld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script><?php endif ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@500;600;700;800&family=Instrument+Serif:ital@0;1&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/v2.css">
<?php if ($pagesCss): ?><link rel="stylesheet" href="assets/pages.css"><?php endif ?>
<script>document.documentElement.className='js';try{if(sessionStorage.getItem('wa-trans'))document.documentElement.classList.add('is-arriving')}catch(e){}</script>
</head>
<body class="p-<?= e($page) ?>">

<div class="grain" aria-hidden="true"></div>
<div class="cursor" aria-hidden="true"><span class="cursor__label"></span></div>
<div class="curtain" aria-hidden="true"><span class="curtain__label"></span></div>

<header class="bar">
  <a href="<?= url('home') ?>" class="bar__logo" data-cursor="Home">Luna<span>ria</span></a>
  <div class="bar__progress" aria-hidden="true"><i id="barProg"></i></div>
  <div class="bar__actions">
    <a class="bar__btn bar__link<?= $page === 'discover' ? ' is-on' : '' ?>" href="<?= url('discover') ?>" data-cursor="Explore">Discover</a>
    <a class="bar__btn bar__link<?= in_array($page, ['stories', 'story', 'profile'], true) ? ' is-on' : '' ?>" href="stories.php" data-cursor="Community">Community</a>
    <?php if ($me): ?>
      <a class="bar__user" href="profile.php?u=<?= e(urlencode($me['username'])) ?>" data-cursor="Profile" aria-label="Your profile">
        <span class="avatar avatar--sm"><?php if ($me['avatar']): ?><img src="<?= e(avatar_url($me)) ?>" alt=""><?php else: ?><?= e(initials($me)) ?><?php endif ?></span>
      </a>
    <?php else: ?>
      <a class="bar__btn bar__signin<?= $page === 'auth' ? ' is-on' : '' ?>" href="login.php">Sign in</a>
      <a class="bar__btn bar__join" href="register.php">Join free</a>
    <?php endif ?>
    <button class="bar__btn" id="searchBtn" aria-label="Search the atlas" data-cursor="Search">
      <svg viewBox="0 0 24 24" width="18" height="18"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
      <span class="bar__kbd">/</span>
    </button>
    <button class="bar__btn bar__menu" id="menuBtn" aria-expanded="false" aria-controls="menu" data-cursor="Menu">
      <span class="bar__menuText">Menu</span><span class="bar__burger"><i></i><i></i></span>
    </button>
  </div>
</header>

<nav class="menu" id="menu" aria-label="Main">
  <div class="menu__media" aria-hidden="true"><img src="<?= e(media(($c = reset($cities)) ? $c['cover'] : null)) ?>" alt=""></div>
  <ul>
    <li><a href="<?= url('home') ?>" data-img="<?= e(media(atlas_setting('hero')['photo'] ?? null)) ?>"><em>01</em>Home</a></li>
    <li><a href="<?= url('discover') ?>" data-img="<?= e(media(($c = end($cities)) ? $c['cover'] : null)) ?>"><em>02</em>Discover</a></li>
    <li><a href="stories.php"><em>03</em>Community</a></li>
    <li><a href="<?= url('home', [], 'route') ?>"><em>04</em>The Map</a></li>
    <li><a href="<?= url('home', [], 'archive') ?>"><em>05</em>Archive</a></li>
  </ul>
  <div class="menu__account">
    <?php if ($me): ?>
      <a href="story_edit.php">Write a story</a><a href="saved.php">Saved</a><a href="profile.php?u=<?= e(urlencode($me['username'])) ?>">My profile</a><a href="account.php">Settings</a>
      <form method="post" action="logout.php"><?= csrf_field() ?><button type="submit">Sign out</button></form>
    <?php else: ?>
      <a href="login.php">Sign in</a><a href="register.php">Create a free account</a>
    <?php endif ?>
  </div>
  <div class="menu__places">
    <?php foreach ($countries as $k => $co): ?>
      <p><a href="<?= url('country', ['c' => $k]) ?>" class="menu__country"><?= e($co['name']) ?></a>
      <?php foreach ($co['cities'] as $cid): ?><a href="<?= url('city', ['c' => $cid]) ?>" data-img="<?= e(media($cities[$cid]['cover'])) ?>"><?= e($cities[$cid]['name']) ?></a><?php endforeach ?></p>
    <?php endforeach ?>
  </div>
</nav>

<div class="search" id="search" role="dialog" aria-modal="true" aria-label="Search" hidden>
  <div class="search__box">
    <label class="search__field">
      <svg viewBox="0 0 24 24" width="20" height="20"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
      <input id="searchInput" type="search" placeholder="Search countries, cities, food, stories…" autocomplete="off" spellcheck="false">
      <kbd>esc</kbd>
    </label>
    <ul class="search__list" id="searchList" role="listbox"></ul>
  </div>
</div>
