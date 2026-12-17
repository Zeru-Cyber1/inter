<?php
// Payment flow:  buyer pays the cooperative (goods)  ->  cooperative confirms  ->  delivery may start
//                delivery done + buyer confirmed receipt  ->  buyer pays logistics (fee)  ->  logistics confirms
// GET  ?action=info                      payment extras for every order I am part of
// GET  ?action=view&order_id=&target=    open a receipt file (buyer, payee or admin only)
// POST action=submit  order_id, target=supplier|carrier, reference, receipt (jpg/png/webp/pdf, 3 MB)
// POST action=confirm order_id, target   payee confirms the money arrived
// POST action=reject  order_id, target, note   payee says the receipt is not right
require_once __DIR__ . '/session.php';
require_once 'db.php';
require_once 'notification_helper.php';
require_once 'delivery_helper.php';
require_once 'payment_flow_helper.php';
require_once 'profile_helper.php';

if (!function_exists('parseDeliveryTerms')) {
    function parseDeliveryTerms(array $in)
    {
        $fee = $in['delivery_fee'] ?? '';
        if (!is_numeric($fee) || (float)$fee <= 0 || (float)$fee > 10000000) return 'Enter your delivery fee (ETB).';
        $km = trim((string)($in['distance_km'] ?? ''));
        if ($km !== '' && (!is_numeric($km) || (float)$km < 0 || (float)$km > 5000)) return 'Distance must be between 0 and 5000 km.';
        $vehicle = trim((string)($in['vehicle'] ?? ''));
        if (!in_array($vehicle, ['Motorbike', 'Three-wheeler (Bajaj)', 'Pickup / small truck', 'Truck', 'Minibus / van', 'Other'], true)) return 'Choose a vehicle type.';
        return [(float)$fee, $km === '' ? null : (float)$km, $vehicle, mb_substr(trim((string)($in['eta'] ?? '')), 0, 80), mb_substr(trim((string)($in['terms'] ?? '')), 0, 500)];
    }
}

function out(bool $ok, string $msg, array $extra = [], int $code = 200): void
{
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($code);
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['user_id'])) out(false, 'Please login first.', [], 401);
$userId = (int)$_SESSION['user_id'];
$action = trim($_REQUEST['action'] ?? '');
$dir = __DIR__ . '/../uploads/receipts/';

try {
    ensureDeliveryColumns($pdo);
    ensurePaymentColumns($pdo);
    ensureProfileColumns($pdo);
    // Safety net: if an older payment_flow_helper.php is on the server, still create the delivery-terms columns.
    $have = array_column($pdo->query("SELECT COLUMN_NAME AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'")->fetchAll(PDO::FETCH_ASSOC), 'c');
    foreach (['fee_distance_km' => 'DECIMAL(8,1) NULL', 'fee_vehicle' => 'VARCHAR(40) NULL', 'fee_eta' => 'VARCHAR(80) NULL', 'fee_terms' => 'VARCHAR(500) NULL',
              'fee_agree' => "VARCHAR(12) NOT NULL DEFAULT 'Proposed'", 'fee_agree_note' => 'VARCHAR(255) NULL'] as $c => $d) {
        if (!in_array($c, $have, true)) $pdo->exec("ALTER TABLE orders ADD COLUMN $c $d");
    }

    $rs = $pdo->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
    $rs->execute([$userId]);
    $role = strtolower(trim((string)$rs->fetchColumn()));
    $isAdmin = $role === 'system admin';

    /* ---------- info ---------- */
    if ($action === 'info') {
        $sql = "SELECT o.id, o.user_id AS buyer_id, o.status, o.payment_method, o.payment_status, o.total_price, o.received_at,
                    o.carrier_id, o.carrier_accepted_at, o.delivery_fee, o.fee_status,
                    o.pay_receipt IS NOT NULL AS pay_has_receipt, o.pay_reference, o.pay_receipt_at, o.pay_reject_note,
                    o.fee_receipt IS NOT NULL AS fee_has_receipt, o.fee_reference, o.fee_receipt_at, o.fee_reject_note,
                    p.user_id AS supplier_id, s.name AS supplier_name, s.bank_name AS s_bank, s.bank_account_name AS s_holder, s.bank_account_number AS s_number, s.phone AS s_phone,
                    o.fee_distance_km, o.fee_vehicle, o.fee_eta, o.fee_terms, o.fee_agree, o.fee_agree_note, c.name AS carrier_name, c.bank_name AS c_bank, c.bank_account_name AS c_holder, c.bank_account_number AS c_number, c.phone AS c_phone
                FROM orders o INNER JOIN products p ON p.id = o.product_id
                LEFT JOIN users s ON s.id = p.user_id LEFT JOIN users c ON c.id = o.carrier_id";
        if ($role === 'cooperative admin')      { $st = $pdo->prepare($sql . ' WHERE p.user_id = ? ORDER BY o.id DESC LIMIT 500'); $st->execute([$userId]); }
        elseif ($role === 'logistics')          { $st = $pdo->prepare($sql . ' WHERE o.carrier_id = ? ORDER BY o.id DESC LIMIT 500'); $st->execute([$userId]); }
        elseif ($isAdmin)                       { $st = $pdo->query($sql . ' ORDER BY o.id DESC LIMIT 500'); }
        else                                    { $st = $pdo->prepare($sql . ' WHERE o.user_id = ? ORDER BY o.id DESC LIMIT 500'); $st->execute([$userId]); }
        $map = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $buyer = ((int)$r['buyer_id'] === $userId);
            $row = [
                'id' => (int)$r['id'], 'status' => $r['status'], 'payment_method' => $r['payment_method'], 'payment_status' => $r['payment_status'],
                'total_price' => $r['total_price'], 'received' => !empty($r['received_at']),
                'carrier_id' => $r['carrier_id'] ? (int)$r['carrier_id'] : null, 'carrier_accepted' => !empty($r['carrier_accepted_at']), 'carrier_name' => $r['carrier_name'],
                'delivery_fee' => $r['delivery_fee'] === null ? null : (float)$r['delivery_fee'], 'distance_km' => $r['fee_distance_km'], 'vehicle' => $r['fee_vehicle'], 'eta' => $r['fee_eta'], 'terms' => $r['fee_terms'], 'agree' => $r['fee_agree'] ?: 'Proposed', 'agree_note' => $r['fee_agree_note'], 'fee_status' => $r['fee_status'] ?: 'Unpaid',
                'pay_has_receipt' => (bool)$r['pay_has_receipt'], 'pay_reference' => $r['pay_reference'], 'pay_receipt_at' => $r['pay_receipt_at'], 'pay_reject_note' => $r['pay_reject_note'],
                'fee_has_receipt' => (bool)$r['fee_has_receipt'], 'fee_reference' => $r['fee_reference'], 'fee_receipt_at' => $r['fee_receipt_at'], 'fee_reject_note' => $r['fee_reject_note'],
            ];
            if ($buyer) {   // the buyer needs the payee's account to pay
                $row['supplier_bank'] = $r['s_number'] ? ['bank' => $r['s_bank'], 'holder' => $r['s_holder'], 'number' => $r['s_number']] : null;
                $row['supplier_phone'] = $r['s_phone'];
                $row['carrier_bank']  = $r['c_number'] ? ['bank' => $r['c_bank'], 'holder' => $r['c_holder'], 'number' => $r['c_number']] : null;
                $row['carrier_phone'] = $r['c_phone'];
            }
            $map[(string)$r['id']] = $row;
        }
        out(true, 'OK', ['orders' => $map, 'api_version' => 3]);
    }

    $orderId = (int)($_REQUEST['order_id'] ?? 0);
    $target  = trim($_REQUEST['target'] ?? '');
    if (in_array($action, ['agree', 'decline_terms', 'revise'], true)) $target = 'carrier';
    if ($orderId <= 0 || !in_array($target, ['supplier', 'carrier'], true)) out(false, 'Invalid request.');

    $s = $pdo->prepare('SELECT o.*, p.user_id AS supplier_id, p.product_name FROM orders o INNER JOIN products p ON p.id = o.product_id WHERE o.id = ? LIMIT 1');
    $s->execute([$orderId]);
    $o = $s->fetch(PDO::FETCH_ASSOC);
    if (!$o) out(false, 'Order not found.', [], 404);
    $ref = orderRef($orderId);
    $buyerId = (int)$o['user_id'];
    $payeeId = $target === 'supplier' ? (int)$o['supplier_id'] : (int)($o['carrier_id'] ?? 0);
    $isBuyer = ($buyerId === $userId);
    $isPayee = ($payeeId > 0 && $payeeId === $userId);
    $fCol = $target === 'supplier' ? 'pay_receipt' : 'fee_receipt';
    $rCol = $target === 'supplier' ? 'pay_reference' : 'fee_reference';
    $tCol = $target === 'supplier' ? 'pay_receipt_at' : 'fee_receipt_at';
    $nCol = $target === 'supplier' ? 'pay_reject_note' : 'fee_reject_note';

    /* ---------- view the receipt ---------- */
    if ($action === 'view') {
        if (!$isBuyer && !$isPayee && !$isAdmin) { http_response_code(403); exit('Not allowed.'); }
        $fn = basename((string)$o[$fCol]);
        $path = $dir . $fn;
        if ($fn === '' || !is_file($path)) { http_response_code(404); exit('No receipt.'); }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) { http_response_code(415); exit('Unsupported.'); }
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="receipt-' . $orderId . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Invalid request method.', [], 405);
    if (in_array(strtolower((string)$o['status']), ['cancelled', 'rejected'], true)) out(false, 'This order is cancelled.');

    /* ---------- delivery terms: buyer agrees / declines, provider revises ---------- */
    if ($action === 'agree' || $action === 'decline_terms') {
        if (!$isBuyer) out(false, 'Only the buyer can answer the delivery terms.', [], 403);
        if ($o['delivery_fee'] === null) out(false, 'The provider has not quoted terms yet.');
        if (($o['fee_status'] ?? '') === 'Paid') out(false, 'The delivery fee is already paid.');
        if ($action === 'agree') {
            $pdo->prepare("UPDATE orders SET fee_agree = 'Agreed', fee_agree_note = NULL WHERE id = ?")->execute([$orderId]);
            createNotification($pdo, $payeeId, 'Delivery terms agreed', "$ref: the buyer agreed to your delivery terms (ETB " . number_format((float)$o['delivery_fee'], 2) . ').', 'order');
            out(true, 'You agreed to the delivery terms. You will pay the fee after you receive the goods.');
        }
        $note = mb_substr(trim($_POST['note'] ?? ''), 0, 250);
        $pdo->prepare("UPDATE orders SET fee_agree = 'Declined', fee_agree_note = ? WHERE id = ?")->execute([$note !== '' ? $note : 'Terms not accepted.', $orderId]);
        createNotification($pdo, $payeeId, 'Delivery terms declined', "$ref: the buyer did not accept your terms" . ($note !== '' ? ": $note" : '.') . ' Please revise them.', 'order');
        out(true, 'The provider was asked to revise the terms.');
    }
    if ($action === 'revise') {
        if (!$isPayee) out(false, 'Only the provider on this order can change the terms.', [], 403);
        if (($o['fee_status'] ?? '') === 'Paid') out(false, 'The delivery fee is already paid.');
        if (($o['fee_agree'] ?? '') === 'Agreed') out(false, 'The buyer already agreed to these terms.');
        $tp = parseDeliveryTerms($_POST);
        if (is_string($tp)) out(false, $tp);
        [$fee, $km, $vehicle, $eta, $terms] = $tp;
        $pdo->prepare("UPDATE orders SET delivery_fee = ?, fee_distance_km = ?, fee_vehicle = ?, fee_eta = ?, fee_terms = ?, fee_agree = 'Proposed', fee_agree_note = NULL WHERE id = ?")
            ->execute([$fee, $km, $vehicle, $eta, $terms, $orderId]);
        createNotification($pdo, $buyerId, 'Delivery terms updated', "$ref: the provider updated the delivery terms (ETB " . number_format($fee, 2) . '). Please review and agree.', 'order');
        out(true, 'Terms updated and sent to the buyer.');
    }

    /* ---------- buyer sends a receipt ---------- */
    if ($action === 'submit') {
        if (!$isBuyer) out(false, 'Only the buyer of this order can send a receipt.', [], 403);
        if ($payeeId <= 0) out(false, 'There is no logistics provider on this order yet.');
        $method = strtolower((string)$o['payment_method']);
        if ($target === 'supplier') {
            if (strtolower((string)$o['payment_status']) === 'paid') out(false, 'The cooperative already confirmed this payment.');
            if (strpos($method, 'chapa') !== false || strpos($method, 'cash') !== false) out(false, 'A receipt is only for Bank Transfer or Mobile Money payments.');
            $amount = (float)$o['total_price'];
        } else {
            if (empty($o['received_at'])) out(false, 'Confirm that you received the order first, then pay the delivery fee.');
            if ($o['delivery_fee'] === null) out(false, 'The logistics provider has not set a delivery fee.');
            if (($o['fee_agree'] ?? '') !== 'Agreed') out(false, 'Agree to the delivery terms first.');
            if (($o['fee_status'] ?? '') === 'Paid') out(false, 'The delivery fee is already paid.');
            $amount = (float)$o['delivery_fee'];
        }
        $reference = trim($_POST['reference'] ?? '');
        if ($reference === '' || mb_strlen($reference) > 100) out(false, 'Enter the transaction / reference number.');
        if (!isset($_FILES['receipt']) || $_FILES['receipt']['error'] === UPLOAD_ERR_NO_FILE) out(false, 'Attach a photo or PDF of the receipt.');
        $f = $_FILES['receipt'];
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > 3 * 1024 * 1024) out(false, 'The file is too large. Maximum size is 3 MB.');
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) out(false, 'Upload failed. Please try again.');
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'][$mime] ?? null;
        if (!$ext) out(false, 'Only JPG, PNG, WebP or PDF files are allowed.');
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) out(false, 'Server could not save the receipt.', [], 500);
        @file_put_contents($dir . '.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $dir . $name)) out(false, 'Server could not save the receipt.', [], 500);

        $old = (string)$o[$fCol];
        $pdo->prepare("UPDATE orders SET $fCol = ?, $rCol = ?, $tCol = NOW(), $nCol = NULL WHERE id = ?")->execute([$name, $reference, $orderId]);
        if ($old !== '' && is_file($dir . basename($old))) @unlink($dir . basename($old));

        $me = $pdo->prepare('SELECT name FROM users WHERE id = ?'); $me->execute([$userId]);
        $buyerName = (string)$me->fetchColumn();
        $what = $target === 'supplier' ? 'the products' : 'the delivery fee';
        $text = "💳 Payment receipt for $ref ($what)\nAmount: ETB " . number_format($amount, 2) . "\nReference: $reference\nOpen it in " . ($target === 'supplier' ? 'Payments' : 'Logistics') . ' to view the receipt and confirm.';
        try {
            $pdo->prepare('INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)')->execute([$userId, $payeeId, $text]);
        } catch (PDOException $e) { error_log('payment_receipt message: ' . $e->getMessage()); }
        createNotification($pdo, $payeeId, 'Payment receipt received', "$buyerName sent a receipt for $ref (ETB " . number_format($amount, 2) . ", ref $reference). Please check and confirm.", 'payment');
        out(true, 'Receipt sent. You will be notified when it is confirmed.');
    }

    /* ---------- payee confirms / rejects ---------- */
    if ($action === 'confirm' || $action === 'reject') {
        if (!$isPayee && !($isAdmin && $target === 'supplier')) out(false, 'Only the person being paid can do this.', [], 403);
        if ($action === 'reject') {
            $note = mb_substr(trim($_POST['note'] ?? ''), 0, 250);
            if ($o[$fCol] === null || $o[$fCol] === '') out(false, 'There is no receipt to reject.');
            $pdo->prepare("UPDATE orders SET $nCol = ? WHERE id = ?")->execute([$note !== '' ? $note : 'Receipt not accepted.', $orderId]);
            $pdo->prepare("UPDATE orders SET $tCol = NULL WHERE id = ?")->execute([$orderId]);
            createNotification($pdo, $buyerId, 'Receipt not accepted', "$ref: your payment receipt was not accepted" . ($note !== '' ? ": $note" : '.') . ' Please send a correct receipt.', 'payment');
            out(true, 'Receipt rejected. The buyer was told to send a new one.');
        }
        if ($target === 'supplier') {
            $pdo->prepare("UPDATE orders SET payment_status = 'Paid', pay_reject_note = NULL WHERE id = ?")->execute([$orderId]);
            createNotification($pdo, $buyerId, 'Payment confirmed', "$ref: the cooperative confirmed your payment. Delivery can now be arranged.", 'payment');
            out(true, 'Payment confirmed. You can now choose a logistics provider.');
        }
        if (strtolower((string)$o['status']) !== 'delivered') out(false, 'You can confirm the fee after the delivery is completed.');
        $pdo->prepare("UPDATE orders SET fee_status = 'Paid', fee_paid_at = NOW(), fee_reject_note = NULL WHERE id = ?")->execute([$orderId]);
        createNotification($pdo, $buyerId, 'Delivery fee confirmed', "$ref: the logistics provider confirmed your delivery fee payment. Thank you!", 'payment');
        out(true, 'Delivery fee payment confirmed.');
    }

    out(false, 'Unknown action.');
} catch (PDOException $e) {
    error_log('payment_receipt error: ' . $e->getMessage());
    $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    out(false, 'Could not complete the action.' . ($local ? ' (' . $e->getMessage() . ')' : ''), [], 500);
}
