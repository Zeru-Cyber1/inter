<?php
// The browser comes back from Chapa and asks: "was my payment successful?"
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
require_once 'chapa_helper.php';

if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['success' => false, 'message' => 'Please login first.']); exit; }
$txRef = trim($_GET['tx_ref'] ?? $_POST['tx_ref'] ?? '');
$orderId = (int)($_GET['order_id'] ?? $_POST['order_id'] ?? 0);
if ($txRef === '' && $orderId <= 0) { echo json_encode(['success' => false, 'message' => 'Invalid reference.']); exit; }
if ($txRef !== '' && !preg_match('/^IC\d+-[a-f0-9]{12}$/', $txRef)) { echo json_encode(['success' => false, 'message' => 'Invalid reference.']); exit; }

try {
    ensureChapaTable($pdo);
    if ($txRef === '' && $orderId > 0) {
        $latest = $pdo->prepare('SELECT tx_ref FROM chapa_payments WHERE order_id = ? ORDER BY id DESC LIMIT 1');
        $latest->execute([$orderId]);
        $txRef = (string)$latest->fetchColumn();
        if ($txRef === '') { echo json_encode(['success' => false, 'status' => 'unknown', 'message' => 'No Chapa payment started for this order yet.']); exit; }
    }
    // The buyer, the seller (cooperative), or a system admin may check payment status.
    $q = $pdo->prepare('SELECT o.user_id AS buyer_id, p.user_id AS seller_id FROM chapa_payments c INNER JOIN orders o ON o.id = c.order_id INNER JOIN products p ON p.id = o.product_id WHERE c.tx_ref = ? LIMIT 1');
    $q->execute([$txRef]);
    $parties = $q->fetch(PDO::FETCH_ASSOC);
    $role = strtolower(trim($_SESSION['role'] ?? ''));
    $uid = (int)$_SESSION['user_id'];
    if (!$parties || ((int)$parties['buyer_id'] !== $uid && (int)$parties['seller_id'] !== $uid && $role !== 'system admin')) {
        http_response_code(403); echo json_encode(['success' => false, 'message' => 'Not allowed.']); exit;
    }
    $r = chapaVerifyAndApply($pdo, $txRef);
    echo json_encode(['success' => $r['ok'], 'status' => $r['status'], 'message' => $r['message'], 'order_id' => $r['order_id']]);
} catch (Throwable $e) {
    error_log('chapa_verify: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not check the payment.']);
}
