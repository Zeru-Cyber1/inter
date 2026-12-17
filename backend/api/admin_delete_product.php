<?php
// System Admin: remove a product that breaks quality rules. The admin cannot edit product details (only the owner can).
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/notification_helper.php';
$me = requireAdmin($pdo);
function out(bool $ok, string $msg, array $x = []): void { echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $x), JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Invalid request method.');
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'InterconnectAdmin') { http_response_code(403); out(false, 'Invalid request.'); }
$id = (int)($_POST['product_id'] ?? 0);
$reason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 200);
if ($reason === '') out(false, 'Please write the reason (for example: quality problem).');
try {
    $st = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1"); $st->execute([$id]); $p = $st->fetch(PDO::FETCH_ASSOC);
    if (!$p) out(false, 'Product not found.');
    $q = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE product_id = ? AND LOWER(TRIM(status)) NOT IN ('delivered','completed','cancelled','rejected')");
    $q->execute([$id]);
    if ((int)$q->fetchColumn() > 0) out(false, 'This product has unfinished orders. Cancel or finish those orders first (Admin Panel → Unfinished Transactions).');
    $h = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE product_id = ?"); $h->execute([$id]);
    $hasHistory = (int)$h->fetchColumn() > 0;
    if ($hasHistory) {
        // Order history must keep its product name, so the product is hidden instead of erased.
        $pdo->prepare("UPDATE products SET status = 'Unavailable', quantity = 0 WHERE id = ?")->execute([$id]);
        $how = 'removed from the marketplace (kept for order history)';
    } else {
        $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
        if (!empty($p['image'])) { $f = __DIR__ . '/../uploads/products/' . basename($p['image']); if (is_file($f)) @unlink($f); }
        $how = 'deleted';
    }
    createNotification($pdo, (int)$p['user_id'], 'Product removed by admin', 'Your product "' . $p['product_name'] . '" was ' . $how . ' by the System Admin. Reason: ' . $reason, 'product');
    auditLog($pdo, 'product.removed_by_admin', $me, ['id' => $p['user_id'], 'name' => $p['product_name']], $reason);
    out(true, '"' . $p['product_name'] . '" was ' . $how . '.', ['hidden_only' => $hasHistory]);
} catch (PDOException $e) {
    error_log('admin_delete_product: ' . $e->getMessage());
    http_response_code(500);
    out(false, 'Could not remove the product.' . (RESET_DEV_MODE ? ' ' . $e->getMessage() : ''));
}
