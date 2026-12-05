<?php
require_once __DIR__ . '/../includes/api_boot.php';
$id = (int) post('id'); $rating = (int) post('rating'); $feedback = mb_substr(post('feedback'), 0, 500);
$r = Database::one("SELECT id, user_id FROM resources WHERE id = ? AND status = 'approved'", [$id]);
if (!$r) { json_out(false, 'Resource not found.', [], 404); }
if ((int) $r['user_id'] === (int) $me['id']) { json_out(false, 'You cannot rate your own upload.', [], 403); }
if ($rating < 1 || $rating > 5) { json_out(false, 'Choose a rating from 1 to 5.', [], 422); }
// One rating per user per resource (UNIQUE key); rating again updates the old one.
Database::run('INSERT INTO ratings (user_id, resource_id, rating, feedback) VALUES (?,?,?,?)
               ON DUPLICATE KEY UPDATE rating = VALUES(rating), feedback = VALUES(feedback)',
              [$me['id'], $id, $rating, $feedback !== '' ? $feedback : null]);
$agg = Database::one('SELECT ROUND(AVG(rating),1) AS avg, COUNT(*) AS n FROM ratings WHERE resource_id = ?', [$id]);
json_out(true, 'Thanks for rating!', ['avg' => $agg['avg'], 'count' => (int) $agg['n'], 'name' => $me['full_name'],
                                       'rating' => $rating, 'feedback' => $feedback]);
