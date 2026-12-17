<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
require_once 'notification_helper.php';
require_once 'delivery_helper.php';
require_once 'payment_flow_helper.php';

function out(bool $ok, string $msg, array $extra = [], int $code = 200): void
{
    http_response_code($code);
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Invalid request method.', [], 405);
if (empty($_SESSION['user_id'])) out(false, 'Please login first.', [], 401);

$userId = (int)$_SESSION['user_id'];
$role   = strtolower(trim($_SESSION['role'] ?? ''));
$action = trim($_POST['action'] ?? '');
$orderId = (int)($_POST['order_id'] ?? 0);

try {
    ensureDeliveryColumns($pdo);
    ensurePaymentColumns($pdo);

    /* ---- Cooperative: which logistics providers are registered? ---- */
    if ($action === 'list_carriers') {
        if (!in_array($role, ['cooperative admin', 'system admin', 'hotel manager', 'wholesaler'], true)) out(false, 'Not allowed.', [], 403);
        ensureDeliveryColumns($pdo);
        $s = $pdo->query("SELECT u.id, u.name, u.organization, u.phone, u.email,
                (SELECT ROUND(AVG(r.rating),1) FROM carrier_reviews r WHERE r.carrier_id = u.id) AS avg_rating,
                (SELECT COUNT(*) FROM carrier_reviews r WHERE r.carrier_id = u.id) AS review_count
            FROM users u WHERE u.role = 'Logistics' AND u.status <> 'Suspended' ORDER BY u.name ASC LIMIT 500");
        out(true, 'OK', ['carriers' => $s->fetchAll(PDO::FETCH_ASSOC)]);
    }

    if ($orderId <= 0) out(false, 'Invalid order.');

    $s = $pdo->prepare(
        'SELECT o.id, o.user_id AS buyer_id, o.payment_status, o.status, o.carrier_id, o.carrier_accepted_at, o.dispatched_at, o.delivery_address,
                p.user_id AS supplier_id, p.product_name
         FROM orders o INNER JOIN products p ON p.id = o.product_id WHERE o.id = ? LIMIT 1'
    );
    $s->execute([$orderId]);
    $o = $s->fetch(PDO::FETCH_ASSOC);
    if (!$o) out(false, 'Order not found.', [], 404);
    $ref = orderRef($orderId);

    /* ---- Cooperative: ask for delivery (a chosen provider, or open to all providers) ---- */
    if ($action === 'request_delivery') {
        if (!in_array($role, ['cooperative admin', 'system admin'], true)) out(false, 'Only the cooperative can request a delivery.', [], 403);
        if ($role === 'cooperative admin' && (int)$o['supplier_id'] !== $userId) out(false, 'You can only manage orders for your own products.', [], 403);
        if (trim($o['status']) !== 'Confirmed') out(false, 'Only confirmed orders can be sent for delivery.');
        if (!empty($o['carrier_accepted_at'])) out(false, 'A logistics provider already accepted this delivery.');
        if (strtolower(trim((string)$o['payment_status'])) !== 'paid') out(false, 'Delivery cannot start before you confirm the buyer\'s payment. Confirm the payment first.');

        $carrierId = (int)($_POST['carrier_id'] ?? 0);
        if ($carrierId > 0) {
            $c = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'Logistics' AND status <> 'Suspended' LIMIT 1");
            $c->execute([$carrierId]);
            if (!$c->fetch()) out(false, 'That logistics provider was not found.');
        }

        $pdo->prepare('UPDATE orders SET dispatched_at = NOW(), carrier_id = ?, carrier_accepted_at = NULL WHERE id = ?')
            ->execute([$carrierId > 0 ? $carrierId : null, $orderId]);

        $txt = 'New delivery job ' . $ref . ': ' . $o['product_name'] . ' to ' . $o['delivery_address'] . '. Open Logistics to accept it.';
        if ($carrierId > 0) {
            createNotification($pdo, $carrierId, 'New delivery job for you', $txt, 'order');
        } else {
            $all = $pdo->query("SELECT id FROM users WHERE role = 'Logistics' AND status <> 'Suspended' LIMIT 500")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($all as $cid) createNotification($pdo, (int)$cid, 'New delivery job available', $txt, 'order');
        }
        out(true, $carrierId > 0 ? 'The delivery request was sent to the logistics provider.' : 'The delivery request is now open to all logistics providers.');
    }

    /* ---- Logistics provider: accept / decline ---- */
    if ($action === 'accept' || $action === 'decline') {
        if ($role !== 'logistics') out(false, 'Only logistics providers can do this.', [], 403);

        if ($action === 'accept') {
            if (strtolower(trim((string)$o['payment_status'])) !== 'paid') out(false, 'The cooperative has not confirmed the buyer\'s payment yet.');
            $tp = parseDeliveryTerms($_POST);
            if (is_string($tp)) out(false, $tp);
            [$fee, $km, $vehicle, $eta, $terms] = $tp;
            $u = $pdo->prepare(
                "UPDATE orders SET carrier_id = ?, carrier_accepted_at = NOW(), delivery_fee = ?, fee_status = 'Unpaid', fee_distance_km = ?, fee_vehicle = ?, fee_eta = ?, fee_terms = ?, fee_agree = 'Proposed', fee_agree_note = NULL
                 WHERE id = ? AND status = 'Confirmed' AND dispatched_at IS NOT NULL
                   AND (carrier_id IS NULL OR (carrier_id = ? AND carrier_accepted_at IS NULL))"
            );
            $u->execute([$userId, $fee, $km, $vehicle, $eta, $terms, $orderId, $userId]);
            if ($u->rowCount() !== 1) out(false, 'This job is no longer available (another provider took it, or it was changed).');

            $me = $pdo->prepare('SELECT name FROM users WHERE id = ?'); $me->execute([$userId]);
            $name = (string)$me->fetchColumn();
            createNotification($pdo, (int)$o['supplier_id'], 'Delivery accepted', $ref . ' (' . $o['product_name'] . ') was accepted by ' . $name . '.', 'order');
            createNotification($pdo, (int)$o['buyer_id'], 'Delivery arranged', $ref . ': ' . $name . ' will deliver your order proposed delivery terms: ETB ' . number_format($fee, 2) . ' (' . $vehicle . ($km !== null ? ', ' . $km . ' km' : '') . '). Please review and agree in Logistics. The fee is paid after you receive the goods.', 'order');
            out(true, 'Job accepted. You can now contact the cooperative and the buyer.');
        }

        // decline: only a job given to me and not accepted yet, or one I accepted but did not start
        $u = $pdo->prepare("UPDATE orders SET carrier_id = NULL, carrier_accepted_at = NULL WHERE id = ? AND carrier_id = ? AND status = 'Confirmed'");
        $u->execute([$orderId, $userId]);
        if ($u->rowCount() !== 1) out(false, 'You cannot give up this job any more.');
        createNotification($pdo, (int)$o['supplier_id'], 'Delivery job released', $ref . ' (' . $o['product_name'] . ') was released by the logistics provider and is open again.', 'order');
        out(true, 'You released this job. It is open to other providers again.');
    }

    out(false, 'Unknown action.');

} catch (PDOException $e) {
    error_log('carrier_actions error: ' . $e->getMessage());
    out(false, 'Could not complete the action.', [], 500);
}
