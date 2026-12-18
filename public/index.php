<?php
require __DIR__ . '/../app/bootstrap.php';

$heroSet = atlas_setting('hero', []);
$first   = array_values(atlas_cities())[0] ?? null;
$hero    = $heroSet['photo'] ?? ($first['cover'] ?? null);
$heroAlt = $heroSet['alt'] ?? 'Travel photograph';
$finale  = atlas_setting('finale', ['photo' => null])['photo'] ?? $hero;

view('layout/head', [
    'title'    => 'Lunaria — Travel journal & city guide',
    'desc'     => 'A travel journal, city guide and travel community: cities across Europe through original photographs, an interactive travel map, history, food and tips.',
    'page'     => 'home',
    'ogImage'  => $hero,
    'pagesCss' => false,
]);
?><!-- LOADER (built from the visited countries; shown once per visit) -->
<div class="loader" id="loader" aria-hidden="true">
  <svg class="loader__route" id="loaderSvg" viewBox="0 0 600 120" preserveAspectRatio="xMidYMid meet"></svg>
  <div class="loader__names" id="loaderNames"></div>
  <div class="loader__count"><span id="loaderNum">0</span></div>
</div>
<main id="top">

  <!-- ============ 1. HERO ============ -->
  <section class="hx" id="hero">
    <div class="hx__sticky">
      <div class="hx__img"><img id="heroImg" src="<?= e(media($hero, 2200)) ?>"
        srcset="<?= e(media($hero, 1280)) ?> 1280w, <?= e(media($hero, 2200)) ?> 2200w" sizes="100vw"
        alt="<?= e($heroAlt) ?>" fetchpriority="high"></div>
      <div class="hx__mask" aria-hidden="true"><div class="hx__words"><span>Get</span><span>Lost</span></div></div>
      <div class="hx__stroke" aria-hidden="true"><div class="hx__words"><span>Get</span><span>Lost</span></div></div>
      <h1 class="sr">Lunaria — travel journal, city guide and travel community</h1>
      <p class="hx__top eyebrow" id="heroTop">A travel atlas</p>
      <p class="hx__hint"><span>Scroll to step inside</span><i></i></p>
      <div class="hx__copy">
        <p class="eyebrow" id="heroWhen"></p>
        <h2 class="hx__lead">Every city is a story <em>waiting to be walked.</em></h2>
        <p class="hx__sub" id="heroSub"></p>
      </div>
    </div>
  </section>

  <!-- ============ 1b. HOW IT WORKS ============ -->
  <section class="how" id="how">
    <header class="how__head">
      <p class="eyebrow">How it works</p>
      <h2 class="display">Not just a gallery &mdash;<br>a place to <em>take part</em></h2>
      <p class="how__sub">Browse my journeys, then join in. Everything below is free and takes under a minute to try.</p>
    </header>
    <ol class="how__steps" data-reveal="kids">
      <li><b>01</b><h3>Explore</h3><p>Wander through <?= count(atlas_cities()) ?> cities: photographs, a travel map, history, food and tips.</p></li>
      <li><b>02</b><h3>Create a free account</h3><p>Pick a name, light up the countries you have visited on your own world map.</p></li>
      <li><b>03</b><h3>Share your stories</h3><p>Publish travel stories with your own photographs and a route.</p></li>
      <li><b>04</b><h3>Like &amp; comment</h3><p>Like and comment on any photograph in the archive, on stories, and follow other travellers.</p></li>
    </ol>
    <div class="how__cta">
      <?php if ($me = current_user()): ?>
        <a class="btn btn--solid" href="profile.php?u=<?= e(urlencode($me['username'])) ?>">Open my profile <span>&rarr;</span></a>
      <?php else: ?>
        <a class="btn btn--solid" href="register.php">Join free <span>&rarr;</span></a><a class="btn" href="login.php">Sign in</a>
      <?php endif ?>
      <a class="how__link" href="#archive">Or open a photograph below and leave the first comment &darr;</a>
    </div>
  </section>

  <!-- ============ 2. TRAVEL MAP ============ -->
  <section class="route" id="route">
    <div class="route__sticky">
      <div class="route__map" id="map" role="img" aria-label="Map of the cities visited so far"></div>
      <div class="route__tip" id="mapTip" aria-hidden="true"><img alt=""><p></p></div>
      <div class="route__info">
        <p class="eyebrow">The map</p>
        <h2 class="display">Every trip<br>starts <em>at home</em></h2>
        <p class="route__counts" id="routeCounts"></p>
        <ol class="route__steps" id="routeSteps"></ol>
        <p class="route__km"><b id="km">0</b> km of journeys from home, as the crow flies</p>
      </div>
    </div>
  </section>

  <!-- ============ 3. CITIES (horizontal) ============ -->
  <section class="chap" id="chapters">
    <div class="chap__track" id="chapTrack"></div>
    <div class="chap__bar" aria-hidden="true"><i id="chapProg"></i></div>
  </section>

  <!-- ============ 3b. CITY GUIDE ============ -->
  <section class="guide" id="guide">
    <header class="guide__head">
      <div>
        <p class="eyebrow">City guide</p>
        <h2 class="display">Before you <em>go</em></h2>
      </div>
      <div class="guide__cities" id="guideTabs" role="tablist" aria-label="Choose a city">
        <span class="guide__pill" aria-hidden="true"></span>
      </div>
      <p class="guide__lead">History, landmarks, food, transport, hidden corners and practical tips &mdash; the essentials for each city, written from the road.</p>
    </header>
    <div class="guide__body">
      <figure class="guide__hero"><img id="guideImg" alt=""><div><h3 id="guideName"></h3><p id="guideMeta"></p></div></figure>
      <div class="guide__cards" id="guideCards" aria-live="polite"></div>
    </div>
    <p class="guide__note"><a class="btn" id="guideMore" href="discover.php" data-cursor="Open">Open the full city guide <span>&rarr;</span></a><span>Travellers add their own recommendations in the community stories.</span></p>
  </section>

  <!-- ============ 4. ONE DAY (flipbook) ============ -->
  <section class="day" id="day">
    <div class="day__sticky">
      <div class="day__sky" id="daySky"></div>
      <div class="day__clock" aria-hidden="true"><span id="dayClock"></span></div>
      <figure class="day__frame"><img id="dayImg" alt="One day, frame by frame"></figure>
      <div class="day__text">
        <p class="eyebrow" id="dayEyebrow"></p>
        <h2 class="display" id="dayTitle"></h2>
        <p class="day__sub">Scroll to live the day exactly as it was photographed &mdash; frame by frame, hour by hour, from the first shot of the morning to the last one of the evening.</p>
      </div>
      <div class="day__rail" id="dayRailWrap" aria-hidden="true"><i id="dayRail"></i></div>
    </div>
  </section>

  <!-- ============ 5. FIELD NOTES ============ -->
  <section class="notes" id="notes">
    <header class="notes__head">
      <p class="eyebrow">Field notes</p>
      <h2 class="display" id="notesTitle">Stories the <em>guidebooks</em> skip</h2>
    </header>
    <div class="notes__wrap">
      <div class="notes__stage" aria-hidden="true">
        <div class="notes__frame" id="notesFrame">
          <div class="notes__badge"><b id="nIdx">01</b><span id="nTot">/ 01</span></div>
        </div>
      </div>
      <ol class="notes__list" id="notesList"></ol>
    </div>
  </section>

  <!-- ============ 6. ARCHIVE ============ -->
  <section class="arc" id="archive">
    <header class="arc__head">
      <div>
        <p class="eyebrow">The archive</p>
        <h2 class="display">Every frame, <em>unfiltered</em></h2>
      </div>
      <div class="arc__filters" id="arcFilters" role="tablist" aria-label="Filter by country"></div>
    </header>
    <div class="arc__view" id="arcView" data-cursor="Drag">
      <div class="arc__field" id="arcField"></div>
    </div>
    <p class="arc__hint"><span class="only-fine">Drag to wander · click to open</span><span class="only-coarse">Swipe to wander · tap to open</span></p>
  </section>

  <!-- ============ 7. COMMUNITY ============ -->
  <section class="com" id="community">
    <div class="com__intro">
      <p class="eyebrow">Community · open now</p>
      <h2 class="display">Your journey<br><em>belongs</em> here too</h2>
      <p class="com__sub">Create a free account, light up the countries you have visited on your own world map and publish travel stories with your photographs. Follow other travellers, like, comment and save the stories and places you love.</p>
      <div class="com__cta">
        <?php if ($me = current_user()): ?>
          <a class="btn btn--solid" href="profile.php?u=<?= e(urlencode($me['username'])) ?>">Open my profile <span>&rarr;</span></a>
        <?php else: ?>
          <a class="btn btn--solid" href="register.php">Create a free account <span>&rarr;</span></a><a class="btn" href="login.php">Sign in</a>
        <?php endif ?>
      </div>
    </div>
    <div class="com__grid">
      <article class="pass">
        <header class="pass__top"><span>Traveller passport</span><span>No. 0001</span></header>
        <div class="pass__map" id="passMap" aria-hidden="true"></div>
        <dl class="pass__stats" id="passStats"></dl>
        <p class="pass__stamp" id="passStamp"></p>
      </article>
      <ul class="feat">
        <li><b>01</b><h3>Your own travel map</h3><p>Every country you add lights up on the world map of your profile. <i class="tag">Live</i></p></li>
        <li><b>02</b><h3>Stories, not posts</h3><p>Every journey becomes its own editorial page: photographs, a route and words. <i class="tag">Live</i></p></li>
        <li><b>03</b><h3>Follow the wanderers</h3><p>Like, comment and save; find hidden places through people who have been there. <i class="tag">Live</i></p></li>
      </ul>
    </div>
  </section>

  <?php $latest = stories_list([], 3); if ($latest): ?>
  <section class="home-stories">
    <header class="arc__head"><div><p class="eyebrow">From the community</p><h2 class="display">Latest <em>stories</em></h2></div><a class="btn" href="stories.php">All stories <span>&rarr;</span></a></header>
    <div class="feed feed--row"><?php foreach ($latest as $s) view('stories/card', ['s' => $s, 'size' => '']); ?></div>
  </section>
  <?php endif ?>

  <!-- ============ 8. FINALE ============ -->
  <section class="fin" id="next">
    <div class="fin__img"><img src="<?= e(media($finale, 2200)) ?>" loading="lazy" alt=""></div>
    <div class="fin__inner">
      <p class="eyebrow">To be continued</p>
      <h2 class="fin__title"><span>Where</span><span><em>next?</em></span></h2>
      <p class="fin__sub">The map isn&rsquo;t finished. New countries and cities arrive here as soon as the photographs do.</p>
      <a href="#top" class="btn" data-cursor="Again">Start the journey again <span>&uarr;</span></a>
    </div>
    <div class="fin__marq" aria-hidden="true"><div class="marq__in" id="finMarq"></div></div>
  </section>
</main>

<?php view('layout/foot', ['atlas' => atlas_payload(), 'maps' => true, 'scripts' => ['v2.js']]); ?>
