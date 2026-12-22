<?php $flashes = flash_get(); ?>
<?php if ($flashes): ?>
<div class="container flash-stack">
  <?php foreach ($flashes as $f): ?>
    <div class="flash flash--<?= e($f['type']) ?>" role="status">
      <?= $f['type'] === 'ok' ? icon('check', 'icon icon--inline') : '' ?>
      <?= $f['msg'] ?>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
