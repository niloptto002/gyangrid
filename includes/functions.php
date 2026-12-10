
<?php
declare(strict_types=1);
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Resource.php';

ini_set('display_errors', '0');
$GLOBALS['cfg'] = require __DIR__ . '/../config/database.php';
define('BASE_URL', rtrim($GLOBALS['cfg']['base_url'], '/'));
const MAX_UPLOAD = 10 * 1024 * 1024;

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

set_exception_handler(function (Throwable $e) {
    error_log('[GyanGrid] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    if (defined('IS_API')) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Something went wrong, try again.']);
    } else {
        echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
           . '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">'
           . '<div class="container text-center py-5"><h1 class="h3">Something went wrong, try again.</h1>'
           . '<p class="text-muted">Our team has been notified.</p><a class="btn btn-primary" href="' . BASE_URL . '/index.php">Back to Home</a></div>';
    }
    exit;
});

if (!function_exists('mb_substr')) {
    function mb_substr(string $s, int $start, ?int $len = null): string {
        return $len === null ? substr($s, $start) : substr($s, $start, $len);
    }
}

if (!function_exists('mb_strimwidth')) {
    function mb_strimwidth(string $s, int $start, int $width, string $trim = ''): string
    {
        return strlen($s) - $start <= $width ? substr($s, $start) : substr($s, $start, max(0, $width - strlen($trim))) . $trim;
    }
}

function e($v): string {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void {
    header('Location: ' . url($path));
    exit;
}

// Flash messages
function flash(string $type, string $msg): void {
    $_SESSION['flash'][] = [$type, $msg];
}

function flashes(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// CSRF
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_ok(): bool
{
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && hash_equals(csrf_token(), $sent);
}

function require_csrf(): void
{
    if (!csrf_ok()) {
        flash('danger', 'Your session expired. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? 'index.php');
    }
}

// Authentication
function current_user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = User::find((int) $_SESSION['uid']);
            if (!$u || $u['status'] !== 'active') {
                $u = null;
                unset($_SESSION['uid']);
            }
        }
    }
    return $u;
}

function is_admin(): bool {
    $u = current_user();
    return $u && $u['role'] === 'admin';
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        flash('danger', 'Admins only.');
        redirect('index.php');
    }
    return $u;
}

// Helpers
function notify(int $uid, string $msg): void
{
    Database::run('INSERT INTO notifications (user_id, message) VALUES (?, ?)', [$uid, mb_substr($msg, 0, 255)]);
}

function unread_count(): int
{
    $u = current_user();
    return $u ? (int) Database::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$u['id']]) : 0;
}

function departments(): array {
    return Database::all('SELECT * FROM departments ORDER BY name');
}

function courses(): array
{
    return Database::all('SELECT c.*, d.code AS dept_code FROM courses c JOIN departments d ON d.id = c.department_id ORDER BY d.code, c.course_code');
}

/** Find an existing department or safely create one from a user's custom entry. */
function resolve_department(string $selectedId, string $customName = ''): ?int
{
    if (trim($customName) !== '') {
        $name = trim($customName);

        if (mb_strlen($name) > 120) {
            throw new InvalidArgumentException('Department name must be 120 characters or fewer.');
        }

        $existing = Database::one('SELECT id FROM departments WHERE name = ?', [$name]);

        if ($existing) {
            return (int) $existing['id'];
        }

        $base = strtoupper(preg_replace('/[^A-Z0-9]/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: ''));
        $base = substr($base ?: 'DEPT', 0, 7);
        $code = $base;
        $suffix = 1;

        while (Database::value('SELECT COUNT(*) FROM departments WHERE code = ?', [$code])) {
            $code = substr($base, 0, 7) . $suffix++;
        }

        Database::run('INSERT INTO departments (name, code) VALUES (?, ?)', [$name, $code]);
        return Database::lastId();
    }

    if ($selectedId === '') {
        return null;
    }

    $row = Database::one('SELECT id FROM departments WHERE id = ?', [(int) $selectedId]);
    return $row ? (int) $row['id'] : null;
}

/** Find or create a course under the selected department. */
function resolve_course(string $courseId, int $departmentId, string $newCode, string $newTitle, string $newSemester): ?int
{
    if ($courseId !== '__custom') {
        $row = Database::one('SELECT id FROM courses WHERE id = ?', [(int) $courseId]);
        return $row ? (int) $row['id'] : null;
    }

    $code = strtoupper(trim($newCode));
    $title = trim($newTitle);
    $semester = (int) $newSemester;

    if (!$departmentId || $code === '' || $title === '' || $semester < 1 || $semester > 12) {
        return null;
    }

    if (mb_strlen($code) > 20 || mb_strlen($title) > 150) {
        return null;
    }

    $existing = Database::one('SELECT id FROM courses WHERE course_code = ?', [$code]);

    if ($existing) {
        return (int) $existing['id'];
    }

    Database::run('INSERT INTO courses (department_id, course_code, title, semester) VALUES (?, ?, ?, ?)', [$departmentId, $code, $title, $semester]);
    return Database::lastId();
}

function post(string $k): string {
    return trim((string) ($_POST[$k] ?? ''));
}

function stars($avg): string
{
    if ($avg === null) {
        return '<span class="text-muted small">No ratings yet</span>';
    }

    return '<span class="text-warning"><i class="bi bi-star-fill"></i></span> <strong>' . e($avg) . '</strong>';
}

function human_size(int $b): string {
    return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : round($b / 1024) . ' KB';
}

function json_out(bool $ok, string $msg, array $extra = [], int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra));
    exit;
}

/** Bootstrap pagination that keeps the current search/filter query string. */
function pagination(int $page, int $pages): string
{
    if ($pages <= 1) {
        return '';
    }

    $link = function (int $p, string $label, bool $active = false, bool $disabled = false): string {
        $q = $_GET;
        $q['page'] = $p;
        $cls = 'page-item' . ($active ? ' active' : '') . ($disabled ? ' disabled' : '');

        return '<li class="' . $cls . '"><a class="page-link" href="?' . e(http_build_query($q)) . '">' . $label . '</a></li>';
    };

    $h = '<nav aria-label="Pages"><ul class="pagination justify-content-center flex-wrap mt-4">';
    $h .= $link(max(1, $page - 1), '&laquo;', false, $page <= 1);

    for ($i = 1; $i <= $pages; $i++) {
        if ($i === 1 || $i === $pages || abs($i - $page) <= 2) {
            $h .= $link($i, (string) $i, $i === $page);
        } elseif (abs($i - $page) === 3) {
            $h .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
        }
    }

    $h .= $link(min($pages, $page + 1), '&raquo;', false, $page >= $pages);
    return $h . '</ul></nav>';
}

// File upload with type + size checks
const ALLOWED_DOCS = [
    'pdf'  => ['application/pdf'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
];

const ALLOWED_IMAGES = [
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png' => ['image/png']
];

/** Returns [info|null, error]. Saves under a random name in $dir. */
function save_upload(array $file, string $dir, array $allowed, int $maxBytes = MAX_UPLOAD): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, 'Please choose a file.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Upload failed, please try again.'];
    }

    if ($file['size'] > $maxBytes) {
        return [null, 'File is too large (max ' . human_size($maxBytes) . ').'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!isset($allowed[$ext])) {
        return [null, 'Allowed types: ' . strtoupper(implode(', ', array_unique(array_keys($allowed)))) . '.'];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

    if (!in_array($mime, $allowed[$ext], true)) {
        return [null, 'The file content does not match its type.'];
    }

    $name = bin2hex(random_bytes(16)) . '.' . $ext;

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    if (!move_uploaded_file($file['tmp_name'], rtrim($dir, '/') . '/' . $name)) {
        return [null, 'Could not save the file.'];
    }

    return [
        [
            'path' => $name,
            'original' => basename($file['name']),
            'size' => (int) $file['size'],
            'hash' => hash_file('sha256', rtrim($dir, '/') . '/' . $name)
        ],
        ''
    ];
}
