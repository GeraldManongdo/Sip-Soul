<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['customer']);
$rewardsQuery = db()->prepare('SELECT * FROM rewards WHERE active = 1 ORDER BY stamps_required, id');
$rewardsQuery->execute();
$rewards = $rewardsQuery->fetchAll();
$inboxQuery = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 4');
$inboxQuery->execute([(int) $user['id']]);
$inbox = $inboxQuery->fetchAll();
$birthdayMonth = $user['birthday'] && substr((string) $user['birthday'], 5, 2) === substr(shop_today(), 5, 2);
$birthdayReady = $birthdayMonth && (int) ($user['birthday_claimed_year'] ?? 0) !== (int) substr(shop_today(), 0, 4);
$goal = max(1, (int) setting('card_goal', '9'));
$displayStamps = min($goal, max(0, (int) $user['stamps']));
$rewardAvailable = (int) $user['stamps'] >= $goal;
$lastRedemptionQuery = db()->prepare(
    "SELECT reward_name, created_at FROM transactions
     WHERE user_id = ? AND type = 'redeem' AND amount < 0 ORDER BY id DESC LIMIT 1"
);
$lastRedemptionQuery->execute([(int) $user['id']]);
$lastRedemption = $lastRedemptionQuery->fetch() ?: null;
$pageTitle = 'My card';
$activePage = 'card';
$navUser = $user;
$pageScripts = ['assets/vendor/qrcode.js', 'assets/js/card.js'];
require __DIR__ . '/../includes/header.php';
?>
<section class="welcome-row">
  <div><span class="eyebrow">Your little ritual</span><h1>Welcome back, <?= e(explode(' ', trim($user['name']))[0]) ?>.</h1><p class="lede">A good cup is even better when it brings something with it.</p></div>
  <a class="quiet-link" href="<?= e(url('pages/history.php')) ?>">Your activity <span aria-hidden="true">↗</span></a>
</section>

<div class="member-grid">
  <article class="loyalty-card">
    <div class="loyalty-top"><div><span class="card-kicker">SIP &amp; SOUL · MEMBER CARD</span><h2>SIP &amp; SOUL REWARDS</h2></div><span class="tier-tag tier-<?= e($user['tier']) ?>"><?= e(tier_label($user['tier'])) ?></span></div>
    <p class="member-card-rule">COLLECT <?= $goal ?> QUALIFYING STAMPS · YOUR NEXT DRINK IS ON US</p>
    <div class="stamp-grid" aria-label="<?= $displayStamps ?> of <?= $goal ?> qualifying purchase stamps">
      <?php for ($i = 0; $i < $goal; $i++): ?>
        <span class="stamp-dot <?= $i < $displayStamps ? 'is-filled' : '' ?>" aria-label="<?= $i < $displayStamps ? 'Stamp collected' : 'Stamp ' . ($i + 1) . ' not collected' ?>"><?= $i < $displayStamps ? '✦' : sprintf('%02d', $i + 1) ?></span>
      <?php endfor; ?>
      <span class="stamp-dot stamp-reward <?= $rewardAvailable ? 'is-filled' : '' ?>" aria-label="<?= $rewardAvailable ? 'Free drink reward available' : 'Free drink reward position' ?>">✳</span>
    </div>
    <div class="card-progress"><b><?= $displayStamps ?> of <?= $goal ?></b><span>purchase stamps collected</span><span class="progress-spacer"></span><strong class="loyalty-status <?= $rewardAvailable ? 'is-ready' : '' ?>"><?= $rewardAvailable ? 'Reward Available' : 'In Progress' ?></strong></div>
    <div class="card-footer"><span><?= e($user['name']) ?></span><span>Member since <?= e(date('M Y', strtotime($user['created_at']))) ?></span></div>
    <button class="member-code-button" type="button" data-dialog-open="member-code-dialog"><span aria-hidden="true">▦</span> Show member code <span aria-hidden="true">→</span></button>
    <?php if ($lastRedemption): ?><p class="last-redeemed"><span>Redeemed</span> <?= e($lastRedemption['reward_name']) ?> · <?= e(date('M j, Y', strtotime($lastRedemption['created_at'] . ' UTC'))) ?></p><?php endif; ?>
  </article>

  <aside class="side-stack">
    <article class="panel level-panel">
      <span class="eyebrow">The long game</span><h2><?= e(tier_label($user['tier'])) ?> regular</h2>
      <p class="muted"><?= (int) $user['lifetime_stamps'] ?> lifetime purchase stamps</p>
      <?php
      $target = $user['tier'] === 'bronze' ? (int) setting('tier_silver', '25') : ($user['tier'] === 'silver' ? (int) setting('tier_gold', '60') : 0);
      $previous = $user['tier'] === 'silver' ? (int) setting('tier_silver', '25') : 0;
      $percent = $target ? min(100, (int) round((((int) $user['lifetime_stamps'] - $previous) / max(1, $target - $previous)) * 100)) : 100;
      ?>
      <div class="progress-track"><span style="width:<?= $percent ?>%"></span></div>
      <p class="micro-copy"><?= $target ? max(0, $target - (int) $user['lifetime_stamps']) . ' purchase stamps to the next level' : 'You’ve reached the top. Thank you.' ?></p>
    </article>
  </aside>
</div>

<dialog class="code-dialog" id="member-code-dialog" aria-labelledby="member-code-title">
  <button class="code-dialog-close" type="button" data-dialog-close aria-label="Close code">×</button>
  <span class="eyebrow">At the counter</span>
  <h2 id="member-code-title">Your member code</h2>
  <p>Show this code to your barista before completing your purchase.</p>
  <div class="qr-frame" id="member-qr" data-member-code="<?= e($user['member_code']) ?>"></div>
  <div class="member-code"><?= e($user['member_code']) ?></div>
  <small>Your barista can also look up this member code.</small>
  <button class="button button-dark button-wide" type="button" data-dialog-close>Done</button>
</dialog>

<?php if ($birthdayReady): ?>
  <section class="birthday-note"><span class="birthday-flower">✿</span><div><b>A little something for your birthday month.</b><p>Your <?= e(setting('birthday_reward_name', 'Free birthday drink')) ?> is ready at the counter.</p></div></section>
<?php endif; ?>

<section class="section-block">
  <div class="section-heading"><div><span class="eyebrow">Worth the wait</span><h2>What’s on the menu</h2></div><span class="section-note">Ask us to redeem when you’re ready</span></div>
  <div class="reward-grid">
    <?php foreach ($rewards as $reward): ?>
      <article class="reward-tile"><div class="reward-star">✳</div><div><h3><?= e($reward['name']) ?></h3><p><?= e($reward['description']) ?></p></div><div class="reward-cost"><?= (int) $reward['stamps_required'] ?><small>stamps</small></div></article>
    <?php endforeach; ?>
    <?php if (!$rewards): ?><p class="muted">New rewards are coming soon.</p><?php endif; ?>
  </div>
</section>

<?php if ($inbox): ?>
  <section class="section-block">
    <div class="section-heading"><div><span class="eyebrow">From the shop</span><h2>A note for you</h2></div></div>
    <div class="note-list">
      <?php foreach ($inbox as $note): ?><article class="note-row"><span class="note-dot <?= $note['is_read'] ? 'is-read' : '' ?>"></span><div><b><?= e($note['title']) ?></b><p><?= e($note['body']) ?></p></div><time><?= e(date('M j', strtotime($note['created_at']))) ?></time></article><?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
