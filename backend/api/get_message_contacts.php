<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Please login first.']); exit; }
$userId=(int)$_SESSION['user_id'];
// When the recipient is active in the messaging area, mark incoming messages as delivered.
try {
    $delivered = $pdo->prepare('UPDATE messages SET delivered_at=COALESCE(delivered_at,NOW()) WHERE receiver_id=? AND delivered_at IS NULL AND is_unsent=0');
    $delivered->execute([$userId]);
} catch (Throwable $e) { error_log('Message delivery receipt error: '.$e->getMessage()); }
$roleKey=strtolower(trim($_SESSION['role']??''));
try {
    $allowed = ['cooperative admin','hotel manager','wholesaler','logistics','system admin'];
    if (!in_array($roleKey,$allowed,true)) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Your account cannot use messages.']); exit; }
    if ($roleKey==='cooperative admin') $roles=['Hotel Manager','Wholesaler','Logistics','System Admin'];
    elseif (in_array($roleKey,['hotel manager','wholesaler'],true)) $roles=['Cooperative Admin','Logistics','System Admin'];
    elseif ($roleKey==='logistics') $roles=['Cooperative Admin','Hotel Manager','Wholesaler','System Admin'];
    else $roles=['Cooperative Admin','Hotel Manager','Wholesaler','Logistics'];
    $placeholders=implode(',',array_fill(0,count($roles),'?'));
    $sql="SELECT u.id,u.name,u.email,u.role,
      (SELECT m.message FROM messages m WHERE ((m.sender_id=u.id AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=u.id)) ORDER BY m.id DESC LIMIT 1) AS last_message,
      (SELECT m.created_at FROM messages m WHERE ((m.sender_id=u.id AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=u.id)) ORDER BY m.id DESC LIMIT 1) AS last_time,
      (SELECT COUNT(*) FROM messages m WHERE m.sender_id=u.id AND m.receiver_id=? AND m.is_read=0) AS unread_count,
      (SELECT COUNT(*) FROM messages m WHERE (m.sender_id=u.id AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=u.id)) AS message_count
      FROM users u WHERE u.id<>? AND u.role IN ($placeholders) ORDER BY CASE WHEN last_time IS NULL THEN 1 ELSE 0 END,last_time DESC,u.name ASC";
    $params=[$userId,$userId,$userId,$userId,$userId,$userId,$userId,$userId];
    foreach($roles as $r) $params[]=$r;
    $stmt=$pdo->prepare($sql); $stmt->execute($params);
    echo json_encode(['success'=>true,'contacts'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
} catch(PDOException $e) { http_response_code(500); echo json_encode(['success'=>false,'message'=>'Could not load message contacts.']); }
?>