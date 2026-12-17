<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
require_once __DIR__ . '/profile_helper.php';

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success'=>false,'message'=>'Please login first.']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
// Role is read from the database so a role changed by an admin applies at once.
$roleStmt = $pdo->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
$roleStmt->execute([$userId]);
$role = trim((string)$roleStmt->fetchColumn());
$roleKey = strtolower($role);

try {
    ensureProfileColumns($pdo);
    $base = 'SELECT o.id,o.user_id,o.product_id,p.product_name,p.unit,o.quantity,o.unit_price,o.total_price,o.delivery_date,o.delivery_address,o.payment_method,o.payment_status,o.status,o.created_at,b.name AS buyer_name,b.email AS buyer_email,s.name AS supplier_name,s.email AS supplier_email,s.bank_name AS supplier_bank_name,s.bank_account_name AS supplier_bank_holder,s.bank_account_number AS supplier_bank_number,b.bank_name AS buyer_bank_name,b.bank_account_name AS buyer_bank_holder,b.bank_account_number AS buyer_bank_number FROM orders o INNER JOIN products p ON p.id=o.product_id LEFT JOIN users b ON b.id=o.user_id LEFT JOIN users s ON s.id=p.user_id';

    if ($roleKey === 'cooperative admin') {
        $stmt = $pdo->prepare($base.' WHERE p.user_id=? ORDER BY o.created_at DESC');
        $stmt->execute([$userId]);
    } elseif ($roleKey === 'system admin') {
        $stmt = $pdo->query($base.' ORDER BY o.created_at DESC');
    } elseif (in_array($roleKey, ['hotel manager','wholesaler'], true)) {
        $stmt = $pdo->prepare($base.' WHERE o.user_id=? ORDER BY o.created_at DESC');
        $stmt->execute([$userId]);
    } else {
        http_response_code(403);
        echo json_encode(['success'=>false,'message'=>'Your account role cannot access payments.']);
        exit;
    }

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $isSupplier = ($roleKey === 'cooperative admin');
    $isBuyer = in_array($roleKey, ['hotel manager','wholesaler'], true);

    // Bank details of the other side of an order: a buyer sees the supplier's account (to pay),
    // a supplier sees the buyer's (for refunds). Never for cancelled/rejected orders, never both sides,
    // and not for admins (they only see them when they are part of an order themselves).
    foreach ($rows as &$r) {
        $live = !in_array(strtolower((string)$r['status']), ['cancelled','rejected'], true);
        $prefix = $isBuyer ? 'supplier' : ($isSupplier ? 'buyer' : null);
        $r['counter_bank'] = null;
        if ($prefix !== null && $live && !empty($r[$prefix . '_bank_number'])) {
            $r['counter_bank'] = [
                'bank_name'      => $r[$prefix . '_bank_name'],
                'account_name'   => $r[$prefix . '_bank_holder'],
                'account_number' => $r[$prefix . '_bank_number']
            ];
        }
        foreach (['supplier','buyer'] as $side) {
            unset($r[$side . '_bank_name'], $r[$side . '_bank_holder'], $r[$side . '_bank_number']);
        }
    }
    unset($r);

    echo json_encode([
        'success'=>true,
        'role'=>$role,
        'payments'=>$rows
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Could not load payments. Make sure the payment_status column exists in orders.']);
}
exit;
?>
