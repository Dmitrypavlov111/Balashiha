<?php /** Сброс пароля по коду. Ожидает: $errors, $phone, $debug */ ?>
<section class="section">
  <div class="container auth-wrap">
    <form class="auth-card" method="post" action="/reset-password">
      <?= csrf_field() ?>
      <h1>Новый пароль</h1>
      <?php foreach (['phone' => 'phone', 'code' => 'code', 'password' => 'password', 'password2' => 'password2'] as $k => $lbl): ?>
        <?php if (!empty($errors[$k])): ?><div class="flash flash--error"><?= e($errors[$k]) ?></div><?php endif; ?>
      <?php endforeach; ?>

      <?php if (!empty($debug)): ?>
        <div class="flash flash--warn">Режим разработки: ваш код — <b><?= e((string)$debug) ?></b>. В бою код придёт по SMS/e-mail.</div>
      <?php endif; ?>

      <label class="field">
        <span class="field-label">Телефон</span>
        <input type="tel" name="phone" required value="<?= e($phone ?? '') ?>" placeholder="+7 (___) ___-__-__" inputmode="tel" data-phone-mask>
      </label>
      <label class="field">
        <span class="field-label">Код из SMS</span>
        <input type="text" name="code" required inputmode="numeric" pattern="\d{6}" maxlength="6" placeholder="6 цифр">
      </label>
      <label class="field">
        <span class="field-label">Новый пароль</span>
        <input type="password" name="password" required minlength="10" placeholder="Минимум 10 символов, буквы и цифры">
      </label>
      <label class="field">
        <span class="field-label">Повторите пароль</span>
        <input type="password" name="password2" required minlength="10">
      </label>
      <button class="btn btn--primary btn--block btn--lg" type="submit">Сохранить пароль</button>
      <p class="muted center"><a href="/login">Вернуться ко входу</a></p>
    </form>
  </div>
</section>
