<?php /** Восстановление пароля: ввод телефона. Ожидает: $errors, $sent */ ?>
<section class="section">
  <div class="container auth-wrap">
    <form class="auth-card" method="post" action="/forgot-password">
      <?= csrf_field() ?>
      <h1>Восстановление пароля</h1>
      <?php if (!empty($errors['phone'])): ?><div class="flash flash--error"><?= e($errors['phone']) ?></div><?php endif; ?>

      <?php if ($sent): ?>
        <div class="flash flash--ok">Если этот телефон зарегистрирован, мы отправили код восстановления. Введите его на следующей странице.</div>
        <a class="btn btn--primary btn--block btn--lg" href="/reset-password">Ввести код</a>
      <?php else: ?>
        <p class="muted">Укажите телефон, который вы использовали при регистрации. Мы отправим код из 6 цифр.</p>
        <label class="field">
          <span class="field-label">Телефон</span>
          <input type="tel" name="phone" required placeholder="+7 (___) ___-__-__" inputmode="tel" data-phone-mask>
        </label>
        <button class="btn btn--primary btn--block btn--lg" type="submit">Получить код</button>
      <?php endif; ?>
      <p class="muted center"><a href="/login">Вернуться ко входу</a></p>
    </form>
  </div>
</section>
