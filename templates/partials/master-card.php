<?php
/** Карточка специалиста. Ожидает: $m — строка из Repo::masters() */
?>
<article class="master-card">
  <div class="master-card__top">
    <?= avatar_html($m['name']) ?>
    <div>
      <h3 class="master-card__name">
        <a href="/master/<?= (int)$m['id'] ?>"><?= e($m['name']) ?></a>
        <?php if (!empty($m['is_verified'])): ?>
          <span class="badge badge--verified" title="Проверенный специалист"><?= icon('shield', 'icon icon--inline') ?> проверен</span>
        <?php endif; ?>
      </h3>
      <div class="master-card__rating">
        <?= stars_html((float)$m['rating']) ?>
        <strong><?= number_format((float)$m['rating'], 1) ?></strong>
        <span class="muted">· <?= (int)$m['reviews_count'] ?> <?= plural((int)$m['reviews_count'], 'отзыв', 'отзыва', 'отзывов') ?></span>
      </div>
    </div>
  </div>
  <?php if (!empty($m['about'])): ?>
    <p class="master-card__about"><?= e(mb_strimwidth((string)$m['about'], 0, 160, '…')) ?></p>
  <?php endif; ?>
  <div class="master-card__meta">
    <?php if ($m['experience_years']): ?>
      <span>Опыт: <?= (int)$m['experience_years'] ?> <?= plural((int)$m['experience_years'], 'год', 'года', 'лет') ?></span>
    <?php endif; ?>
    <?php if ($m['districts']): ?>
      <span><?= icon('pin', 'icon icon--inline') ?> <?= e($m['districts']) ?></span>
    <?php endif; ?>
  </div>
  <div class="master-card__foot">
    <span class="price"><?= $m['price_from'] !== null ? 'от ' . money((int)$m['price_from']) : 'цена по договорённости' ?></span>
    <a class="btn btn--primary btn--sm" href="/master/<?= (int)$m['id'] ?>">Заказать <?= icon('arrow', 'icon icon--inline') ?></a>
  </div>
</article>
