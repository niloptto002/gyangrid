<?php
$pageTitle = 'Browse resources';
require __DIR__ . '/includes/header.php';
$f = [
  'q' => trim((string) ($_GET['q'] ?? '')), 'department' => (string) ($_GET['department'] ?? ''),
  'course' => trim((string) ($_GET['course'] ?? '')), 'semester' => (string) ($_GET['semester'] ?? ''),
  'type' => (string) ($_GET['type'] ?? ''), 'sort' => (string) ($_GET['sort'] ?? 'new'),
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$per = 10;
[$rows, $total] = Resource::list($f, ['status' => 'approved', 'viewer' => (int) ($me['id'] ?? 0)], $page, $per);
$pages = (int) ceil($total / $per);
?>
<h1 class="h3 mb-3">Browse resources</h1>
<form class="card card-body shadow-sm mb-4" method="get">
  <div class="row g-2">
    <div class="col-12 col-md-4"><input class="form-control" name="q" placeholder="Search title, topic..." value="<?= e($f['q']) ?>"></div>
    <div class="col-6 col-md-4"><select class="form-select" name="department"><option value="">All departments</option>
      <?php foreach (departments() as $d): ?><option value="<?= (int) $d['id'] ?>" <?= (string) $d['id'] === $f['department'] ? 'selected' : '' ?>><?= e($d['code']) ?> - <?= e($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-6 col-md-4"><input class="form-control" name="course" placeholder="Course code (e.g. CSE-301)" value="<?= e($f['course']) ?>"></div>
    <div class="col-4 col-md-2"><input class="form-control" type="number" min="1" max="12" name="semester" placeholder="Semester" value="<?= e($f['semester']) ?>"></div>
    <div class="col-8 col-md-4"><select class="form-select" name="type"><option value="">All types</option>
      <?php foreach (Resource::TYPES as $k => $label): ?><option value="<?= e($k) ?>" <?= $k === $f['type'] ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="col-6 col-md-3"><select class="form-select" name="sort">
      <option value="new" <?= $f['sort'] === 'new' ? 'selected' : '' ?>>Newest</option>
      <option value="rating" <?= $f['sort'] === 'rating' ? 'selected' : '' ?>>Top rated</option>
      <option value="downloads" <?= $f['sort'] === 'downloads' ? 'selected' : '' ?>>Most downloaded</option></select></div>
    <div class="col-6 col-md-3 d-flex gap-2"><button class="btn btn-primary flex-fill">Search</button><a class="btn btn-outline-secondary" href="<?= url('browse.php') ?>">Reset</a></div>
  </div>
</form>
<p class="text-muted small"><?= $total ?> resource<?= $total === 1 ? '' : 's' ?> found</p>
<div class="row g-3">
  <?php foreach ($rows as $r) { include __DIR__ . '/includes/resource_card.php'; } ?>
  <?php if (!$rows): ?><div class="text-center text-muted py-5">No resources match your search. Try removing a filter.</div><?php endif; ?>
</div>
<?= pagination($page, $pages) ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
