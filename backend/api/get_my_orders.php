<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
require_once 'delivery_helper.php';
if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Please login first.']); exit; }
$userId = (int)$_SESSION['user_id']; $role = trim($_SESSION['role'] ?? ''); $roleKey = strtolower($role);
try {
    ensureDeliveryColumns($pdo);

    $base = 'SELECT o.id,o.user_id,o.product_id,p.user_id AS supplier_id,p.product_name,p.unit,o.quantity,o.unit_price,o.total_price,
        o.delivery_date,o.delivery_address,o.payment_method,o.payment_status,o.special_instructions,o.status,o.created_at,
        o.received_at,o.video_token,o.carrier_id,o.carrier_accepted_at,o.dispatched_at,
        b.name AS buyer_name,b.email AS buyer_email,b.phone AS buyer_phone,
        s.name AS supplier_name,s.email AS supplier_email,s.phone AS supplier_phone,s.organization AS supplier_org,s.location AS pickup_location,
        c.name AS carrier_name,c.email AS carrier_email,c.phone AS carrier_phone,
        (SELECT cr.rating FROM carrier_reviews cr WHERE cr.order_id=o.id ORDER BY cr.id DESC LIMIT 1) AS carrier_rating
        FROM orders o INNER JOIN products p ON p.id=o.product_id
        LEFT JOIN users b ON b.id=o.user_id LEFT JOIN users s ON s.id=p.user_id LEFT JOIN users c ON c.id=o.carrier_id';

    if ($roleKey === 'cooperative admin')      { $stmt = $pdo->prepare($base.' WHERE p.user_id=? ORDER BY o.created_at DESC'); $stmt->execute([$userId]); }
    elseif ($roleKey === 'system admin')       { $stmt = $pdo->query($base.' ORDER BY o.created_at DESC'); }
    elseif (in_array($roleKey, ['hotel manager','wholesaler'], true)) { $stmt = $pdo->prepare($base.' WHERE o.user_id=? ORDER BY o.created_at DESC'); $stmt->execute([$userId]); }
    elseif ($roleKey === 'logistics') {
        // My jobs, plus the open jobs that any provider may accept.
        $stmt = $pdo->prepare($base." WHERE o.carrier_id = ?
            OR (o.carrier_id IS NULL AND o.status = 'Confirmed' AND o.dispatched_at IS NOT NULL)
            ORDER BY (o.carrier_id IS NULL) DESC, o.delivery_date ASC");
        $stmt->execute([$userId]);
    }
    else { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Your account role cannot access orders.']); exit; }

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        if (empty($r['video_token'])) {
            $r['video_token'] = bin2hex(random_bytes(8));
            $pdo->prepare('UPDATE orders SET video_token=? WHERE id=?')->execute([$r['video_token'], (int)$r['id']]);
        }
        $r['carrier_accepted'] = !empty($r['carrier_accepted_at']);

        if ($roleKey === 'logistics') {
            // An open job shows only what is needed to decide; contact details appear after the provider accepts it.
            $mine = ((int)$r['carrier_id'] === $userId) && !empty($r['carrier_accepted_at']);
            $r['is_open'] = ((int)$r['carrier_id'] !== $userId);
            $r['is_offered'] = ((int)$r['carrier_id'] === $userId) && empty($r['carrier_accepted_at']);   // sent to me by the cooperative
            if (!$mine) {
                foreach (['buyer_name','buyer_email','buyer_phone','supplier_email','supplier_phone','unit_price','total_price','payment_method','payment_status'] as $k) $r[$k] = null;
                $r['buyer_name'] = 'Hidden until you accept';
            }
            unset($r['carrier_name'], $r['carrier_email'], $r['carrier_phone']);
        }
    }
    unset($r);
    echo json_encode(['success'=>true,'role'=>$role,'orders'=>$rows]);
} catch (PDOException $e) {
    error_log('get_my_orders error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Could not load orders. Check the orders and users tables.']);
}
exit;
?>
