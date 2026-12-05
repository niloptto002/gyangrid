<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_login();
$pageTitle = 'My bookmarks';
require __DIR__ . '/includes/header.php';
$page = max(1, (int) ($_GET['page'] ?? 1)); $per = 10;
$f = ['q' => trim((string) ($_GET['q'] ?? ''))];
[$rows, $total] = Resource::list($f, ['bookmarkedBy' => $me['id'], 'status' => 'approved', 'viewer' => $me['id']], $page, $per);
?>
<h1 class="h3 mb-3">My bookmarks</h1>
<form class="mb-3" method="get"><div class="input-group"><input class="form-control" name="q" placeholder="Search bookmarks" value="<?= e($f['q']) ?>"><button class="btn btn-outline-secondary">Search</button></div></form>
<div class="row g-3" data-remove-on-unbookmark>
  <?php foreach ($rows as $r) { include __DIR__ . '/includes/resource_card.php'; } ?>
  <?php if (!$rows): ?><p class="text-muted text-center py-4">No bookmarks yet. Browse resources and tap the bookmark icon.</p><?php endif; ?>
</div>
<?= pagination($page, (int) ceil($total / $per)) ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
