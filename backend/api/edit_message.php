<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$messageId = (int) ($_POST['message_id'] ?? 0);
$newMessage = trim((string) ($_POST['message'] ?? ''));

if ($messageId <= 0 || $newMessage === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Message cannot be empty.']);
    exit;
}
if (mb_strlen($newMessage) > 2000) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Message is too long.']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT id, sender_id, is_unsent FROM messages WHERE id = ? LIMIT 1');
    $stmt->execute([$messageId]);
    $message = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$message || (int) $message['sender_id'] !== $userId) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'You can edit only messages you sent.']);
        exit;
    }
    if ((int) $message['is_unsent'] === 1) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'An unsent message cannot be edited.']);
        exit;
    }

    $update = $pdo->prepare('UPDATE messages SET message = ?, edited_at = NOW() WHERE id = ? AND sender_id = ? AND is_unsent = 0');
    $update->execute([$newMessage, $messageId, $userId]);
    echo json_encode(['success' => true, 'message' => 'Message updated successfully.']);
} catch (Throwable $e) {
    error_log('Edit message error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not edit message.']);
}
?>
