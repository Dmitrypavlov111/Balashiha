<?php
/**
 * Категория услуг / все специалисты.
 * Ожидает: $category (или null), $masters, $questions
 */
?>
<section class="page-head">
  <div class="container">
    <nav class="breadcrumbs" aria-label="Путь по сайту">
      <a href="/">Главная</a><span>/</span><span><?= $category ? e($category['name']) : 'Все специалисты' ?></span>
    </nav>
    <div class="page-head__row">
      <div>
        <h1><?= $category ? e($category['name']) . ' в Балашихе' : 'Все специалисты Балашихи' ?></h1>
        <?php if ($category && $category['description']): ?>
          <p class="muted"><?= e($category['description']) ?></p>
        <?php endif; ?>
      </div>
      <a class="btn btn--primary" href="/order<?= $category ? '?category=' . e($category['slug']) : '' ?>">Оформить заказ <?= icon('arrow', 'icon icon--inline') ?></a>
    </div>
  </div>
</section>

<section class="section section--flush">
  <div class="container">
    <?php if ($questions): ?>
      <details class="wizard-hint">
        <summary>Что спросят при оформлении заказа?</summary>
        <ul class="hint-list">
          <?php foreach ($questions as $q): ?>
            <li><?= e($q['label']) ?></li>
          <?php endforeach; ?>
          <li>Описание задачи, район и желаемая дата</li>
        </ul>
      </details>
    <?php endif; ?>

    <?php if (!$masters): ?>
      <div class="empty-state">
        <?= icon('spark', 'icon icon--big') ?>
        <h3>Пока нет специалистов <?= $category ? 'в этой категории' : '' ?></h3>
        <p>Оформите заказ — оповестим мастеров, как только появится заявка.</p>
        <a class="btn btn--primary" href="/order<?= $category ? '?category=' . e($category['slug']) : '' ?>">Оформить заказ</a>
      </div>
    <?php else: ?>
      <p class="muted"><?= count($masters) ?> <?= plural(count($masters), 'специалист', 'специалиста', 'специалистов') ?></p>
      <div class="masters-grid">
        <?php foreach ($masters as $m): ?>
          <?php \App\Core\View::partial('master-card', ['m' => $m]); ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
