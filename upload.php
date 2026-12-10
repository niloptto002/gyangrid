
<?php
require_once __DIR__ . '/includes/functions.php';

$me = require_login();

$errors = [];

$old = [
    'department_id' => (string) ($me['department_id'] ?? ''),
    'course_id' => '',
    'title' => '',
    'topic' => '',
    'resource_type' => '',
    'exam_year' => '',
    'description' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    foreach ($old as $k => $_) {
        $old[$k] = post($k);
    }

    if ($old['title'] === '') {
        $errors[] = "Title can't be empty.";
    }

    if (
        post('department_id') === '__custom' &&
        post('custom_department') === ''
    ) {
        $errors[] = 'Enter your department name.';
    }

    if (
        $old['course_id'] !== '__custom' &&
        !Database::one(
            'SELECT id FROM courses WHERE id = ?',
            [(int) $old['course_id']]
        )
    ) {
        $errors[] = 'Please choose a course.';
    }

    if (
        $old['course_id'] === '__custom' &&
        (
            post('new_course_code') === '' ||
            post('new_course_title') === '' ||
            (int) post('new_course_semester') < 1 ||
            (int) post('new_course_semester') > 12
        )
    ) {
        $errors[] = 'Enter a course code, course name and semester (1–12).';
    }

    if (!isset(Resource::TYPES[$old['resource_type']])) {
        $errors[] = 'Please choose a resource type.';
    }

    $year = $old['exam_year'] !== ''
        ? (int) $old['exam_year']
        : null;

    if (
        $year !== null &&
        ($year < 1990 || $year > (int) date('Y'))
    ) {
        $errors[] = 'Enter a valid year.';
    }

    $info = null;

    if (!$errors) {
        [$info, $err] = save_upload(
            $_FILES['file'] ?? [],
            __DIR__ . '/uploads/resources',
            ALLOWED_DOCS
        );

        if ($err) {
            $errors[] = $err;
        }
    }

    if (
        !$errors &&
        Database::value(
            'SELECT COUNT(*) FROM resources WHERE file_hash = ?',
            [$info['hash']]
        )
    ) {
        @unlink(
            __DIR__ . '/uploads/resources/' . $info['path']
        );

        $errors[] = 'This file has already been uploaded.';
    }

    if (!$errors) {
        $deptId = resolve_department(
            post('department_id'),
            post('custom_department')
        );

        $courseId = resolve_course(
            $old['course_id'],
            (int) ($deptId ?? 0),
            post('new_course_code'),
            post('new_course_title'),
            post('new_course_semester')
        );

        if (!$courseId) {
            $errors[] = 'Choose a department and a valid course.';
        }
    }

    if (!$errors) {
        $id = Resource::create([
            'user_id' => $me['id'],
            'course_id' => $courseId,
            'title' => $old['title'],
            'description' => $old['description'] ?: null,
            'topic' => $old['topic'] ?: null,
            'resource_type' => $old['resource_type'],
            'exam_year' => $year,
            'file_path' => $info['path'],
            'file_name' => $info['original'],
            'file_size' => $info['size'],
            'file_hash' => $info['hash']
        ]);

        foreach (
            Database::all("SELECT id FROM users WHERE role = 'admin'")
            as $a
        ) {
            notify(
                (int) $a['id'],
                'New resource waiting for review: ' . $old['title']
            );
        }

        flash(
            'success',
            'Uploaded! An admin will review it before it goes public.'
        );

        redirect('my-uploads.php');
    }
}

$pageTitle = 'Upload resource';

require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">

        <h1 class="h3 mb-3">Upload a resource</h1>

        <?php foreach ($errors as $er): ?>
            <div class="alert alert-danger py-2">
                <?= e($er) ?>
            </div>
        <?php endforeach; ?>

        <form
            class="card card-body shadow-sm"
            method="post"
            enctype="multipart/form-data"
            novalidate
            data-validate
        >

            <?= csrf_field() ?>

            <?php
            $showFile = true;
            include __DIR__ . '/includes/resource_form.php';
            ?>

            <button class="btn btn-primary mt-2">
                <i class="bi bi-cloud-arrow-up me-1"></i>
                Upload for review
            </button>

        </form>

    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
