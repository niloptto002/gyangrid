<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_login();
$errors = []; $old = ['course_id' => '', 'title' => '', 'topic' => '', 'resource_type' => '', 'exam_year' => '', 'description' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($old as $k => $_) { $old[$k] = post($k); }
    if ($old['title'] === '') { $errors[] = "Title can't be empty."; }
    if (!Database::one('SELECT id FROM courses WHERE id = ?', [(int) $old['course_id']])) { $errors[] = 'Please choose a course.'; }
    if (!isset(Resource::TYPES[$old['resource_type']])) { $errors[] = 'Please choose a resource type.'; }
    $year = $old['exam_year'] !== '' ? (int) $old['exam_year'] : null;
    if ($year !== null && ($year < 1990 || $year > (int) date('Y'))) { $errors[] = 'Enter a valid year.'; }
    $info = null;
    if (!$errors) {
        [$info, $err] = save_upload($_FILES['file'] ?? [], __DIR__ . '/uploads/resources', ALLOWED_DOCS);
        if ($err) { $errors[] = $err; }
    }
    if (!$errors && Database::value('SELECT COUNT(*) FROM resources WHERE file_hash = ?', [$info['hash']])) {
        @unlink(__DIR__ . '/uploads/resources/' . $info['path']);
        $errors[] = 'This file has already been uploaded.';
    }
    if (!$errors) {
        $id = Resource::create(['user_id' => $me['id'], 'course_id' => (int) $old['course_id'], 'title' => $old['title'],
            'description' => $old['description'] ?: null, 'topic' => $old['topic'] ?: null, 'resource_type' => $old['resource_type'],
            'exam_year' => $year, 'file_path' => $info['path'], 'file_name' => $info['original'], 'file_size' => $info['size'], 'file_hash' => $info['hash']]);
        foreach (Database::all("SELECT id FROM users WHERE role = 'admin'") as $a) { notify((int) $a['id'], 'New resource waiting for review: ' . $old['title']); }
        flash('success', 'Uploaded! An admin will review it before it goes public.');
        redirect('my-uploads.php');
    }
}
$pageTitle = 'Upload resource';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-8">
  <h1 class="h3 mb-3">Upload a resource</h1>
  <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form class="card card-body shadow-sm" method="post" enctype="multipart/form-data" novalidate data-validate>
    <?= csrf_field() ?>
    <?php $showFile = true; include __DIR__ . '/includes/resource_form.php'; ?>
    <button class="btn btn-primary mt-2">Upload for review</button>
  </form>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
