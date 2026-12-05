<?php
require_once __DIR__ . '/../includes/api_boot.php';
if ($me['role'] !== 'admin') { json_out(false, 'Admins only.', [], 403); }
$action = post('action'); $id = (int) post('id');

switch ($action) {
    case 'review': {
        $decision = post('decision'); $reason = mb_substr(post('reason'), 0, 255);
        $r = Database::one("SELECT id, user_id, title FROM resources WHERE id = ? AND status = 'pending'", [$id]);
        if (!$r) { json_out(false, 'Resource is not waiting for review.', [], 404); }
        if ($decision === 'approve') {
            Database::run("UPDATE resources SET status='approved', rejection_reason=NULL, reviewed_by=? WHERE id=?", [$me['id'], $id]);
            notify((int) $r['user_id'], 'Your resource was approved: ' . $r['title']);
            json_out(true, 'Approved.');
        }
        if ($decision === 'reject') {
            if ($reason === '') { json_out(false, 'Please give a reason for rejecting.', [], 422); }
            Database::run("UPDATE resources SET status='rejected', rejection_reason=?, reviewed_by=? WHERE id=?", [$reason, $me['id'], $id]);
            notify((int) $r['user_id'], 'Your resource was rejected: ' . $r['title'] . ' (' . $reason . ')');
            json_out(true, 'Rejected.');
        }
        json_out(false, 'Unknown decision.', [], 422);
    }
    case 'report': {
        $decision = post('decision');
        $rep = Database::one("SELECT rp.*, r.user_id AS owner, r.title FROM reports rp JOIN resources r ON r.id = rp.resource_id WHERE rp.id = ? AND rp.status = 'open'", [$id]);
        if (!$rep) { json_out(false, 'Report not found.', [], 404); }
        if ($decision === 'dismiss') {
            Database::run("UPDATE reports SET status='dismissed', resolved_by=? WHERE id=?", [$me['id'], $id]);
            notify((int) $rep['reporter_id'], 'Your report on "' . $rep['title'] . '" was reviewed. No action was needed.');
            json_out(true, 'Report dismissed.');
        }
        if ($decision === 'remove') {
            notify((int) $rep['reporter_id'], 'Thanks! The resource "' . $rep['title'] . '" was removed.');
            notify((int) $rep['owner'], 'Your resource "' . $rep['title'] . '" was removed after a report.');
            Resource::delete((int) $rep['resource_id']);   // reports are removed by ON DELETE CASCADE
            json_out(true, 'Resource removed.');
        }
        json_out(false, 'Unknown decision.', [], 422);
    }
    case 'user': {
        $op = post('op');
        if ($id === (int) $me['id']) { json_out(false, 'You cannot change your own account here.', [], 403); }
        if (!User::find($id)) { json_out(false, 'User not found.', [], 404); }
        $map = ['suspend' => ['status', 'suspended'], 'activate' => ['status', 'active'], 'make_admin' => ['role', 'admin'], 'make_student' => ['role', 'student']];
        if (!isset($map[$op])) { json_out(false, 'Unknown action.', [], 422); }
        [$col, $val] = $map[$op];
        Database::run("UPDATE users SET $col = ? WHERE id = ?", [$val, $id]);   // $col comes from the fixed map above
        json_out(true, 'User updated.', ['status' => $col === 'status' ? $val : null, 'role' => $col === 'role' ? $val : null]);
    }
    case 'delete_resource': {
        if (!Database::one('SELECT id FROM resources WHERE id = ?', [$id])) { json_out(false, 'Resource not found.', [], 404); }
        Resource::delete($id);
        json_out(true, 'Resource deleted.');
    }
    default: json_out(false, 'Unknown action.', [], 422);
}
