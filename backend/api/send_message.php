<?php
// የPHP ስህተቶች በ HTML መልክ እንዳይወጡ በመከልከል ጄሶኑ እንዳይበላሽ ማድረግ
error_reporting(0);
@ini_set('display_errors', 0);

require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
require_once 'notification_events.php';

if (empty($_SESSION['user_id'])) { 
    http_response_code(401); 
    echo json_encode(['success'=>false,'message'=>'Please login first.']); 
    exit; 
}

$senderId = (int)$_SESSION['user_id']; 
$receiverId = (int)($_POST['receiver_id'] ?? 0); 
$message = trim($_POST['message'] ?? '');

if ($receiverId <= 0 || $receiverId === $senderId) { 
    http_response_code(400); 
    echo json_encode(['success'=>false,'message'=>'Invalid recipient.']); 
    exit; 
}
if ($message === '') { 
    echo json_encode(['success'=>false,'message'=>'Message cannot be empty.']); 
    exit; 
}
if (mb_strlen($message) > 2000) { 
    echo json_encode(['success'=>false,'message'=>'Message is too long.']); 
    exit; 
}

try {
    $check = $pdo->prepare('SELECT id FROM users WHERE id=? LIMIT 1'); 
    $check->execute([$receiverId]);
    if (!$check->fetch()) { 
        http_response_code(404); 
        echo json_encode(['success'=>false,'message'=>'Recipient not found.']); 
        exit; 
    }

    $stmt = $pdo->prepare('INSERT INTO messages(sender_id, receiver_id, message, is_read) VALUES(?,?,?,0)'); 
    $stmt->execute([$senderId, $receiverId, $message]);
    $msgId = (int)$pdo->lastInsertId();

    // 💬 መልእክት ሲላክ ተቀባዩ ኖቲፊኬሽን እንዲያገኝ
    if (function_exists('notifyNewMessage')) {
        notifyNewMessage($pdo, $receiverId, $senderId);
    }

    echo json_encode(['success'=>true, 'message_id'=>$msgId, 'message'=>'Message sent successfully.']);
} catch (PDOException $e) { 
    http_response_code(500); 
    echo json_encode(['success'=>false, 'message'=>'Could not send message.']); 
}
exit;
?>