<?php
// STEP 9.13.17 — unread message count and latest incoming message.
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
try {
    $countStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0 AND is_unsent = 0'
    );
    $countStmt->execute([$userId]);
    $unreadCount = (int) $countStmt->fetchColumn();

    $latestStmt = $pdo->prepare(
        'SELECT m.id, m.sender_id, u.name AS sender_name, m.message, m.created_at
         FROM messages m
         INNER JOIN users u ON u.id = m.sender_id
         WHERE m.receiver_id = ? AND m.is_read = 0 AND m.is_unsent = 0
         ORDER BY m.id DESC
         LIMIT 1'
    );
    $latestStmt->execute([$userId]);
    $latest = $latestStmt->fetch(PDO::FETCH_ASSOC) ?: null;

    echo json_encode([
        'success' => true,
        'unread_count' => $unreadCount,
        'latest_message' => $latest
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('Unread message notification error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not check unread messages.']);
}
?>
