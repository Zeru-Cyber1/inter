<?php
require_once __DIR__ . '/session.php'; header('Content-Type: application/json; charset=utf-8'); require_once 'db.php';
require_once 'notification_helper.php';
require_once 'delivery_helper.php';
require_once 'payment_flow_helper.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['success'=>false,'message'=>'Invalid request method.']);exit;}
if(empty($_SESSION['user_id'])){http_response_code(401);echo json_encode(['success'=>false,'message'=>'Please login first.']);exit;}
$userId=(int)$_SESSION['user_id']; $role=strtolower(trim($_SESSION['role']??'')); $orderId=(int)($_POST['order_id']??0); $newStatus=trim($_POST['status']??'');
if($orderId<=0||!in_array($newStatus,['Confirmed','Rejected','In Transit','Delivered'],true)){echo json_encode(['success'=>false,'message'=>'Invalid order or status.']);exit;}
if(!in_array($role,['cooperative admin','system admin','logistics'],true)){http_response_code(403);echo json_encode(['success'=>false,'message'=>'Only a Cooperative Admin, Logistics provider or System Admin can update orders.']);exit;}
if($role==='logistics'&&!in_array($newStatus,['In Transit','Delivered'],true)){http_response_code(403);echo json_encode(['success'=>false,'message'=>'Logistics providers can only mark an order In Transit or Delivered.']);exit;}
try{
 ensureDeliveryColumns($pdo); ensurePaymentColumns($pdo);
 $pdo->beginTransaction();
 $stmt=$pdo->prepare('SELECT o.id,o.user_id,o.product_id,o.quantity,o.status,o.carrier_id,o.carrier_accepted_at,o.delivery_address,p.user_id AS supplier_id,p.product_name FROM orders o INNER JOIN products p ON p.id=o.product_id WHERE o.id=? FOR UPDATE'); $stmt->execute([$orderId]); $order=$stmt->fetch(PDO::FETCH_ASSOC);
 if(!$order){$pdo->rollBack();echo json_encode(['success'=>false,'message'=>'Order not found.']);exit;}
 if($role==='cooperative admin'&&(int)$order['supplier_id']!==$userId){$pdo->rollBack();http_response_code(403);echo json_encode(['success'=>false,'message'=>'You can only manage orders for your cooperative products.']);exit;}
 // Who may move the delivery forward: the provider who accepted the job; the cooperative only when no provider took it.
 $handled=!empty($order['carrier_accepted_at'])&&!empty($order['carrier_id']);
 if($role==='logistics'&&!($handled&&(int)$order['carrier_id']===$userId)){$pdo->rollBack();http_response_code(403);echo json_encode(['success'=>false,'message'=>'You can only update deliveries you accepted.']);exit;}
 if($role==='cooperative admin'&&in_array($newStatus,['In Transit','Delivered'],true)){$pdo->rollBack();echo json_encode(['success'=>false,'message'=>'Deliveries are done by registered logistics providers. Choose a provider in Logistics; the provider updates the delivery status.']);exit;}
 $current=trim($order['status']); $valid=(($current==='Pending'&&in_array($newStatus,['Confirmed','Rejected'],true))||($current==='Confirmed'&&$newStatus==='In Transit')||($current==='In Transit'&&$newStatus==='Delivered'));
 if(!$valid){$pdo->rollBack();echo json_encode(['success'=>false,'message'=>"Cannot change an order from {$current} to {$newStatus}."]);exit;}
 if($newStatus==='In Transit'){
  // Delivery starts only after the buyer paid the cooperative (confirmed) and agreed to the provider's terms.
  $g=$pdo->prepare('SELECT payment_status,fee_agree,delivery_fee FROM orders WHERE id=?');$g->execute([$orderId]);$gr=$g->fetch(PDO::FETCH_ASSOC);
  if(strtolower(trim((string)($gr['payment_status']??'')))!=='paid'){$pdo->rollBack();echo json_encode(['success'=>false,'message'=>'The cooperative has not confirmed the buyer\'s payment yet.']);exit;}
  if($gr['delivery_fee']===null||($gr['fee_agree']??'')!=='Agreed'){$pdo->rollBack();echo json_encode(['success'=>false,'message'=>'The buyer has not agreed to your delivery terms yet. Delivery can start after the buyer agrees.']);exit;}
 }
 if($newStatus==='Rejected'){
  $ps=$pdo->prepare('SELECT quantity FROM products WHERE id=? FOR UPDATE');$ps->execute([(int)$order['product_id']]);$product=$ps->fetch(PDO::FETCH_ASSOC);
  if(!$product){$pdo->rollBack();echo json_encode(['success'=>false,'message'=>'Product no longer exists.']);exit;}
  $newQty=(float)$product['quantity']+(float)$order['quantity'];$up=$pdo->prepare('UPDATE products SET quantity=?,status=? WHERE id=?');$up->execute([$newQty,'Available',(int)$order['product_id']]);
 }
 $up=$pdo->prepare('UPDATE orders SET status=? WHERE id=?');$up->execute([$newStatus,$orderId]);

 // 9.13.5 — notify the buyer about the order status change.
 $statusMessages = [
  'Confirmed' => 'Your order has been confirmed by the cooperative.',
  'Rejected' => 'Your order has been rejected by the cooperative.',
  'In Transit' => 'Your order has been dispatched and is now in transit.',
  'Delivered' => 'Your order has been delivered successfully.'
 ];
 $message = $statusMessages[$newStatus] ?? ('Your order status changed to ' . $newStatus . '.');
 createNotification(
  $pdo,
  (int)$order['user_id'],
  'Order Status Updated',
  'Order #ORD-' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT) . ' — ' . $message,
  'order'
 );

 if($role==='logistics'){
  createNotification($pdo,(int)$order['supplier_id'],'Delivery update','Order #ORD-'.str_pad((string)$orderId,5,'0',STR_PAD_LEFT).' ('.$order['product_name'].') is now '.$newStatus.'.','order');
 }

 $pdo->commit();
 echo json_encode(['success'=>true,'message'=>'Order status updated successfully.','order_id'=>$orderId,'status'=>$newStatus]);
}catch(PDOException $e){if($pdo->inTransaction())$pdo->rollBack();http_response_code(500);echo json_encode(['success'=>false,'message'=>'Could not update the order.']);}
exit;
?>
