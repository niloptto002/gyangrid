<?php
require_once __DIR__ . '/../includes/api_boot.php';
$id = (int) post('id'); $reason = post('reason'); $details = mb_substr(post('details'), 0, 500);
if (!in_array($reason, ['wrong_content', 'copyright', 'spam', 'inappropriate', 'other'], true)) { json_out(false, 'Choose a reason.', [], 422); }
$r = Database::one("SELECT id, user_id, title FROM resources WHERE id = ? AND status = 'approved'", [$id]);
if (!$r) { json_out(false, 'Resource not found.', [], 404); }
if ((int) $r['user_id'] === (int) $me['id']) { json_out(false, 'You cannot report your own upload.', [], 403); }
if (Database::value("SELECT COUNT(*) FROM reports WHERE resource_id = ? AND reporter_id = ? AND status = 'open'", [$id, $me['id']])) {
    json_out(false, 'You already reported this resource.', [], 409);
}
Database::run('INSERT INTO reports (resource_id, reporter_id, reason, details) VALUES (?,?,?,?)', [$id, $me['id'], $reason, $details !== '' ? $details : null]);
foreach (Database::all("SELECT id FROM users WHERE role = 'admin'") as $a) { notify((int) $a['id'], 'A resource was reported: ' . $r['title']); }
json_out(true, 'Report sent. An admin will review it.');
