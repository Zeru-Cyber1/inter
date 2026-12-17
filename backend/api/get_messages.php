<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Please login first.']); exit; }
$userId=(int)$_SESSION['user_id'];
$contactId=(int)($_GET['contact_id']??0);
if($contactId<=0 || $contactId===$userId){ http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid contact.']); exit; }
try {
  $check=$pdo->prepare('SELECT id,name,role FROM users WHERE id=? LIMIT 1');
  $check->execute([$contactId]); $contact=$check->fetch(PDO::FETCH_ASSOC);
  if(!$contact){ http_response_code(404); echo json_encode(['success'=>false,'message'=>'Contact not found.']); exit; }

  // Opening a conversation means incoming messages are delivered and seen.
  $markSeen=$pdo->prepare('UPDATE messages SET delivered_at=COALESCE(delivered_at,NOW()), seen_at=COALESCE(seen_at,NOW()), is_read=1 WHERE sender_id=? AND receiver_id=? AND is_unsent=0');
  $markSeen->execute([$contactId,$userId]);

  $stmt=$pdo->prepare('SELECT id,sender_id,receiver_id,message,is_read,created_at,edited_at,is_unsent,delivered_at,seen_at,CASE WHEN edited_at IS NOT NULL THEN 1 ELSE 0 END AS is_edited,CASE WHEN sender_id=? THEN 1 ELSE 0 END AS is_mine FROM messages WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?) ORDER BY id ASC');
  $stmt->execute([$userId,$userId,$contactId,$contactId,$userId]);
  $messages=$stmt->fetchAll(PDO::FETCH_ASSOC);
  echo json_encode(['success'=>true,'contact'=>$contact,'messages'=>$messages]);
} catch(Throwable $e) {
  error_log('Get messages error: '.$e->getMessage());
  http_response_code(500); echo json_encode(['success'=>false,'message'=>'Could not load messages.']);
}
?>
