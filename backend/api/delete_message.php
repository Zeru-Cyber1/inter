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
$action = (string) ($_POST['action'] ?? '');
if ($messageId <= 0 || !in_array($action, ['delete_for_me', 'delete_for_everyone'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid delete request.']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT id, sender_id, receiver_id, is_unsent FROM messages WHERE id = ? LIMIT 1');
    $stmt->execute([$messageId]);
    $message = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$message || ((int)$message['sender_id'] !== $userId && (int)$message['receiver_id'] !== $userId)) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Message not found.']);
        exit;
    }

    if ($action === 'delete_for_everyone') {
        if ((int)$message['sender_id'] !== $userId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Only the sender can unsend this message.']);
            exit;
        }
        $update = $pdo->prepare('UPDATE messages SET is_unsent = 1, message = ? WHERE id = ?');
        $update->execute(['', $messageId]);
        echo json_encode(['success' => true, 'action' => $action, 'message' => 'Message unsent for everyone.']);
        exit;
    }

    if ((int)$message['sender_id'] === $userId) {
        $update = $pdo->prepare('UPDATE messages SET deleted_for_sender = 1 WHERE id = ?');
    } else {
        $update = $pdo->prepare('UPDATE messages SET deleted_for_receiver = 1 WHERE id = ?');
    }
    $update->execute([$messageId]);
    echo json_encode(['success' => true, 'action' => $action, 'message' => 'Message deleted for you.']);
} catch (PDOException $e) {
    error_log('Delete message error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not delete message. Run the message-delete database update first.']);
}
?>
