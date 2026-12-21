<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$menuItems = db()->query(
    'SELECT name, description, category, price_label, image_path
     FROM menu_items WHERE available = 1 ORDER BY sort_order, id LIMIT 8'
)->fetchAll();
$goal = max(1, (int) setting('card_goal', '9'));
$campaignStart = setting('campaign_start_date');
$campaignEnd = setting('campaign_end_date');
$eligibilityNote = setting('reward_eligibility_note', 'Stamps are added after a staff-verified purchase of a qualifying drink.');
$pageTitle = 'Good coffee. Good moments.';
$activePage = 'home';
$navUser = current_user();
$clubLink = $navUser ? url('index.php') : url('pages/register.php');
$clubLabel = $navUser ? ($navUser['role'] === 'customer' ? 'Open my card' : 'Open dashboard') : 'Join the rewards club';
require __DIR__ . '/../includes/header.php';
?>
<section class="home-hero" id="home">
  <div class="home-hero-inner">
    <div class="home-hero-copy">
      <span class="home-eyebrow">Freshly brewed, always made with heart</span>
      <h1>Life is better<br>with a good cup<br>of coffee.</h1>
      <p>From your first morning sip to your afternoon pick-me-up, we make every cup with carefully selected beans, thoughtful craft, and a little extra love.</p>
      <div class="home-hero-actions"><a class="home-button home-button-orange" href="#coffee">Explore our coffee <span aria-hidden="true">↘</span></a><a class="home-button home-button-outline" href="<?= e($clubLink) ?>"><?= e($clubLabel) ?></a></div>
      <span class="home-hero-note">Your next favorite cup is waiting.</span>
    </div>
    <div class="home-hero-visual">
      <img src="<?= e(url('assets/images/sip-soul-hero.jpg')) ?>" alt="Friends sharing freshly prepared coffees around a café table">
      <span class="home-photo-caption"><b>Good coffee.</b><small>Good moments, made daily.</small></span>
      <span class="home-orbit" aria-hidden="true">SIP SLOW · STAY AWHILE · SIP SLOW · STAY AWHILE ·</span>
    </div>
    <span class="home-hero-index" aria-hidden="true">01 / YOUR EVERYDAY COFFEE PLACE</span>
  </div>
</section>

<section class="home-menu-section" id="coffee">
  <div class="home-section-wrap">
    <div class="home-section-heading">
      <div><span class="home-eyebrow home-eyebrow-light">The daily favorites</span><h2>A little something<br>to love.</h2></div>
      <p>Made fresh, served with care, and worth coming back for. Find your usual—or discover a new favorite.</p>
    </div>
    <?php if ($menuItems): ?>
      <div class="home-menu-grid">
        <?php foreach ($menuItems as $item): ?>
          <article class="home-menu-card">
            <div class="home-menu-image"><img src="<?= e(url($item['image_path'])) ?>" alt="<?= e($item['name']) ?>" loading="lazy"><span><?= e($item['category']) ?></span></div>
            <div class="home-menu-card-copy"><div><h3><?= e($item['name']) ?></h3><span class="home-menu-price"><?= e($item['price_label'] ?: '₱___') ?></span></div><p><?= e($item['description']) ?></p><a href="#visit">Ask about this drink <span aria-hidden="true">↗</span></a></div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="home-empty">Our menu is being refreshed. Ask us what is brewing today.</p>
    <?php endif; ?>
    <div class="home-menu-foot"><span>Menu items and prices are sample placeholders; confirm current offerings with the café.</span><a href="#rewards">Every cup brings you closer <span aria-hidden="true">↗</span></a></div>
  </div>
</section>

<section class="home-story-section" id="story">
  <div class="home-story-image"><img src="<?= e(url('assets/images/sip-soul-story.jpg')) ?>" alt="A calm, plant-filled coffee shop interior" loading="lazy"><span class="home-image-stamp">MADE WITH<br>A LITTLE HEART</span></div>
  <div class="home-story-copy"><span class="home-eyebrow">More than your daily coffee</span><h2>A good cup can make an ordinary day feel special.</h2><p>We believe coffee is more than a drink. It is a pause between busy moments, a reason to catch up, and a small comfort you can look forward to.</p><p>That is why we focus on good ingredients, careful preparation, and friendly service—one cup at a time.</p><a class="home-text-link" href="#visit">Get to know us <span aria-hidden="true">↗</span></a></div>
</section>

<section class="home-rewards-section" id="rewards">
  <div class="home-rewards-wrap">
    <div class="home-rewards-copy"><span class="home-eyebrow">Your coffee routine, rewarded</span><h2>Every cup brings you closer to a free one.</h2><p>Your favorite coffee should give a little something back. Join the SIP &amp; SOUL Rewards Club, collect a stamp with each qualifying purchase, and enjoy a treat on us.</p><p class="home-eligibility-note"><?= e($eligibilityNote) ?></p>
      <?php if ($campaignStart || $campaignEnd): ?><p class="home-campaign-note">Offer dates: <?= e($campaignStart ?: 'Start date to be confirmed') ?> — <?= e($campaignEnd ?: 'End date to be confirmed') ?></p><?php endif; ?>
      <a class="home-button home-button-orange" href="<?= e($clubLink) ?>"><?= e($clubLabel) ?> <span aria-hidden="true">→</span></a>
    </div>
    <article class="home-sample-card" aria-label="Sample loyalty card: 6 of 9 purchase stamps collected">
      <div class="home-sample-card-top"><div><span>SIP &amp; SOUL REWARDS</span><h3>Good coffee.<br>Great rewards.</h3></div><span class="home-card-mark" aria-hidden="true">S&amp;S</span></div>
      <p class="home-card-rule">BUY <?= $goal ?> QUALIFYING DRINKS<br><b>GET YOUR NEXT DRINK ON US</b></p>
      <div class="home-stamp-grid" aria-hidden="true">
        <?php for ($stamp = 0; $stamp < $goal; $stamp++): ?><span class="<?= $stamp < 6 ? 'is-earned' : '' ?>"><?= $stamp < 6 ? '✦' : sprintf('%02d', $stamp + 1) ?></span><?php endfor; ?>
        <span class="is-reward">FREE<br>DRINK</span>
      </div>
      <div class="home-card-progress"><span>Sample progress</span><b>6 of <?= $goal ?> stamps collected</b></div>
      <small class="home-sample-label">SAMPLE CARD · FOR PREVIEW ONLY</small>
    </article>
  </div>
  <div class="home-how-wrap">
    <div class="home-how-heading"><span class="home-eyebrow">Easy as one, two, brew</span><h2>Good things come to regulars.</h2></div>
    <div class="home-steps">
      <article><span>01</span><h3>Join</h3><p>Create a free account with your name, email, phone, and password.</p></article>
      <article><span>02</span><h3>Collect</h3><p>Show your member QR code for a qualifying purchase. A team member confirms it and adds your stamp.</p></article>
      <article><span>03</span><h3>Redeem</h3><p>Once all <?= $goal ?> qualifying stamps are collected, redeem your free drink at the counter.</p></article>
    </div>
  </div>
</section>

<section class="home-benefits-section">
  <div class="home-section-wrap"><div class="home-section-heading"><div><span class="home-eyebrow home-eyebrow-light">A few more reasons to come back</span><h2>Little things.<br>Big good mood.</h2></div><p>Your card keeps the good parts of every visit close by.</p></div>
    <div class="home-benefit-grid">
      <article><span>✦</span><h3>A free drink</h3><p>Your <?= $goal + 1 ?>th qualifying drink is on us, once your stamps are complete.</p></article>
      <article><span>✳</span><h3>Member-only treats</h3><p>When the café has a member offer, you can find it in your account.</p></article>
      <article><span>↗</span><h3>Your progress, in one place</h3><p>Check your stamps, reward status, and visit history whenever you like.</p></article>
    </div>
  </div>
</section>

<section class="home-voices-section">
  <div class="home-voices-intro"><span class="home-eyebrow">Kind words, shared over coffee</span><h2>Moments worth<br>coming back for.</h2><p>Sample content in development. We’ll add real customer reviews when they’re provided.</p></div>
  <div class="home-quote-list"><blockquote><span aria-hidden="true">“</span><p>The perfect stop for my morning coffee. Great flavor and friendly service.</p><footer>Sample review · placeholder</footer></blockquote><blockquote><span aria-hidden="true">“</span><p>I love being able to track my stamps and know how close I am to my next free drink.</p><footer>Sample review · placeholder</footer></blockquote></div>
</section>

<section class="home-final-cta" id="visit">
  <div><span class="home-eyebrow">Good coffee. Good moments. Great rewards.</span><h2>Your next favorite cup is closer than you think.</h2><p>Come by for a good cup, and let every visit bring you closer to a little reward.</p><div class="home-hero-actions"><a class="home-button home-button-orange" href="#coffee">View the menu <span aria-hidden="true">↗</span></a><a class="home-button home-button-outline" href="<?= e($clubLink) ?>"><?= e($navUser ? $clubLabel : 'Join rewards') ?></a></div></div>
  <span class="home-final-decoration" aria-hidden="true">SIP<br>&amp;<br>SOUL</span>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
