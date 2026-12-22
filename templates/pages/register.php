<?php
/** Регистрация. Ожидает: $errors, $old, $categories */
$role = ($_GET['role'] ?? $old['role'] ?? 'client') === 'master' ? 'master' : 'client';
$err = fn(string $k): string => !empty($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$selCats = array_map('intval', (array)($old['categories'] ?? []));
?>
<section class="section">
  <div class="container auth-wrap auth-wrap--wide">
    <form class="auth-card" method="post" action="/register">
      <?= csrf_field() ?>
      <input type="hidden" name="role" value="<?= e($role) ?>">
      <h1>Регистрация</h1>

      <div class="role-switch" role="tablist">
        <a class="role-tab <?= $role === 'client' ? 'role-tab--active' : '' ?>" href="/register?role=client">Я заказчик</a>
        <a class="role-tab <?= $role === 'master' ? 'role-tab--active' : '' ?>" href="/register?role=master">Я мастер</a>
      </div>

      <label class="field">
        <span class="field-label">Имя</span>
        <input type="text" name="name" required value="<?= e($old['name'] ?? '') ?>" placeholder="<?= $role === 'master' ? 'Как к вам обращаться клиентам' : 'Ваше имя' ?>">
        <?= $err('name') ?>
      </label>

      <label class="field">
        <span class="field-label">Телефон</span>
        <input type="tel" name="phone" required placeholder="+7 (___) ___-__-__" inputmode="tel" data-phone-mask value="<?= e($old['phone'] ?? '') ?>">
        <?= $err('phone') ?>
      </label>

      <div class="field-row">
        <label class="field">
          <span class="field-label">Пароль</span>
          <input type="password" name="password" required placeholder="минимум 6 символов">
          <?= $err('password') ?>
        </label>
        <label class="field">
          <span class="field-label">Повторите пароль</span>
          <input type="password" name="password2" required placeholder="ещё раз">
          <?= $err('password2') ?>
        </label>
      </div>

      <?php if ($role === 'master'): ?>
        <fieldset class="field">
          <span class="field-label">В каких услугах работаете?</span>
          <div class="check-grid">
            <?php foreach ($categories as $c): ?>
              <label class="check">
                <input type="checkbox" name="categories[]" value="<?= (int)$c['id'] ?>" <?= in_array((int)$c['id'], $selCats, true) ? 'checked' : '' ?>>
                <span><?= e($c['name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
          <?= $err('categories') ?>
        </fieldset>

        <label class="field">
          <span class="field-label">Пара слов о себе <span class="muted">(необязательно, можно позже)</span></span>
          <textarea name="about" rows="3" placeholder="Стаж, чем занимаетесь, что умеете"><?= e($old['about'] ?? '') ?></textarea>
        </label>
      <?php endif; ?>

      <button class="btn btn--primary btn--block btn--lg" type="submit"><?= $role === 'master' ? 'Стать мастером' : 'Зарегистрироваться' ?></button>
      <p class="muted center">Уже есть аккаунт? <a href="/login">Войти</a></p>
    </form>
  </div>
</section>
