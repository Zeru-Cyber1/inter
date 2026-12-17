<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
require_once 'notification_helper.php';
require_once 'delivery_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success'=>false,'message'=>'Invalid request method.']); exit; }
if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Please login first.']); exit; }

$userId  = (int)$_SESSION['user_id'];
$orderId = (int)($_POST['order_id'] ?? 0);
if ($orderId <= 0) { echo json_encode(['success'=>false,'message'=>'Invalid order.']); exit; }

try {
    ensureDeliveryColumns($pdo);

    $s = $pdo->prepare('SELECT o.id, o.user_id, o.status, o.received_at, o.delivery_address, o.carrier_id, p.user_id AS supplier_id, p.product_name
                        FROM orders o INNER JOIN products p ON p.id = o.product_id WHERE o.id = ? LIMIT 1');
    $s->execute([$orderId]);
    $o = $s->fetch(PDO::FETCH_ASSOC);

    // Only the buyer who placed the order can confirm that it arrived.
    if (!$o || (int)$o['user_id'] !== $userId) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'You can only confirm your own orders.']); exit; }
    if (trim($o['status']) !== 'Delivered') { echo json_encode(['success'=>false,'message'=>'The cooperative has not marked this order as delivered yet.']); exit; }
    if (!empty($o['received_at'])) { echo json_encode(['success'=>true,'message'=>'You already confirmed this delivery.','already'=>true]); exit; }

    $pdo->prepare('UPDATE orders SET received_at = NOW() WHERE id = ? AND received_at IS NULL')->execute([$orderId]);

    createNotification(
        $pdo,
        (int)$o['supplier_id'],
        'Delivery Confirmed',
        'Order #ORD-' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT) . ' (' . $o['product_name'] . ') was received by the buyer at ' . $o['delivery_address'] . '.',
        'order'
    );

    if (!empty($o['carrier_id'])) {
        createNotification($pdo, (int)$o['carrier_id'], 'Delivery confirmed', 'The buyer confirmed receipt of order #ORD-' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT) . '. Thank you!', 'order');
    }
    echo json_encode(['success'=>true,'message'=>'Thank you! Delivery confirmed.']);
} catch (PDOException $e) {
    error_log('confirm_delivery error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Could not confirm the delivery.']);
}
exit;
