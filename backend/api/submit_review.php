<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
require_once 'notification_events.php'; // የተካተተ

if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Please login first.']); exit; }
$roleKey=strtolower(trim($_SESSION['role']??''));
if (!in_array($roleKey,['hotel manager','wholesaler'],true)) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Only Hotel Managers and Wholesalers can submit reviews.']); exit; }

$userId=(int)$_SESSION['user_id'];
$orderId=(int)($_POST['order_id']??0);
$rating=(int)($_POST['rating']??0);
$text=trim($_POST['review_text']??'');

if ($orderId<=0 || $rating<1 || $rating>5) { echo json_encode(['success'=>false,'message'=>'Please provide a valid order and rating from 1 to 5.']); exit; }
if (mb_strlen($text)>1000) { echo json_encode(['success'=>false,'message'=>'Review is too long. Maximum 1000 characters.']); exit; }

try {
    $stmt=$pdo->prepare("SELECT o.id,o.product_id,o.status,p.user_id AS supplier_id
                         FROM orders o INNER JOIN products p ON p.id=o.product_id
                         WHERE o.id=? AND o.user_id=? LIMIT 1");
    $stmt->execute([$orderId,$userId]);
    $order=$stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'Order not found.']); exit; }
    if (strtolower($order['status'])!=='delivered') { echo json_encode(['success'=>false,'message'=>'You can review an order only after it is delivered.']); exit; }

    $check=$pdo->prepare('SELECT id FROM reviews WHERE order_id=? AND reviewer_id=? LIMIT 1');
    $check->execute([$orderId,$userId]);
    if ($check->fetch()) { echo json_encode(['success'=>false,'message'=>'You have already reviewed this order.']); exit; }

    $ins=$pdo->prepare('INSERT INTO reviews (order_id,product_id,reviewer_id,supplier_id,rating,review_text) VALUES (?,?,?,?,?,?)');
    $ins->execute([$orderId,(int)$order['product_id'],$userId,(int)$order['supplier_id'],$rating,$text]);
    $reviewId = (int)$pdo->lastInsertId();

    // ⭐ Review ሲጻፍ ለ Cooperative (supplier_id) ማስታወቂያ መላክ
    $supplierId = (int)$order['supplier_id'];
    if ($supplierId > 0) {
        create_notification($pdo, $supplierId, "አዲስ አስተያየት (Review) ተሰጥቷል", "በእርስዎ ምርት/ትእዛዝ ላይ የ $rating ኮከብ አስተያየት ተጽፏል።", "review", $reviewId);
    }

    echo json_encode(['success'=>true,'message'=>'Review submitted successfully.','review_id'=>$reviewId]);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Could not save review. Make sure the reviews table exists.']);
}
exit;
?>