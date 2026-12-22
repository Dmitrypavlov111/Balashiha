<?php
/** Страница «Заказ создан». Ожидает: $order, $answers, $created */
?>
<section class="section">
  <div class="container narrow">
    <div class="success-card">
      <span class="success-icon"><?= icon('check', 'icon') ?></span>
      <h1>Заказ №<?= (int)$order['id'] ?> принят!</h1>
      <?php if ($created): ?>
        <p>Мастера по услуге «<?= e($order['category_name']) ?>» получат вашу заявку. Первые предложения обычно приходят в течение часа.</p>
      <?php endif; ?>

      <dl class="order-facts">
        <div><dt>Услуга</dt><dd><?= e($order['category_name']) ?></dd></div>
        <div><dt>Район</dt><dd><?= e($order['district']) ?></dd></div>
        <?php if ($order['desired_date']): ?>
          <div><dt>Дата</dt><dd><?= ru_date($order['desired_date']) ?></dd></div>
        <?php endif; ?>
        <?php if ($order['budget']): ?>
          <div><dt>Бюджет</dt><dd><?= money((int)$order['budget']) ?></dd></div>
        <?php endif; ?>
        <div><dt>Статус</dt><dd><span class="badge badge--open">открыт — ждём отклики</span></dd></div>
      </dl>

      <?php if ($answers): ?>
        <h2 class="h3">Ваши ответы</h2>
        <dl class="order-facts">
          <?php foreach ($answers as $label => $answer): ?>
            <?php if ($answer !== ''): ?>
              <div><dt><?= e($label) ?></dt><dd><?= e($answer) ?></dd></div>
            <?php endif; ?>
          <?php endforeach; ?>
        </dl>
      <?php endif; ?>

      <?php if (mb_strlen((string)$order['description']) > 0): ?>
        <h2 class="h3">Описание</h2>
        <p><?= nl2br(e($order['description'])) ?></p>
      <?php endif; ?>

      <div class="success-actions">
        <a class="btn btn--primary" href="/account">Смотреть отклики в личном кабинете <?= icon('arrow', 'icon icon--inline') ?></a>
        <a class="btn btn--ghost" href="/">На главную</a>
      </div>
    </div>
  </div>
</section>
