<?php /** Вход. Ожидает: $errors, $old */ ?>
<section class="section">
  <div class="container auth-wrap">
    <form class="auth-card" method="post" action="/login">
      <?= csrf_field() ?>
      <h1>Вход</h1>
      <?php if (!empty($errors['phone'])): ?><div class="flash flash--error"><?= e($errors['phone']) ?></div><?php endif; ?>

      <label class="field">
        <span class="field-label">Телефон</span>
        <input type="tel" name="phone" required placeholder="+7 (___) ___-__-__" inputmode="tel" data-phone-mask value="<?= e($old['phone'] ?? '') ?>">
      </label>
      <label class="field">
        <span class="field-label">Пароль</span>
        <input type="password" name="password" required placeholder="••••••••">
      </label>

      <button class="btn btn--primary btn--block btn--lg" type="submit">Войти</button>
      <p class="muted center"><a href="/forgot-password">Забыли пароль?</a></p>
      <p class="muted center">Нет аккаунта? <a href="/register">Зарегистрироваться</a></p>
    </form>
  </div>
</section>
