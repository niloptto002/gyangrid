<?php
require_once __DIR__ . '/../includes/api_boot.php';
$id = (int) post('id');
$r = Database::one("SELECT id FROM resources WHERE id = ? AND status = 'approved'", [$id]);
if (!$r) { json_out(false, 'Resource not found.', [], 404); }
$has = Database::value('SELECT COUNT(*) FROM bookmarks WHERE user_id = ? AND resource_id = ?', [$me['id'], $id]);
if ($has) {
    Database::run('DELETE FROM bookmarks WHERE user_id = ? AND resource_id = ?', [$me['id'], $id]);
    json_out(true, 'Bookmark removed.', ['bookmarked' => false]);
}
Database::run('INSERT IGNORE INTO bookmarks (user_id, resource_id) VALUES (?, ?)', [$me['id'], $id]);
json_out(true, 'Bookmarked.', ['bookmarked' => true]);
