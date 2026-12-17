<?php
// Buyer taps "Pay with Chapa": we create a Chapa checkout for ONE order and return its link.
// The amount always comes from our database, never from the browser.
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
require_once 'chapa_helper.php';

function out($ok, $msg = '', $extra = [], $code = 200) { http_response_code($code); echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra)); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Invalid request method.', [], 405);
if (empty($_SESSION['user_id'])) out(false, 'Please login first.', [], 401);
if (!chapaEnabled()) out(false, 'Online payment is not set up yet. Ask the administrator to add CHAPA_SECRET_KEY in api/config.local.php.', [], 503);

$userId = (int)$_SESSION['user_id'];
$orderId = (int)($_POST['order_id'] ?? 0);
if ($orderId <= 0) out(false, 'Invalid order.');

try {
    ensureChapaTable($pdo);
    $s = $pdo->prepare('SELECT o.id, o.total_price, o.status, o.payment_status, o.payment_method, p.product_name,
                               u.name, u.email, u.phone
                        FROM orders o INNER JOIN products p ON p.id = o.product_id INNER JOIN users u ON u.id = o.user_id
                        WHERE o.id = ? AND o.user_id = ? LIMIT 1');
    $s->execute([$orderId, $userId]);
    $o = $s->fetch(PDO::FETCH_ASSOC);
    if (!$o) out(false, 'Order not found.', [], 404);
    if (strtolower($o['payment_status']) === 'paid') out(false, 'This order is already paid.');
    if (in_array(strtolower($o['status']), ['cancelled', 'rejected'], true)) out(false, 'This order was cancelled or rejected.');
    if ($o['payment_method'] !== CHAPA_METHOD) out(false, 'This order uses a different payment method.');
    $amount = round((float)$o['total_price'], 2);
    if ($amount <= 0) out(false, 'Invalid order amount.');

    $txRef = 'IC' . $orderId . '-' . bin2hex(random_bytes(6));
    $pdo->prepare('INSERT INTO chapa_payments (order_id, tx_ref, amount) VALUES (?,?,?)')->execute([$orderId, $txRef, $amount]);

    // Where Chapa sends the browser back to / calls us.
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $scriptBase = preg_replace('#(?:/backend)?/api$#', '', str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api')));
    $base = (defined('APP_URL') && APP_URL !== '') ? rtrim(APP_URL, '/')
          : ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim((string)$scriptBase, '/\\');
    $parts = preg_split('/\s+/', trim((string)$o['name']), 2);
    $firstName = $parts[0] !== '' ? $parts[0] : 'Customer';
    $lastName = $parts[1] ?? 'Interconnect';
    $ph = chapaPhone($o['phone']);
    $returnUrl = $base . '/index.html?chapa_return=' . urlencode($txRef);
    $callbackUrl = $base . '/api/chapa_webhook.php';

    if (chapaIsV2()) {
        $customer = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $o['email'],
        ];
        if (($phV2 = chapaPhoneV2($o['phone'])) !== null) $customer['phone_number'] = $phV2;
        $payload = [
            'amount' => (int)round($amount * 100),
            'currency' => 'ETB',
            'merchant_reference' => $txRef,
            'customer' => $customer,
            'meta' => [
                'order_id' => 'ORD-' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT),
            ],
            'customization' => [
                'title' => 'Order #' . $orderId,
                'description' => 'Payment for order ' . $orderId,
            ],
        ];
        if (stripos($returnUrl, 'https://') === 0) {
            $payload['return_url'] = $returnUrl;
        }
        if (stripos($callbackUrl, 'https://') === 0) {
            $payload['callback_url'] = $callbackUrl;
        }
        [$code, $j, $err] = chapaRequest('POST', '/payments/hosted', $payload, ['Idempotency-Key: ' . $txRef]);
    } else {
        $payload = [
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => 'ETB',
            'email' => $o['email'],
            'first_name' => $firstName,
            'last_name' => $lastName,
            'tx_ref' => $txRef,
            'callback_url' => $callbackUrl,
            'return_url' => $returnUrl,
            'customization' => ['title' => 'Interconnect', 'description' => 'Order ' . $orderId],
        ];
        if ($ph !== null) $payload['phone_number'] = $ph;
        [$code, $j, $err] = chapaRequest('POST', '/transaction/initialize', $payload);
    }

    $url = is_array($j) ? ($j['data']['checkout_url'] ?? null) : null;
    if (!$url) {
        error_log('chapa init failed (HTTP ' . $code . '): ' . json_encode($j) . ' ' . $err);
        $msg = is_array($j) && !empty($j['message']) ? (is_string($j['message']) ? $j['message'] : json_encode($j['message'])) : 'Could not reach Chapa.';
        error_log('chapa key used: ' . chapaKeyHint());
        out(false, 'Chapa said: ' . $msg . ' [Key sent: ' . chapaKeyHint() . ']', [], 502);
    }
    $paymentRef = is_array($j) ? (string)($j['data']['payment_reference'] ?? '') : '';
    if ($paymentRef !== '') {
        $pdo->prepare('UPDATE chapa_payments SET chapa_reference = ? WHERE tx_ref = ?')->execute([substr($paymentRef, 0, 100), $txRef]);
    }
    out(true, 'OK', ['checkout_url' => $url, 'tx_ref' => $txRef]);
} catch (PDOException $e) {
    error_log('chapa_init: ' . $e->getMessage());
    out(false, 'Could not start the payment.', [], 500);
}
