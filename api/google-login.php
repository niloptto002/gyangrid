<?php
define('IS_API', true);
require_once __DIR__ . '/../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_out(false, 'Invalid request.', [], 405); }
if (!csrf_ok()) { json_out(false, 'Your session expired. Please refresh the page.', [], 419); }

$token = post('credential');
if ($token === '') { json_out(false, 'Google sign-in failed.', [], 422); }

$ctx = stream_context_create(['http' => ['timeout' => 8]]);
$raw = @file_get_contents('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($token), false, $ctx);
$info = $raw ? json_decode($raw, true) : null;

$ok = $info
  && ($info['aud'] ?? '') === ($GLOBALS['cfg']['google_client_id'] ?? '')
  && in_array($info['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)
  && (int) ($info['exp'] ?? 0) > time()
  && in_array($info['email_verified'] ?? '', [true, 'true'], true);
if (!$ok) { json_out(false, 'Google sign-in could not be verified.', [], 401); }

$gid = $info['sub'];
$email = strtolower($info['email']);
$name = $info['name'] ?? $email;

$u = Database::one('SELECT * FROM users WHERE google_id = ?', [$gid]) ?? User::findByEmail($email);
if ($u) {
    if (empty($u['google_id'])) { Database::run('UPDATE users SET google_id = ? WHERE id = ?', [$gid, $u['id']]); }
} else {
    // Google users have no password, so store an unguessable random hash.
    Database::run('INSERT INTO users (full_name, email, password_hash, google_id) VALUES (?,?,?,?)',
        [$name, $email, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $gid]);
    $u = User::find(Database::lastId());
}
if ($u['status'] !== 'active') { json_out(false, 'This account has been suspended. Contact the administrator.', [], 403); }

session_regenerate_id(true);
$_SESSION['uid'] = (int) $u['id'];
json_out(true, 'Signed in with Google.', ['redirect' => $u['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php']);
