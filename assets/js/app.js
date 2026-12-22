/* Услуги Балашихи — клиентские скрипты */
(function () {
  'use strict';

  /* Мобильное меню */
  var toggle = document.getElementById('nav-toggle');
  var nav = document.getElementById('main-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  /* Маска телефона +7 (___) ___-__-__
     Важно: не подставляем цифры, которых не ввёл пользователь,
     иначе посимвольный ввод даст двойную семёрку (+7 + введённая 7). */
  document.querySelectorAll('[data-phone-mask]').forEach(function (input) {
    input.addEventListener('input', function () {
      var raw = input.value;
      var d = raw.replace(/\D/g, '');
      if (!d) { input.value = raw.charAt(0) === '+' ? '+' : ''; return; }
      if (d.charAt(0) === '8') d = '7' + d.slice(1);
      else if (d.charAt(0) !== '7') d = '7' + d;
      d = d.slice(0, 11);
      var out = '+7';
      if (d.length > 1) out += ' (' + d.slice(1, 4);
      if (d.length >= 4) out += ') ' + d.slice(4, 7);
      if (d.length >= 7) out += '-' + d.slice(7, 9);
      if (d.length >= 9) out += '-' + d.slice(9, 11);
      input.value = d.length > 1 ? out : '+7';
    });
  });

  /* Плавное исчезновение флешей */
  document.querySelectorAll('.flash-stack .flash').forEach(function (el) {
    setTimeout(function () {
      el.style.transition = 'opacity .6s ease';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 650);
    }, 5000);
  });
})();
