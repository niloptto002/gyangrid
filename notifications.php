<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_login();
$rows = Database::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50', [$me['id']]);
Database::run('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$me['id']]);
$pageTitle = 'Notifications';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-3">Notifications</h1>
<div class="list-group">
  <?php foreach ($rows as $n): ?>
    <div class="list-group-item <?= $n['is_read'] ? '' : 'list-group-item-primary' ?>"><?= e($n['message']) ?>
      <div class="small text-muted"><?= e(date('d M Y, H:i', strtotime($n['created_at']))) ?></div></div>
  <?php endforeach; ?>
  <?php if (!$rows): ?><div class="list-group-item text-muted">You have no notifications.</div><?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
