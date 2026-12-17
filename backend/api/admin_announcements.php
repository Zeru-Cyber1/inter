<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

requireAdmin($pdo);

try {
    // Each broadcast is stored as one notification per recipient, all with the same timestamp,
    // so grouping them gives one row per announcement.
    $rows = $pdo->query(
        "SELECT title, message, created_at,
                COUNT(*) AS recipients,
                SUM(is_read = 1) AS read_count
         FROM notifications
         WHERE type = 'announcement'
         GROUP BY title, message, created_at
         ORDER BY created_at DESC
         LIMIT 60"
    )->fetchAll();

    foreach ($rows as &$r) {
        $r['recipients'] = (int)$r['recipients'];
        $r['read_count'] = (int)$r['read_count'];
    }
    unset($r);

    echo json_encode(['success' => true, 'announcements' => $rows], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log('admin_announcements error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load announcements.']);
}
