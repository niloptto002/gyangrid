<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_login();
$r = Database::one('SELECT * FROM resources WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
if (!$r || ((int) $r['user_id'] !== (int) $me['id'] && $me['role'] !== 'admin')) { require __DIR__ . '/404.php'; exit; }
$errors = [];
$old = ['course_id' => $r['course_id'], 'title' => $r['title'], 'topic' => (string) $r['topic'], 'resource_type' => $r['resource_type'],
        'exam_year' => (string) $r['exam_year'], 'description' => (string) $r['description']];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($old as $k => $_) { $old[$k] = post($k); }
    if ($old['title'] === '') { $errors[] = "Title can't be empty."; }
    if (!Database::one('SELECT id FROM courses WHERE id = ?', [(int) $old['course_id']])) { $errors[] = 'Please choose a course.'; }
    if (!isset(Resource::TYPES[$old['resource_type']])) { $errors[] = 'Please choose a resource type.'; }
    $year = $old['exam_year'] !== '' ? (int) $old['exam_year'] : null;
    if (!$errors) {
        Resource::update((int) $r['id'], ['course_id' => (int) $old['course_id'], 'title' => $old['title'], 'description' => $old['description'] ?: null,
            'topic' => $old['topic'] ?: null, 'resource_type' => $old['resource_type'], 'exam_year' => $year], $me['role'] !== 'admin');
        flash('success', $me['role'] === 'admin' ? 'Resource updated.' : 'Updated. It will be reviewed again before it is public.');
        redirect('my-uploads.php');
    }
}
$pageTitle = 'Edit resource';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-8">
  <h1 class="h3 mb-3">Edit resource</h1>
  <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form class="card card-body shadow-sm" method="post" novalidate data-validate>
    <?= csrf_field() ?>
    <?php $showFile = false; include __DIR__ . '/includes/resource_form.php'; ?>
    <div class="d-flex gap-2"><button class="btn btn-primary">Save</button><a class="btn btn-outline-secondary" href="<?= url('my-uploads.php') ?>">Cancel</a></div>
  </form>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
