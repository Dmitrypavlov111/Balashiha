<?php
/**
 * Мастер-форма заказа (одна страница: категория → вопросы → детали).
 * Ожидает: $categories, $category (или null), $questions, $errors, $old
 */
$err = fn(string $k): string => !empty($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$val = fn(string $k) => e((string)($old[$k] ?? ''));
?>
<section class="page-head">
  <div class="container">
    <nav class="breadcrumbs" aria-label="Путь по сайту">
      <a href="/">Главная</a><span>/</span><span>Оформить заказ</span>
    </nav>
    <h1>Оформить заказ</h1>
    <p class="muted">Ответьте на несколько вопросов — мастера Балашихи увидят заявку и предложат свои цены.</p>
  </div>
</section>

<section class="section section--flush">
  <div class="container wizard-wrap">
    <form class="wizard-form" method="post" action="/order" novalidate>
      <?= csrf_field() ?>

      <fieldset class="form-step">
        <legend><span class="step-num">1</span> Категория услуги</legend>
        <?php if ($category): ?>
          <input type="hidden" name="category_slug" value="<?= e($category['slug']) ?>">
          <div class="selected-cat">
            <?= icon($category['icon'], 'icon icon--cat') ?>
            <strong><?= e($category['name']) ?></strong>
            <a class="link-more" href="/order">изменить</a>
          </div>
        <?php else: ?>
          <label class="field">
            <span class="field-label">Выберите услугу</span>
            <select name="category_slug" required>
              <option value="" disabled <?= empty($old['category_slug']) ? 'selected' : '' ?>>Выберите из списка</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= e($c['slug']) ?>" <?= ($old['category_slug'] ?? '') === $c['slug'] ? 'selected' : '' ?>>
                  <?= e($c['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?= $err('category_slug') ?>
          </label>
        <?php endif; ?>
      </fieldset>

      <?php if ($category && $questions): ?>
        <fieldset class="form-step">
          <legend><span class="step-num">2</span> Пара уточняющих вопросов</legend>
          <?php foreach ($questions as $q): ?>
            <?php $qk = 'q_' . $q['key']; ?>
            <?php if (($q['type'] ?? '') === 'select'): ?>
              <label class="field">
                <span class="field-label"><?= e($q['label']) ?></span>
                <select name="<?= e($qk) ?>">
                  <option value="" disabled <?= empty($old[$qk]) ? 'selected' : '' ?>>Выберите</option>
                  <?php foreach ($q['options'] as $opt): ?>
                    <option value="<?= e($opt) ?>" <?= ($old[$qk] ?? '') === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                  <?php endforeach; ?>
                </select>
                <?= $err($qk) ?>
              </label>
            <?php else: ?>
              <label class="field">
                <span class="field-label"><?= e($q['label']) ?></span>
                <input type="text" name="<?= e($qk) ?>" value="<?= $val($qk) ?>" placeholder="Например: 45">
                <?= $err($qk) ?>
              </label>
            <?php endif; ?>
          <?php endforeach; ?>
        </fieldset>
      <?php endif; ?>

      <fieldset class="form-step">
        <legend><span class="step-num"><?= $category && $questions ? 3 : 2 ?></span> Детали и контакты</legend>

        <label class="field">
          <span class="field-label">Опишите задачу</span>
          <textarea name="description" rows="4" required placeholder="Например: протекает смеситель на кухне, нужна замена, квартира на 3 этаже"><?= $val('description') ?></textarea>
          <?= $err('description') ?>
        </label>

        <div class="field-row">
          <label class="field">
            <span class="field-label">Район</span>
            <select name="district" required>
              <option value="" disabled <?= empty($old['district']) ? 'selected' : '' ?>>Выберите район</option>
              <?php foreach (DISTRICTS as $d): ?>
                <option value="<?= e($d) ?>" <?= ($old['district'] ?? '') === $d ? 'selected' : '' ?>><?= e($d) ?></option>
              <?php endforeach; ?>
            </select>
            <?= $err('district') ?>
          </label>

          <label class="field">
            <span class="field-label">Желаемая дата</span>
            <input type="date" name="desired_date" value="<?= $val('desired_date') ?>">
          </label>
        </div>

        <div class="field-row">
          <label class="field">
            <span class="field-label">Ваше имя</span>
            <input type="text" name="name" value="<?= $val('name') ?>" required placeholder="Имя">
            <?= $err('name') ?>
          </label>

          <label class="field">
            <span class="field-label">Телефон</span>
            <input type="tel" name="phone" value="<?= $val('phone') ?>" required placeholder="+7 (___) ___-__-__" inputmode="tel" data-phone-mask>
            <?= $err('phone') ?>
          </label>
        </div>

        <label class="field">
          <span class="field-label">Бюджет, ₽ <span class="muted">(необязательно)</span></span>
          <input type="number" name="budget" min="0" step="100" value="<?= $val('budget') ?>" placeholder="Например: 2000">
        </label>
      </fieldset>

      <button class="btn btn--primary btn--lg" type="submit">Разместить заказ <?= icon('arrow', 'icon icon--inline') ?></button>
      <p class="muted small">Нажимая кнопку, вы соглашаетесь на обработку персональных данных. Мастера увидят только ваше имя и телефон.</p>
    </form>

    <aside class="wizard-aside">
      <div class="sticky-card">
        <h2 class="h3">Что дальше?</h2>
        <ol class="steps-list steps-list--compact">
          <li><span class="step-num">1</span><div><strong>Заявка уходит мастерам</strong><p>Подходящие специалисты получат уведомление.</p></div></li>
          <li><span class="step-num">2</span><div><strong>Вы получаете предложения</strong><p>Обычно первые отклики приходят в течение часа.</p></div></li>
          <li><span class="step-num">3</span><div><strong>Выбираете и договариваетесь</strong><p>Смотрите отзывы и цены — и выбирайте лучшего.</p></div></li>
        </ol>
      </div>
    </aside>
  </div>
</section>
