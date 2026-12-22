<?php
/** Кабинет заказчика. Ожидает: $orders */
$statusBadge = [
    'open'        => '<span class="badge badge--open">открыт</span>',
    'in_progress' => '<span class="badge badge--work">в работе</span>',
    'done'        => '<span class="badge badge--done">выполнен</span>',
    'cancelled'   => '<span class="badge badge--muted">отменён</span>',
];
?>
<section class="page-head">
  <div class="container">
    <div class="page-head__row">
      <div><h1>Мои заказы</h1></div>
      <a class="btn btn--primary" href="/order">Новый заказ <?= icon('arrow', 'icon icon--inline') ?></a>
    </div>
  </div>
</section>

<section class="section section--flush">
  <div class="container">
    <?php if (!$orders): ?>
      <div class="empty-state">
        <?= icon('spark', 'icon icon--big') ?>
        <h3>Пока нет заказов</h3>
        <p>Опишите задачу — и мастера Балашихи предложат свои услуги.</p>
        <a class="btn btn--primary" href="/order">Оформить первый заказ</a>
      </div>
    <?php else: ?>
      <div class="orders-list">
        <?php foreach ($orders as $o): ?>
          <article class="order-card">
            <header class="order-card__head">
              <div>
                <h2 class="order-card__title">Заказ №<?= (int)$o['id'] ?> · <?= e($o['category_name']) ?></h2>
                <p class="muted"><?= ru_date($o['created_at']) ?> · <?= e($o['district']) ?>
                  <?php if ($o['budget']): ?> · бюджет <?= money((int)$o['budget']) ?><?php endif; ?></p>
              </div>
              <?= $statusBadge[$o['status']] ?? '' ?>
            </header>

            <p class="order-card__desc"><?= nl2br(e(mb_strimwidth((string)$o['description'], 0, 220, '…'))) ?></p>

            <?php if ($o['status'] === 'open'): ?>
              <h3 class="h4">Отклики мастеров (<?= count($o['responses']) ?>)</h3>
              <?php if (!$o['responses']): ?>
                <p class="muted">Пока нет откликов — они появятся здесь, как только мастера ответят.</p>
              <?php else: ?>
                <div class="responses-list">
                  <?php foreach ($o['responses'] as $r): ?>
                    <div class="response-row">
                      <?= avatar_html($r['master_name'], 'avatar avatar--sm') ?>
                      <div class="response-row__body">
                        <strong><?= e($r['master_name']) ?></strong>
                        <p><?= nl2br(e($r['comment'])) ?></p>
                      </div>
                      <div class="response-row__side">
                        <span class="price"><?= money($r['price'] !== null ? (int)$r['price'] : null) ?></span>
                        <form method="post" action="/account/pick" onsubmit="return confirm('Выбрать этого мастера? Остальные отклики будут скрыты.');">
                          <?= csrf_field() ?>
                          <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                          <input type="hidden" name="master_id" value="<?= (int)$r['master_id'] ?>">
                          <button class="btn btn--primary btn--sm" type="submit">Выбрать</button>
                        </form>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            <?php endif; ?>

            <?php if ($o['status'] === 'in_progress' || $o['status'] === 'done'): ?>
              <?php if ($o['review']): ?>
                <div class="my-review">
                  <h3 class="h4">Ваш отзыв</h3>
                  <div class="review-row">
                    <div class="review-row__head">
                      <?= stars_html((float)$o['review']['rating']) ?>
                      <span class="muted"><?= ru_date($o['review']['created_at']) ?></span>
                    </div>
                    <?php if ($o['review']['text']): ?><p><?= nl2br(e($o['review']['text'])) ?></p><?php endif; ?>
                  </div>
                </div>
              <?php elseif ($o['status'] === 'done'): ?>
                <form class="review-form" method="post" action="/account/review">
                  <?= csrf_field() ?>
                  <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                  <h3 class="h4">Оцените работу мастера</h3>
                  <div class="rate-input" role="radiogroup" aria-label="Оценка от 1 до 5">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                      <input type="radio" id="rate-<?= (int)$o['id'] ?>-<?= $i ?>" name="rating" value="<?= $i ?>">
                      <label for="rate-<?= (int)$o['id'] ?>-<?= $i ?>" title="<?= $i ?> из 5">★</label>
                    <?php endfor; ?>
                  </div>
                  <label class="field">
                    <span class="field-label">Комментарий <span class="muted">(необязательно)</span></span>
                    <textarea name="text" rows="2" placeholder="Как прошла работа?"></textarea>
                  </label>
                  <button class="btn btn--primary btn--sm" type="submit">Опубликовать отзыв</button>
                </form>
              <?php else: ?>
                <form class="inline-complete" method="post" action="/account/complete">
                  <?= csrf_field() ?>
                  <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                  <button class="btn btn--ghost btn--sm" type="submit">Отметить выполненным</button>
                </form>
              <?php endif; ?>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
