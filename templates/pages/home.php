<?php
/** Главная страница. Ожидает: $categories, $masters, $recentReviews, $stats */
?>

<section class="hero">
  <div class="container hero-inner">
    <div class="hero-copy">
      <p class="hero-kicker"><?= icon('pin', 'icon icon--inline') ?> Только Балашиха и рядом</p>
      <h1 class="hero-title">Нужен мастер?<br>Найдём <span class="underlined">проверенного</span> специалиста рядом с домом</h1>
      <p class="hero-sub">Сантехники, электрики, уборка, репетиторы и ещё <?= count($categories) ?> категорий. Опишите задачу — мастера сами откликнутся со своими ценами.</p>

      <form class="hero-search" action="/order" method="get" role="search">
        <label class="visually-hidden" for="hero-cat">Категория услуги</label>
        <select id="hero-cat" name="category" required>
          <option value="" selected disabled>Какая нужна услуга?</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= e($c['slug']) ?>"><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn--primary" type="submit">Найти мастера <?= icon('arrow', 'icon icon--inline') ?></button>
      </form>

      <div class="hero-chips">
        <span class="muted">Популярное:</span>
        <?php foreach (array_slice($categories, 0, 4) as $c): ?>
          <a class="chip" href="/uslugi/<?= e($c['slug']) ?>"><?= e($c['name']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <aside class="hero-panel" aria-label="Как это работает">
      <h2>Как это работает</h2>
      <ol class="steps-list">
        <li>
          <span class="step-num">1</span>
          <div><strong>Опишите задачу</strong><p>Ответьте на пару вопросов — это займёт минуту.</p></div>
        </li>
        <li>
          <span class="step-num">2</span>
          <div><strong>Мастера откликаются</strong><p>Получите предложения с ценами от специалистов Балашихи.</p></div>
        </li>
        <li>
          <span class="step-num">3</span>
          <div><strong>Выбираете лучшего</strong><p>Сравните рейтинг, отзывы и стоимость — и договоритесь о визите.</p></div>
        </li>
      </ol>
      <div class="hero-stats">
        <div><strong><?= (int)$stats['masters'] ?></strong><span>мастеров</span></div>
        <div><strong><?= (int)$stats['orders'] ?></strong><span>заказов</span></div>
        <div><strong><?= (int)$stats['reviews'] ?></strong><span>отзывов</span></div>
      </div>
    </aside>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Категории услуг</h2>
      <a class="link-more" href="/masters">Все специалисты <?= icon('arrow', 'icon icon--inline') ?></a>
    </div>
    <div class="cat-grid">
      <?php foreach ($categories as $c): ?>
        <a class="cat-card" href="/uslugi/<?= e($c['slug']) ?>">
          <span class="cat-card__icon"><?= icon($c['icon'], 'icon icon--cat') ?></span>
          <span class="cat-card__name"><?= e($c['name']) ?></span>
          <span class="cat-card__desc"><?= e($c['description']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($masters): ?>
<section class="section section--tinted">
  <div class="container">
    <div class="section-head">
      <h2>Лучшие мастера Балашихи</h2>
      <a class="link-more" href="/masters">Смотреть всех <?= icon('arrow', 'icon icon--inline') ?></a>
    </div>
    <div class="masters-grid">
      <?php foreach ($masters as $m): ?>
        <?php \App\Core\View::partial('master-card', ['m' => $m]); ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($recentReviews): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Последние отзывы</h2>
    </div>
    <div class="reviews-grid">
      <?php foreach ($recentReviews as $r): ?>
        <figure class="review-card">
          <div class="review-card__head">
            <?= stars_html((float)$r['rating']) ?>
          </div>
          <blockquote><?= e($r['text']) ?></blockquote>
          <figcaption>
            <span class="muted"><?= e($r['author_name']) ?></span>
            <span>о мастере <?= e($r['master_name']) ?></span>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section section--cta">
  <div class="container cta-inner">
    <div>
      <h2>Вы мастер или специалист?</h2>
      <p>Регистрируйтесь, заполняйте анкету и получайте заказы от жителей Балашихи. Первые клиенты — уже на этой неделе.</p>
    </div>
    <div class="cta-actions">
      <a class="btn btn--light btn--lg" href="/register?role=master">Стать мастером <?= icon('arrow', 'icon icon--inline') ?></a>
      <a class="btn btn--outline-light btn--lg" href="/masters">Как выглядит анкета</a>
    </div>
  </div>
</section>
