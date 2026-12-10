
<?php
require_once __DIR__ . '/includes/functions.php';

$me = require_login();
$errors = [];
$pwErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if (post('form') === 'info') {
        $name = post('name');
        $dept = post('department');
        $customDept = post('custom_department');
        $sem = post('semester');
        $theme = post('theme') === 'dark' ? 'dark' : 'light';

        if ($name === '') {
            $errors[] = "Name can't be empty.";
        }

        if ($dept === '__custom' && $customDept === '') {
            $errors[] = 'Enter your department name.';
        }

        $photo = $me['profile_photo'];

        if (!$errors && !empty($_FILES['photo']['name'])) {
            [$info, $err] = save_upload(
                $_FILES['photo'],
                __DIR__ . '/uploads/avatars',
                ALLOWED_IMAGES,
                2 * 1024 * 1024
            );

            if ($err) {
                $errors[] = $err;
            } else {
                if (
                    $photo &&
                    is_file(__DIR__ . '/uploads/avatars/' . basename($photo))
                ) {
                    @unlink(
                        __DIR__ . '/uploads/avatars/' . basename($photo)
                    );
                }

                $photo = $info['path'];
            }
        }

        if (!$errors) {
            Database::run(
                'UPDATE users SET full_name=?, department_id=?, semester=?, theme=?, profile_photo=? WHERE id=?',
                [
                    $name,
                    resolve_department($dept, $customDept),
                    $sem !== '' ? max(1, min(12, (int) $sem)) : null,
                    $theme,
                    $photo,
                    $me['id']
                ]
            );

            flash('success', 'Profile updated.');
            redirect('profile.php');
        }

    } elseif (post('form') === 'password') {

        // Google users cannot change password using this form
        if (!empty($me['google_id'])) {
            $pwErrors[] = 'Google account users cannot change password here.';
        } else {
            $old = (string) ($_POST['old'] ?? '');
            $new = (string) ($_POST['new'] ?? '');
            $conf = (string) ($_POST['confirm'] ?? '');

            if (!password_verify($old, $me['password_hash'])) {
                $pwErrors[] = 'Current password is wrong.';
            }

            if (strlen($new) < 8) {
                $pwErrors[] = 'New password must be at least 8 characters.';
            }

            if ($new !== $conf) {
                $pwErrors[] = 'New passwords do not match.';
            }

            if (!$pwErrors) {
                Database::run(
                    'UPDATE users SET password_hash=? WHERE id=?',
                    [
                        password_hash($new, PASSWORD_DEFAULT),
                        $me['id']
                    ]
                );

                flash('success', 'Password changed.');
                redirect('profile.php');
            }
        }
    }
}

$pageTitle = 'Profile';
require __DIR__ . '/includes/header.php';
?>

<h1 class="h3 mb-4">My profile</h1>

<div class="row g-4">

    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body p-4">

                <h2 class="h5 mb-3">Edit information</h2>

                <?php foreach ($errors as $er): ?>
                    <div class="alert alert-danger py-2">
                        <?= e($er) ?>
                    </div>
                <?php endforeach; ?>

                <form method="post"
                      enctype="multipart/form-data"
                      novalidate
                      data-validate>

                    <?= csrf_field() ?>

                    <input type="hidden" name="form" value="info">

                    <?php if ($me['profile_photo']): ?>
                        <img
                            src="<?= url('uploads/avatars/' . e($me['profile_photo'])) ?>"
                            class="rounded-circle mb-3"
                            width="80"
                            height="80"
                            alt="Profile photo"
                            style="object-fit:cover"
                        >
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Full name</label>

                        <input
                            class="form-control"
                            name="name"
                            data-label="Name"
                            required
                            value="<?= e($me['full_name']) ?>"
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>

                        <input
                            class="form-control"
                            value="<?= e($me['email']) ?>"
                            disabled
                        >
                    </div>

                    <div class="row g-2 mb-3">

                        <div class="col-8">
                            <label class="form-label">Department</label>

                            <select
                                class="form-select"
                                name="department"
                                data-custom-select="department"
                            >
                                <option value="">None</option>

                                <?php foreach (departments() as $d): ?>
                                    <option
                                        value="<?= (int) $d['id'] ?>"
                                        <?= (int) $d['id'] === (int) $me['department_id'] ? 'selected' : '' ?>
                                    >
                                        <?= e($d['name']) ?>
                                    </option>
                                <?php endforeach; ?>

                                <option value="__custom">
                                    Other / Add new
                                </option>
                            </select>

                            <input
                                class="form-control mt-2 d-none"
                                name="custom_department"
                                data-custom-field="department"
                                maxlength="120"
                                placeholder="Enter your department name"
                            >
                        </div>

                        <div class="col-4">
                            <label class="form-label">Semester</label>

                            <input
                                class="form-control"
                                type="number"
                                min="1"
                                max="12"
                                name="semester"
                                value="<?= e($me['semester']) ?>"
                            >
                        </div>

                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Profile photo (JPG/PNG, max 2 MB)
                        </label>

                        <input
                            class="form-control"
                            type="file"
                            name="photo"
                            accept=".jpg,.jpeg,.png"
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Theme</label>

                        <select class="form-select" name="theme">
                            <option
                                value="light"
                                <?= $me['theme'] === 'light' ? 'selected' : '' ?>
                            >
                                Light
                            </option>

                            <option
                                value="dark"
                                <?= $me['theme'] === 'dark' ? 'selected' : '' ?>
                            >
                                Dark
                            </option>
                        </select>
                    </div>

                    <button class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i>
                        Save changes
                    </button>

                </form>

            </div>
        </div>
    </div>

    <?php if (empty($me['google_id'])): ?>

        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">

                    <h2 class="h5 mb-3">Change password</h2>

                    <?php foreach ($pwErrors as $er): ?>
                        <div class="alert alert-danger py-2">
                            <?= e($er) ?>
                        </div>
                    <?php endforeach; ?>

                    <form method="post" novalidate data-validate>

                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="form"
                            value="password"
                        >

                        <div class="mb-3">
                            <label class="form-label">
                                Current password
                            </label>

                            <input
                                class="form-control"
                                type="password"
                                name="old"
                                data-label="Current password"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                New password
                            </label>

                            <input
                                class="form-control"
                                type="password"
                                id="newpw"
                                name="new"
                                data-label="New password"
                                minlength="8"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                Confirm new password
                            </label>

                            <input
                                class="form-control"
                                type="password"
                                name="confirm"
                                data-label="Confirm password"
                                data-match="#newpw"
                                required
                            >
                        </div>

                        <button class="btn btn-outline-primary">
                            <i class="bi bi-shield-lock me-1"></i>
                            Change password
                        </button>

                    </form>

                </div>
            </div>
        </div>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
