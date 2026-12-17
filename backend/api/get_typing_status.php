<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
if (!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['success'=>false,'is_typing'=>false]); exit; }
$userId=(int)$_SESSION['user_id'];
$contactId=(int)($_GET['contact_id'] ?? 0);
if ($contactId <= 0 || $contactId === $userId) { echo json_encode(['success'=>true,'is_typing'=>false]); exit; }
try {
  $stmt=$pdo->prepare('SELECT is_typing, updated_at FROM message_typing_status WHERE user_id=? AND receiver_id=? LIMIT 1');
  $stmt->execute([$contactId,$userId]); $row=$stmt->fetch(PDO::FETCH_ASSOC);
  $active=$row && (int)$row['is_typing']===1 && (strtotime($row['updated_at']) >= time()-5);
  echo json_encode(['success'=>true,'is_typing'=>(bool)$active]);
} catch (Throwable $e) { error_log('Typing status read: '.$e->getMessage()); echo json_encode(['success'=>false,'is_typing'=>false]); }
