<?php
/** Профиль специалиста. Ожидает: $master, $reviews */
?>
<section class="page-head">
  <div class="container">
    <nav class="breadcrumbs" aria-label="Путь по сайту">
      <a href="/">Главная</a><span>/</span><a href="/masters">Специалисты</a><span>/</span><span><?= e($master['name']) ?></span>
    </nav>
  </div>
</section>

<section class="section section--flush">
  <div class="container profile-layout">
    <div class="profile-main">
      <div class="profile-card">
        <div class="profile-card__top">
          <?= avatar_html($master['name'], 'avatar avatar--xl') ?>
          <div>
            <h1><?= e($master['name']) ?>
              <?php if ($master['is_verified']): ?>
                <span class="badge badge--verified"><?= icon('shield', 'icon icon--inline') ?> проверен</span>
              <?php endif; ?>
            </h1>
            <div class="master-card__rating">
              <?= stars_html((float)$master['rating']) ?>
              <strong><?= number_format((float)$master['rating'], 1) ?></strong>
              <span class="muted">· <?= (int)$master['reviews_count'] ?> <?= plural((int)$master['reviews_count'], 'отзыв', 'отзыва', 'отзывов') ?></span>
            </div>
            <p class="muted">на сервисе с <?= ru_date($master['created_at']) ?></p>
          </div>
        </div>

        <?php if ($master['about']): ?>
          <h2 class="h3">О себе</h2>
          <p><?= nl2br(e($master['about'])) ?></p>
        <?php endif; ?>

        <?php if ($master['categories']): ?>
          <h2 class="h3">Услуги</h2>
          <div class="chip-row">
            <?php foreach ($master['categories'] as $c): ?>
              <a class="chip" href="/uslugi/<?= e($c['slug']) ?>"><?= e($c['name']) ?></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <dl class="profile-facts">
          <?php if ($master['price_from'] !== null): ?>
            <div><dt>Цена</dt><dd>от <?= money((int)$master['price_from']) ?></dd></div>
          <?php endif; ?>
          <?php if ($master['experience_years']): ?>
            <div><dt>Опыт</dt><dd><?= (int)$master['experience_years'] ?> <?= plural((int)$master['experience_years'], 'год', 'года', 'лет') ?></dd></div>
          <?php endif; ?>
          <?php if ($master['districts']): ?>
            <div><dt>Районы</dt><dd><?= e($master['districts']) ?></dd></div>
          <?php endif; ?>
        </dl>
      </div>

      <div class="reviews-block">
        <h2 class="h3">Отзывы (<?= count($reviews) ?>)</h2>
        <?php if (!$reviews): ?>
          <p class="muted">Пока нет отзывов — станьте первым клиентом мастера.</p>
        <?php else: ?>
          <?php foreach ($reviews as $r): ?>
            <article class="review-row">
              <div class="review-row__head">
                <?= stars_html((float)$r['rating']) ?>
                <strong><?= e($r['author']) ?></strong>
                <span class="muted"><?= ru_date($r['created_at']) ?></span>
              </div>
              <p><?= nl2br(e($r['text'])) ?></p>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <aside class="profile-aside">
      <div class="sticky-card">
        <p class="price price--lg"><?= $master['price_from'] !== null ? 'от ' . money((int)$master['price_from']) : 'Цена по договорённости' ?></p>
        <p class="muted">Точную стоимость мастер назовёт после уточнения деталей.</p>
        <?php if ($master['categories']): ?>
          <a class="btn btn--primary btn--block" href="/order?category=<?= e($master['categories'][0]['slug']) ?>">Заказать услугу <?= icon('arrow', 'icon icon--inline') ?></a>
        <?php endif; ?>
        <p class="muted small"><?= icon('shield', 'icon icon--inline') ?> Оплата напрямую мастеру после выполнения работ</p>
      </div>
    </aside>
  </div>
</section>
