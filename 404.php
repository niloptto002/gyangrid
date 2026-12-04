<?php
http_response_code(404);
$pageTitle = 'Page not found';
require __DIR__ . '/includes/header.php';
?>
<div class="text-center py-5">
  <div class="display-1 fw-bold text-primary">404</div>
  <h1 class="h4">We couldn't find that page.</h1>
  <p class="text-muted">The link may be broken or the page may have been removed.</p>
  <a class="btn btn-primary" href="<?= url('index.php') ?>">Back to Home</a>
  <a class="btn btn-outline-primary" href="<?= url('browse.php') ?>">Browse resources</a>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
