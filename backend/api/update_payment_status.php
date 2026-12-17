<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
require_once 'notification_events.php'; // የተካተተ

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success'=>false,'message'=>'Invalid request method.']);
    exit;
}
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success'=>false,'message'=>'Please login first.']);
    exit;
}

$roleKey = strtolower(trim($_SESSION['role'] ?? ''));
if (!in_array($roleKey, ['cooperative admin','system admin'], true)) {
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'Only a Cooperative Admin can update payment status.']);
    exit;
}

$orderId = (int)($_POST['order_id'] ?? 0);
$paymentStatus = trim($_POST['payment_status'] ?? '');
$allowed = ['Pending','Paid','Failed','Refunded'];

if ($orderId <= 0 || !in_array($paymentStatus, $allowed, true)) {
    echo json_encode(['success'=>false,'message'=>'Invalid order or payment status.']);
    exit;
}

try {
    $buyerId = 0;
    $orderNumber = str_pad((string)$orderId, 5, '0', STR_PAD_LEFT);
    $oldPaymentStatus = null;
    if ($roleKey === 'cooperative admin') {
        $check = $pdo->prepare('SELECT o.id, o.user_id AS buyer_id, o.payment_status FROM orders o INNER JOIN products p ON p.id=o.product_id WHERE o.id=? AND p.user_id=? LIMIT 1');
        $check->execute([$orderId, (int)$_SESSION['user_id']]);
        $orderData = $check->fetch(PDO::FETCH_ASSOC);
        if (!$orderData) {
            http_response_code(404);
            echo json_encode(['success'=>false,'message'=>'Order not found for your cooperative.']);
            exit;
        }
        $buyerId = (int)$orderData['buyer_id'];
        $oldPaymentStatus = $orderData['payment_status'] ?? null;
    } else {
        $check = $pdo->prepare('SELECT user_id AS buyer_id, payment_status FROM orders WHERE id=? LIMIT 1');
        $check->execute([$orderId]);
        $orderData = $check->fetch(PDO::FETCH_ASSOC);
        if ($orderData) { $buyerId = (int)$orderData['buyer_id']; $oldPaymentStatus = $orderData['payment_status'] ?? null; }
    }

    // Online (Chapa) payments are confirmed only by Chapa itself, so nobody can mark them Paid by hand.
    if ($paymentStatus === 'Paid') {
        $m = $pdo->prepare('SELECT payment_method, payment_status FROM orders WHERE id=? LIMIT 1');
        $m->execute([$orderId]);
        $mr = $m->fetch(PDO::FETCH_ASSOC);
        if ($mr && strpos((string)$mr['payment_method'], 'Chapa') === 0 && strtolower((string)$mr['payment_status']) !== 'paid') {
            echo json_encode(['success'=>false,'message'=>'This order is paid online with Chapa. It becomes Paid automatically when the buyer completes the payment.']);
            exit;
        }
    }
    $stmt = $pdo->prepare('UPDATE orders SET payment_status=? WHERE id=?');
    $stmt->execute([$paymentStatus, $orderId]);

    // Notify the buyer only when the payment status actually changes.
    if ($buyerId > 0 && $oldPaymentStatus !== $paymentStatus) {
        create_notification(
            $pdo,
            $buyerId,
            'Payment Status Updated',
            'Payment for order #ORD-' . $orderNumber . ' is now ' . $paymentStatus . '.',
            'payment',
            $orderId
        );
    }

    echo json_encode(['success'=>true,'message'=>'Payment status updated successfully.','payment_status'=>$paymentStatus]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Could not update payment status. Make sure the payment_status column exists in orders.']);
}
exit;
?>