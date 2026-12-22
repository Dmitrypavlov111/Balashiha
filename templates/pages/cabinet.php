<?php
/** Кабинет специалиста. Ожидает: $profile, $myCategories, $categories, $orders, $myResponses, $stats, $districts */
?>
<section class="page-head">
  <div class="container">
    <div class="page-head__row">
      <div><h1>Кабинет мастера</h1></div>
      <div class="stat-pills">
        <span class="pill"><?= (int)$stats['responses'] ?> <?= plural((int)$stats['responses'], 'отклик', 'отклика', 'откликов') ?></span>
        <span class="pill"><?= (int)$stats['reviews'] ?> <?= plural((int)$stats['reviews'], 'отзыв', 'отзыва', 'отзывов') ?></span>
        <a class="pill pill--link" href="/master/<?= (int)$_SESSION['user_id'] ?>">моя публичная анкета <?= icon('arrow', 'icon icon--inline') ?></a>
      </div>
    </div>
  </div>
</section>

<section class="section section--flush">
  <div class="container cabinet-layout">

    <div class="cabinet-main">
      <details class="profile-editor" <?= empty($profile['about']) ? 'open' : '' ?>>
        <summary>
          <h2 class="h3">Моя анкета</h2>
          <span class="muted"><?= $profile['about'] ? 'заполнена' : 'заполните, чтобы клиенты вас выбирали' ?></span>
        </summary>
        <form class="editor-form" method="post" action="/cabinet/profile">
          <?= csrf_field() ?>

          <label class="field">
            <span class="field-label">О себе</span>
            <textarea name="about" rows="4" placeholder="Стаж, специализация, чем отличаетесь"><?= e($profile['about'] ?? '') ?></textarea>
          </label>

          <div class="field-row">
            <label class="field">
              <span class="field-label">Цена от, ₽</span>
              <input type="number" name="price_from" min="0" step="100" value="<?= e((string)($profile['price_from'] ?? '')) ?>" placeholder="1000">
            </label>
            <label class="field">
              <span class="field-label">Опыт, лет</span>
              <input type="number" name="experience_years" min="0" max="60" value="<?= e((string)($profile['experience_years'] ?? '')) ?>" placeholder="5">
            </label>
          </div>

          <fieldset class="field">
            <span class="field-label">Районы выезда</span>
            <div class="check-grid check-grid--cols">
              <?php $selD = array_map('trim', explode(',', (string)($profile['districts'] ?? ''))); ?>
              <?php foreach ($districts as $d): ?>
                <label class="check">
                  <input type="checkbox" name="districts[]" value="<?= e($d) ?>" <?= in_array($d, $selD, true) ? 'checked' : '' ?>>
                  <span><?= e($d) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>

          <fieldset class="field">
            <span class="field-label">Категории услуг</span>
            <div class="check-grid">
              <?php foreach ($categories as $c): ?>
                <label class="check">
                  <input type="checkbox" name="categories[]" value="<?= (int)$c['id'] ?>" <?= in_array((int)$c['id'], $myCategories, true) ? 'checked' : '' ?>>
                  <span><?= e($c['name']) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>

          <button class="btn btn--primary" type="submit">Сохранить анкету</button>
        </form>
      </details>

      <div class="feed-block">
        <h2 class="h3">Новые заказы по моим услугам (<?= count($orders) ?>)</h2>
        <?php if (!$orders): ?>
          <p class="muted">Сейчас нет открытых заказов по вашим категориям. Загляните позже или расширьте список услуг в анкете.</p>
        <?php else: ?>
          <?php foreach ($orders as $o): ?>
            <?php
              $my = null;
              foreach ($myResponses as $r) { if ((int)$r['order_id'] === (int)$o['id']) { $my = $r; break; } }
            ?>
            <article class="order-card order-card--feed">
              <header class="order-card__head">
                <div>
                  <h3 class="order-card__title"><?= e($o['category_name']) ?></h3>
                  <p class="muted"><?= ru_date($o['created_at']) ?> · <?= e($o['district']) ?>
                    <?php if ($o['budget']): ?> · бюджет <?= money((int)$o['budget']) ?><?php endif; ?></p>
                </div>
              </header>
              <p class="order-card__desc"><?= nl2br(e($o['description'])) ?></p>
              <?php
                $ans = json_decode((string)$o['answers'], true) ?: [];
              ?>
              <?php if ($ans): ?>
                <ul class="answers-list">
                  <?php foreach ($ans as $label => $a): ?>
                    <?php if ($a !== ''): ?><li><span class="muted"><?= e($label) ?>:</span> <?= e($a) ?></li><?php endif; ?>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>

              <?php if ($my): ?>
                <p class="already-responded"><?= icon('check', 'icon icon--inline') ?> Вы откликнулись · <?= money($my['price'] !== null ? (int)$my['price'] : null) ?></p>
              <?php else: ?>
                <form class="respond-form" method="post" action="/cabinet/respond">
                  <?= csrf_field() ?>
                  <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                  <div class="respond-form__row">
                    <label class="field field--price">
                      <span class="field-label">Ваша цена, ₽</span>
                      <input type="number" name="price" min="0" step="100" placeholder="1500">
                    </label>
                    <label class="field field--grow">
                      <span class="field-label">Сообщение клиенту</span>
                      <input type="text" name="comment" required placeholder="Здравствуйте! Готов приехать сегодня, инструмент свой.">
                    </label>
                    <button class="btn btn--primary" type="submit">Откликнуться</button>
                  </div>
                </form>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <aside class="cabinet-aside">
      <div class="sticky-card">
        <h2 class="h3">Мои отклики</h2>
        <?php if (!$myResponses): ?>
          <p class="muted">Откликов пока не было.</p>
        <?php else: ?>
          <ul class="my-responses">
            <?php foreach (array_slice($myResponses, 0, 10) as $r): ?>
              <li>
                <span class="muted"><?= e($r['category_name']) ?> · <?= money($r['price'] !== null ? (int)$r['price'] : null) ?></span>
                <strong class="badge badge--<?= $r['order_status'] === 'open' ? 'open' : ($r['order_status'] === 'done' ? 'done' : 'work') ?>">
                  <?= $r['order_status'] === 'open' ? 'ждём клиента' : ($r['order_status'] === 'done' ? 'выполнен' : 'в работе') ?>
                </strong>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</section>
