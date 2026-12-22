<?php /** Админ-панель. Ожидает: $stats, $orders, $masters */ ?>
<section class="page-head">
  <div class="container"><h1>Администрирование</h1></div>
</section>

<section class="section section--flush">
  <div class="container">
    <div class="stat-grid">
      <div class="stat-card"><strong><?= (int)$stats['users'] ?></strong><span>пользователей</span></div>
      <div class="stat-card"><strong><?= (int)$stats['masters'] ?></strong><span>мастеров</span></div>
      <div class="stat-card"><strong><?= (int)$stats['orders'] ?></strong><span>заказов</span></div>
      <div class="stat-card"><strong><?= (int)$stats['open'] ?></strong><span>открыто</span></div>
      <div class="stat-card"><strong><?= (int)$stats['reviews'] ?></strong><span>отзывов</span></div>
    </div>

    <h2 class="h3">Мастера</h2>
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>Имя</th><th>Телефон</th><th>Категории</th><th>Проверен</th></tr></thead>
        <tbody>
          <?php foreach ($masters as $m): ?>
            <tr>
              <td><?= e($m['name']) ?></td>
              <td>+<?= e($m['phone']) ?></td>
              <td class="muted"><?= e($m['cats']) ?></td>
              <td>
                <form method="post" action="/admin/verify" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                  <input type="hidden" name="verified" value="<?= $m['is_verified'] ? 0 : 1 ?>">
                  <button class="badge badge--<?= $m['is_verified'] ? 'done' : 'muted' ?> badge--btn" type="submit">
                    <?= $m['is_verified'] ? 'да ✓' : 'нет' ?>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <h2 class="h3">Последние заказы</h2>
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>№</th><th>Клиент</th><th>Услуга</th><th>Район</th><th>Статус</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><?= (int)$o['id'] ?></td>
              <td><?= e($o['client_name']) ?><br><span class="muted">+<?= e($o['client_phone']) ?></span></td>
              <td><?= e($o['category_name']) ?></td>
              <td><?= e($o['district']) ?></td>
              <td>
                <form method="post" action="/admin/order-status" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                  <select name="status" onchange="this.form.submit()">
                    <?php foreach (['open' => 'открыт', 'in_progress' => 'в работе', 'done' => 'выполнен', 'cancelled' => 'отменён'] as $k => $v): ?>
                      <option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </td>
              <td class="muted"><?= ru_date($o['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
