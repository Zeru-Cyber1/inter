<?php
// System Admin: unfinished transactions (orders). List them, cancel one (stock goes back, everyone is told), remove a cancelled one.
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/notification_helper.php';
$me = requireAdmin($pdo);

function out(bool $ok, string $msg = '', array $extra = []): void { echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE); exit; }
function ref(int $id): string { return '#ORD-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT); }

$action = $_REQUEST['action'] ?? 'list';
try {
    if ($action === 'list') {
        $rows = $pdo->query(
            "SELECT o.id, o.status, o.total_price, o.quantity, o.created_at, o.payment_status, p.product_name, p.unit,
                    b.name AS buyer, s.name AS supplier, DATEDIFF(NOW(), o.created_at) AS age_days
             FROM orders o
             LEFT JOIN products p ON p.id = o.product_id
             LEFT JOIN users b ON b.id = o.user_id
             LEFT JOIN users s ON s.id = p.user_id
             WHERE LOWER(TRIM(o.status)) NOT IN ('delivered','completed')
             ORDER BY (LOWER(TRIM(o.status)) = 'cancelled') ASC, o.id DESC LIMIT 200"
        )->fetchAll(PDO::FETCH_ASSOC);
        out(true, '', ['orders' => $rows]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Invalid request method.');
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'InterconnectAdmin') { http_response_code(403); out(false, 'Invalid request.'); }
    $id = (int)($_POST['order_id'] ?? 0);
    $reason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 200);

    $pdo->beginTransaction();
    $st = $pdo->prepare("SELECT o.*, p.user_id AS supplier_id, p.product_name FROM orders o LEFT JOIN products p ON p.id = o.product_id WHERE o.id = ? FOR UPDATE");
    $st->execute([$id]);
    $o = $st->fetch(PDO::FETCH_ASSOC);
    if (!$o) { $pdo->rollBack(); out(false, 'Order not found.'); }
    $status = strtolower(trim((string)$o['status']));

    if ($action === 'cancel') {
        if (in_array($status, ['delivered', 'completed'], true)) { $pdo->rollBack(); out(false, 'A finished order cannot be removed.'); }
        if ($status === 'cancelled') { $pdo->rollBack(); out(false, 'Already cancelled.'); }
        if ($reason === '') { $pdo->rollBack(); out(false, 'Please write the reason.'); }
        if ($o['product_id']) {
            $pdo->prepare("UPDATE products SET quantity = quantity + ?, status = 'Available' WHERE id = ? AND status <> 'Unavailable'")->execute([(float)$o['quantity'], (int)$o['product_id']]);
        }
        $pdo->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = ?")->execute([$id]);
        $msg = 'Order ' . ref($id) . ' (' . $o['product_name'] . ') was cancelled by the System Admin. Reason: ' . $reason;
        createNotification($pdo, (int)$o['user_id'], 'Order cancelled by admin', $msg, 'order');
        if (!empty($o['supplier_id'])) createNotification($pdo, (int)$o['supplier_id'], 'Order cancelled by admin', $msg, 'order');
        if (!empty($o['carrier_id'])) createNotification($pdo, (int)$o['carrier_id'], 'Order cancelled by admin', $msg, 'order');
        $pdo->commit();
        auditLog($pdo, 'order.cancelled_by_admin', $me, ['id' => $o['user_id'], 'name' => ref($id)], $reason);
        out(true, ref($id) . ' was cancelled and the stock was returned.');
    }

    if ($action === 'delete') {
        if ($status !== 'cancelled') { $pdo->rollBack(); out(false, 'Only cancelled orders can be removed. Cancel it first.'); }
        $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$id]);
        $pdo->commit();
        auditLog($pdo, 'order.removed_by_admin', $me, ['id' => $o['user_id'], 'name' => ref($id)], 'Cancelled order permanently removed');
        out(true, ref($id) . ' was removed.');
    }
    $pdo->rollBack();
    out(false, 'Unknown action.');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('admin_orders: ' . $e->getMessage());
    http_response_code(500);
    out(false, 'Could not complete the action.' . (RESET_DEV_MODE ? ' ' . $e->getMessage() : ''));
}
