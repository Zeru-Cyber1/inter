<?php
require_once __DIR__ . '/session.php'; header('Content-Type: application/json; charset=utf-8'); require_once 'db.php';
require_once 'notification_helper.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['success'=>false,'message'=>'Invalid request method.']);exit;}
if(empty($_SESSION['user_id'])){http_response_code(401);echo json_encode(['success'=>false,'message'=>'Please login first.']);exit;}
$orderId=(int)($_POST['order_id']??0);$userId=(int)$_SESSION['user_id'];$role=strtolower(trim($_SESSION['role']??''));
if($orderId<=0){echo json_encode(['success'=>false,'message'=>'Invalid order.']);exit;}
if(!in_array($role,['hotel manager','wholesaler'],true)){http_response_code(403);echo json_encode(['success'=>false,'message'=>'Only the buyer can cancel their order.']);exit;}
try{
 $pdo->beginTransaction();$stmt=$pdo->prepare('SELECT o.id,o.product_id,o.quantity,o.status,p.user_id AS supplier_id,p.product_name FROM orders o INNER JOIN products p ON p.id=o.product_id WHERE o.id=? AND o.user_id=? FOR UPDATE');$stmt->execute([$orderId,$userId]);$order=$stmt->fetch(PDO::FETCH_ASSOC);
 if(!$order){$pdo->rollBack();echo json_encode(['success'=>false,'message'=>'Order not found.']);exit;}
 if(trim($order['status'])!=='Pending'){$pdo->rollBack();echo json_encode(['success'=>false,'message'=>'Only Pending orders can be cancelled.']);exit;}
 $ps=$pdo->prepare('SELECT quantity FROM products WHERE id=? FOR UPDATE');$ps->execute([(int)$order['product_id']]);$product=$ps->fetch(PDO::FETCH_ASSOC);
 if(!$product){$pdo->rollBack();echo json_encode(['success'=>false,'message'=>'Product no longer exists.']);exit;}
 $newQty=(float)$product['quantity']+(float)$order['quantity'];$up=$pdo->prepare('UPDATE products SET quantity=?,status=? WHERE id=?');$up->execute([$newQty,'Available',(int)$order['product_id']]);
 $up=$pdo->prepare("UPDATE orders SET status='Cancelled' WHERE id=?");$up->execute([$orderId]);
 createNotification(
  $pdo,
  (int)$order['supplier_id'],
  'Order Cancelled',
  'Order #ORD-' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT) . ' for ' . $order['product_name'] . ' was cancelled by the buyer.',
  'order'
 );
 $pdo->commit();
 echo json_encode(['success'=>true,'message'=>'Order cancelled successfully.','order_id'=>$orderId,'remaining_quantity'=>$newQty]);
}catch(PDOException $e){if($pdo->inTransaction())$pdo->rollBack();http_response_code(500);echo json_encode(['success'=>false,'message'=>'Could not cancel the order.']);}
exit;
?>
