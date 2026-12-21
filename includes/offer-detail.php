<?php if (!$selectedOffer): ?>
  <section class="panel empty-state"><h1>Offer unavailable</h1><p>This offer could not be found.</p><a class="button button-dark" href="<?= e(url('pages/offers.php')) ?>">Back to promos</a></section>
<?php else: $promo = $selectedOffer['promo']; ?>
  <a class="quiet-link offer-back" href="<?= e(url('pages/offers.php')) ?>">← Back to promos</a>
  <article class="offer-detail">
    <div class="offer-detail-image"><img src="<?= e(url($promo['image_path'] ?: 'assets/images/promo-cover.svg')) ?>" alt=""></div>
    <div class="offer-detail-copy">
      <span class="eyebrow"><?= e(promo_offer_label($promo)) ?></span>
      <h1><?= e($promo['title']) ?></h1>
      <span class="member-offer-status"><?= e($selectedOffer['status']) ?></span>
      <h2>About this offer</h2>
      <p><?= nl2br(e($promo['description'] ?: 'A little something from the coffee club.')) ?></p>
      <?php if ($promo['offer_details']): ?><div class="offer-detail-terms"><h2>Offer details</h2><p><?= nl2br(e($promo['offer_details'])) ?></p></div><?php endif; ?>
      <p class="offer-detail-meta"><?= e(promo_frequency_label($promo)) ?> · <?= e($promo['start_date'] ?: 'Available now') ?><?= $promo['end_date'] ? ' — ' . e($promo['end_date']) : '' ?></p>
      <?php if (str_starts_with($selectedOffer['status'], 'Add your birthday')): ?>
        <a class="button button-outline" href="<?= e(url('pages/profile.php')) ?>">Add birthday</a>
      <?php elseif ($selectedOffer['can_redeem']): ?>
        <form method="post" action="<?= e(url('actions/issue-promo-qr.php')) ?>"<?= $issuedPromo ? ' data-confirm="Use this offer? It replaces your current promo code."' : '' ?>>
          <?= csrf_field() ?><input type="hidden" name="promo_id" value="<?= (int) $promo['id'] ?>">
          <button class="button button-dark" type="submit">Use offer <span aria-hidden="true">→</span></button>
        </form>
      <?php endif; ?>
    </div>
  </article>
<?php endif; ?>
