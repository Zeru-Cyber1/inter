<?php
// System Admin only: remove an unfinished transaction (order + any uncompleted Chapa payment).
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$me = requireAdmin($pdo);
$orderId = (int)($_POST['order_id'] ?? 0);
if ($orderId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID.']);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'SELECT id, user_id, product_id, quantity, status, payment_status
         FROM orders
         WHERE id = ?
         FOR UPDATE'
    );
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Transaction not found.']);
        exit;
    }

    $orderStatus = strtolower(trim((string)($order['status'] ?? '')));
    $payStatus   = strtolower(trim((string)($order['payment_status'] ?? '')));
    if ($payStatus === 'paid' || in_array($orderStatus, ['delivered', 'completed'], true)) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Completed or paid transactions cannot be removed.']);
        exit;
    }

    // If stock was reserved by this order and never returned, restore it to the product.
    if (!in_array($orderStatus, ['cancelled', 'rejected'], true)) {
        $ps = $pdo->prepare('SELECT id, quantity FROM products WHERE id = ? FOR UPDATE');
        $ps->execute([(int)$order['product_id']]);
        $prod = $ps->fetch(PDO::FETCH_ASSOC);
        if ($prod) {
            $newQty = (float)$prod['quantity'] + (float)$order['quantity'];
            $pdo->prepare("UPDATE products SET quantity = ?, status = 'Available' WHERE id = ?")
                ->execute([$newQty, (int)$prod['id']]);
        }
    }

    // Remove any linked Chapa payment attempts if the table exists.
    try {
        $pdo->prepare('DELETE FROM chapa_payments WHERE order_id = ?')->execute([$orderId]);
    } catch (Throwable $ignored) {}

    $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$orderId]);
    $pdo->commit();

    $ref = '#ORD-' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT);
    auditLog(
        $pdo,
        'order.removed',
        $me,
        ['id' => $orderId, 'name' => $ref],
        'Removed unfinished transaction (status: ' . ($order['status'] ?: 'Pending') . ', payment: ' . ($order['payment_status'] ?: 'Pending') . ')'
    );

    echo json_encode(['success' => true, 'message' => "Unfinished transaction $ref removed.", 'order_id' => $orderId]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('admin_delete_transaction: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not remove the transaction.']);
}
