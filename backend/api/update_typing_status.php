<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
if (!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Login required']); exit; }
$userId=(int)$_SESSION['user_id'];
$receiverId=(int)($_POST['receiver_id'] ?? 0);
$isTyping=(int)($_POST['is_typing'] ?? 0) === 1 ? 1 : 0;
if ($receiverId <= 0 || $receiverId === $userId) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid receiver']); exit; }
try {
  $stmt=$pdo->prepare('INSERT INTO message_typing_status (user_id, receiver_id, is_typing, updated_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE is_typing=VALUES(is_typing), updated_at=NOW()');
  $stmt->execute([$userId,$receiverId,$isTyping]);
  echo json_encode(['success'=>true]);
} catch (Throwable $e) { error_log('Typing status update: '.$e->getMessage()); http_response_code(500); echo json_encode(['success'=>false,'message'=>'Could not update typing status']); }
