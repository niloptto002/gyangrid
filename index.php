<?php
$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';
[$latest] = Resource::list([], ['status' => 'approved', 'viewer' => (int) ($me['id'] ?? 0)], 1, 6);
$stats = [
  'Resources' => (int) Database::value("SELECT COUNT(*) FROM resources WHERE status='approved'"),
  'Students'  => (int) Database::value("SELECT COUNT(*) FROM users WHERE status='active'"),
  'Courses'   => (int) Database::value('SELECT COUNT(*) FROM courses'),
];
?>
<section class="hero rounded-4 p-4 p-md-5 mb-4 text-center">
  <h1 class="display-5 fw-bold">GyanGrid</h1>
  <p class="lead mb-4">Learn together. Find faster. Notes, slides and past papers, all in one place.</p>
  <form class="row g-2 justify-content-center" action="<?= url('browse.php') ?>" method="get">
    <div class="col-12 col-md-7"><input class="form-control form-control-lg" name="q" placeholder="Search by title or topic..."></div>
    <div class="col-12 col-md-auto"><button class="btn btn-primary btn-lg w-100">Search</button></div>
  </form>
  <div class="row mt-4 g-3 justify-content-center">
    <?php foreach ($stats as $label => $n): ?>
      <div class="col-4 col-md-2"><div class="fs-3 fw-bold"><?= $n ?></div><div class="small text-muted"><?= e($label) ?></div></div>
    <?php endforeach; ?>
  </div>
</section>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h4 mb-0">Latest resources</h2><a href="<?= url('browse.php') ?>">View all</a>
</div>
<div class="row g-3">
  <?php foreach ($latest as $r) { include __DIR__ . '/includes/resource_card.php'; } ?>
  <?php if (!$latest): ?><p class="text-muted">No resources yet. <a href="<?= url('upload.php') ?>">Upload the first one!</a></p><?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
