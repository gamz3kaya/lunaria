<?php
require __DIR__ . '/../app/bootstrap.php';

$name = (string) ($_GET['u'] ?? '');
$user = preg_match('~^[a-z0-9_.]{3,24}$~i', $name) ? user_by_username($name) : null;
if (!$user) not_found('traveller');

$me     = current_user();
$isMe   = $me && (int) $me['id'] === (int) $user['id'];
$world  = world_countries();
$visited = array_values(array_filter($user['countries'], fn($iso) => isset($world[$iso])));
usort($visited, fn($a, $b) => strcmp($world[$a], $world[$b]));
$share  = round(count($visited) / 195 * 100, 1);   // 195 = UN member + observer states
$stories = stories_list($isMe ? ['user_id' => $user['id'], 'with_drafts_of' => $user['id']] : ['user_id' => $user['id']], 50);
$published = count(array_filter($stories, fn($s) => $s['status'] === 'published'));
$fc   = follow_counts((int) $user['id']);
$list = in_array($_GET['list'] ?? '', ['followers', 'following'], true) ? $_GET['list'] : null;
$people = $list ? follow_list((int) $user['id'], $list) : [];

view('layout/head', [
    'title' => $user['display_name'] . ' (@' . $user['username'] . ') · Lunaria',
    'desc'  => $user['bio'] ?: ($user['display_name'] . ' has visited ' . count($visited) . ' countries.'),
    'page'  => 'profile',
]);
?>
<main id="top" class="prof">
  <section class="prof__head">
    <div class="prof__id">
      <span class="avatar avatar--xxl"><?php if ($user['avatar']): ?><img src="<?= e(avatar_url($user)) ?>" alt="<?= e($user['display_name']) ?>"><?php else: ?><?= e(initials($user)) ?><?php endif ?></span>
      <div>
        <p class="eyebrow">Traveller<?= $user['home_city'] ? ' · based in ' . e($user['home_city']) : '' ?></p>
        <h1 class="prof__name" data-split><?= e($user['display_name']) ?></h1>
        <p class="prof__handle">@<?= e($user['username']) ?> · joined <?= e(date('F Y', strtotime($user['created_at']))) ?></p>
      </div>
    </div>
    <?php if ($user['bio']): ?><p class="prof__bio"><?= nl2br(e($user['bio'])) ?></p><?php endif ?>
    <?php foreach (flashes() as [$type, $msg]): ?><p class="alert alert--<?= e($type) ?>" role="status"><?= e($msg) ?></p><?php endforeach ?>
    <div class="nf__links">
      <?php if ($isMe): ?><a class="btn btn--solid" href="story_edit.php">Write a story <span>&rarr;</span></a><a class="btn" href="account.php">Edit profile</a><a class="btn" href="saved.php">Saved</a>
        <form method="post" action="logout.php" style="display:contents"><?= csrf_field() ?><button type="submit" class="btn">Sign out</button></form>
      <?php elseif ($me): btn_follow($user, $me, 'profile.php?u=' . $user['username']); else: ?><a class="btn btn--solid" href="login.php?next=<?= e(urlencode('profile.php?u=' . $user['username'])) ?>">Follow <span>&rarr;</span></a><?php endif ?>
    </div>
    <p class="prof__follow"><a href="profile.php?u=<?= e(urlencode($user['username'])) ?>&amp;list=followers#people"><b data-followers><?= $fc['followers'] ?></b> <?= $fc['followers'] === 1 ? 'follower' : 'followers' ?></a><i>·</i><a href="profile.php?u=<?= e(urlencode($user['username'])) ?>&amp;list=following#people"><b><?= $fc['following'] ?></b> following</a></p>
  </section>

  <section class="prof__stats" data-reveal="kids">
    <div><b data-count="<?= count($visited) ?>"><?= count($visited) ?></b><span>Countries visited</span></div>
    <div><b><?= e((string) $share) ?>%</b><span>Of the world</span></div>
    <div><b><?= count($user['favourites']) ?></b><span>Favourite places</span></div>
    <div><b><?= $published ?></b><span>Travel stories</span></div>
  </section>

  <section class="prof__map">
    <figure class="wmap" id="worldMap" data-visited="<?= e(implode(',', $visited)) ?>" aria-label="World map of the countries <?= e($user['display_name']) ?> has visited">
      <figcaption class="wmap__tip" id="wmapTip" hidden></figcaption>
    </figure>
    <?php if ($visited): ?>
      <ul class="prof__chips" aria-label="Visited countries">
        <?php foreach ($visited as $iso): ?><li><?= e($world[$iso]) ?></li><?php endforeach ?>
      </ul>
    <?php else: ?>
      <p class="prof__empty"><?= $isMe ? 'Your map is still dark. <a href="account.php#countries">Add the countries you have visited</a> and watch it light up.' : e($user['display_name']) . ' has not added any countries yet.' ?></p>
    <?php endif ?>
  </section>

  <?php if ($user['favourites']): ?>
  <section class="prof__favs">
    <p class="eyebrow">Favourite places</p>
    <ul data-reveal="kids"><?php foreach ($user['favourites'] as $i => $f): ?><li><b><?= sprintf('%02d', $i + 1) ?></b><?= e($f) ?></li><?php endforeach ?></ul>
  </section>
  <?php endif ?>

  <?php if ($list): ?>
  <section class="prof__people" id="people">
    <header><p class="eyebrow"><?= $list === 'followers' ? 'Followers' : 'Following' ?></p><h2 class="display"><?= $list === 'followers' ? 'Who follows ' : 'Who ' ?><em><?= e($user['display_name']) ?></em><?= $list === 'following' ? ' follows' : '' ?></h2></header>
    <?php if ($people): ?><ul class="people"><?php foreach ($people as $p): ?>
      <li><a href="profile.php?u=<?= e(urlencode($p['username'])) ?>"><span class="avatar avatar--lg"><?php if ($p['avatar']): ?><img src="<?= e(avatar_url($p)) ?>" alt=""><?php else: ?><?= e(initials($p)) ?><?php endif ?></span><span><b><?= e($p['display_name']) ?></b><small>@<?= e($p['username']) ?></small><?php if ($p['bio']): ?><em><?= e(mb_strimwidth($p['bio'], 0, 90, '…')) ?></em><?php endif ?></span></a></li>
    <?php endforeach ?></ul>
    <?php else: ?><p class="prof__empty"><?= $list === 'followers' ? 'No followers yet.' : 'Not following anyone yet.' ?></p><?php endif ?>
  </section>
  <?php endif ?>

  <section class="prof__stories" id="stories">
    <header><p class="eyebrow">Travel stories</p><h2 class="display"><?= $isMe ? 'Your' : e($user['display_name'] . "'s") ?> <em>stories</em></h2></header>
    <?php if ($stories): ?>
      <div class="feed feed--row"><?php foreach ($stories as $s) view('stories/card', ['s' => $s, 'size' => '']); ?></div>
    <?php else: ?>
      <p class="prof__empty"><?= $isMe ? 'You have not written a story yet. <a href="story_edit.php">Write your first one</a> — a few paragraphs and some photos are enough.' : e($user['display_name']) . ' has not published a story yet.' ?></p>
    <?php endif ?>
  </section>

  <section class="prof__soon" data-reveal="kids">
    <p class="eyebrow">Connect</p>
    <h2 class="display">Your <em>community</em></h2>
    <p><?= $isMe ? 'Find travellers in the <a href="stories.php">stories</a> section and follow them to build your own feed.' : 'Follow ' . e($user['display_name']) . ' to see new stories in your feed.' ?></p>
  </section>
</main>
<?php view('layout/foot', ['maps' => true, 'scripts' => ['pages.js', 'social.js']]);
