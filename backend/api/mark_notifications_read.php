<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

try {
    $userId = (int) $_SESSION['user_id'];
    if ($userId <= 0) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid user session.']);
        exit;
    }

    // Optional {"id": N}: mark only that notification. Without it: mark everything.
    $input = json_decode(file_get_contents('php://input'), true);
    $id = is_array($input) ? (int)($input['id'] ?? 0) : 0;

    if ($id > 0) {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND id = :id');
        $stmt->execute([':user_id' => $userId, ':id' => $id]);
    } else {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND is_read = 0');
        $stmt->execute([':user_id' => $userId]);
    }

    $check = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0');
    $check->execute([':user_id' => $userId]);
    $remaining = (int) $check->fetchColumn();

    echo json_encode([
        'success' => ($id > 0) ? true : ($remaining === 0),
        'updated' => $stmt->rowCount(),
        'unread_count' => $remaining,
        'message' => ($id > 0 || $remaining === 0) ? 'Marked as read.' : 'Some notifications are still unread.'
    ]);
} catch (Throwable $e) {
    error_log('Interconnect mark notifications read error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not mark notifications as read.']);
}
?>
