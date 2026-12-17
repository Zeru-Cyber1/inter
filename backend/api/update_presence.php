<?php
declare(strict_types=1);
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please sign in again.']);
    exit;
}

require_once __DIR__ . '/db.php';

try {
    $userId = (int) $_SESSION['user_id'];
    $stmt = $pdo->prepare(
        'INSERT INTO user_presence (user_id, last_seen_at)
         VALUES (:user_id, CURRENT_TIMESTAMP)
         ON DUPLICATE KEY UPDATE last_seen_at = CURRENT_TIMESTAMP'
    );
    $stmt->execute(['user_id' => $userId]);
    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not update presence.']);
}
