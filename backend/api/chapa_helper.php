<?php
// Chapa (https://chapa.co) online payments: Telebirr, CBE Birr, bank apps and cards, in ETB.
// Settings live in api/config.local.php:  CHAPA_SECRET_KEY  (CHASECK_TEST-... for testing, CHASECK-... when live)

if (is_file(__DIR__ . '/defaults.php')) require_once __DIR__ . '/defaults.php';
if (!defined('CHAPA_PUBLIC_KEY')) define('CHAPA_PUBLIC_KEY', '');
if (!defined('CHAPA_SECRET_KEY')) define('CHAPA_SECRET_KEY', '');
if (!defined('CHAPA_API')) define('CHAPA_API', 'https://api.chapa.co/v1');

const CHAPA_METHOD = 'Chapa (Telebirr / CBE Birr / Card)';

/** The key exactly as it will be sent: spaces, line breaks and stray quotes from copy-paste are removed. */
function chapaKey(): string { return trim((string)CHAPA_SECRET_KEY, " \t\n\r\0\x0B'\""); }
function chapaEnabled(): bool { return chapaKey() !== ''; }
function chapaIsV2(): bool
{
    $k = chapaKey();
    return stripos($k, 'CHAPA_TEST_PRIV_') === 0
        || stripos($k, 'CHAPA_PRIV_') === 0
        || stripos((string)CHAPA_API, 'chapa.global') !== false;
}
function chapaApiBase(): string
{
    if (defined('CHAPA_API') && CHAPA_API !== '' && CHAPA_API !== 'https://api.chapa.co/v1') {
        return rtrim((string)CHAPA_API, '/');
    }
    return chapaIsV2() ? 'https://api.chapa.global/v2' : 'https://api.chapa.co/v1';
}

/** Safe description of the key (never the whole key) to help find copy-paste mistakes. */
function chapaKeyHint(): string
{
    $k = chapaKey();
    $kind = 'unknown type';
    if (stripos($k, 'CHASECK_TEST-') === 0 || stripos($k, 'CHASECK-') === 0) $kind = 'secret key (correct type)';
    elseif (stripos($k, 'CHAPA_TEST_PRIV_') === 0 || stripos($k, 'CHAPA_PRIV_') === 0) $kind = 'secret key (correct type)';
    elseif (stripos($k, 'CHAPUBK') === 0 || stripos($k, 'CHAPA_TEST_PUB') === 0 || stripos($k, 'CHAPA_PUB') === 0) $kind = 'PUBLIC key (wrong: use the Private/Secret key)';
    return substr($k, 0, 13) . '… (' . strlen($k) . ' characters, ' . $kind . ')';
}

function ensureChapaTable(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS chapa_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        tx_ref VARCHAR(60) NOT NULL,
        amount DECIMAL(14,2) NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'initiated',
        chapa_reference VARCHAR(100) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        paid_at DATETIME NULL,
        UNIQUE KEY uq_chapa_tx (tx_ref),
        INDEX idx_chapa_order (order_id)
    )");
    $done = true;
}

/** Calls the Chapa API. Returns [httpCode, decodedJson|null, curlError]. */
function chapaRequest(string $method, string $path, ?array $body = null, array $extraHeaders = []): array
{
    $ch = curl_init(chapaApiBase() . $path);
    $headers = array_merge(['Authorization: Bearer ' . chapaKey(), 'Accept: application/json'], $extraHeaders);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_CUSTOMREQUEST => $method,
    ]);
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, is_string($raw) ? json_decode($raw, true) : null, $err];
}

/** Chapa v1 wants 09xxxxxxxx or 07xxxxxxxx; anything else is simply left out. */
function chapaPhone(?string $phone): ?string
{
    $d = preg_replace('/\D+/', '', (string)$phone);
    if (strpos($d, '251') === 0 && strlen($d) === 12) $d = '0' . substr($d, 3);
    if (strlen($d) === 9 && ($d[0] === '9' || $d[0] === '7')) $d = '0' . $d;
    return preg_match('/^0[79]\d{8}$/', $d) ? $d : null;
}

/** Chapa v2 expects 2519xxxxxxxx or 2517xxxxxxxx; anything else is left out. */
function chapaPhoneV2(?string $phone): ?string
{
    $local = chapaPhone($phone);
    return $local !== null ? '251' . substr($local, 1) : null;
}

/**
 * Asks Chapa whether tx_ref was really paid and, if so, marks the order Paid (once).
 * Never trusts the browser or the webhook body: the answer always comes from Chapa itself.
 * Returns ['ok'=>bool, 'status'=>'paid'|'pending'|'failed'|'unknown', 'message'=>string, 'order_id'=>int]
 */
function chapaVerifyAndApply(PDO $pdo, string $txRef): array
{
    ensureChapaTable($pdo);
    $s = $pdo->prepare('SELECT * FROM chapa_payments WHERE tx_ref = ? LIMIT 1');
    $s->execute([$txRef]);
    $pay = $s->fetch(PDO::FETCH_ASSOC);
    if (!$pay) return ['ok' => false, 'status' => 'unknown', 'message' => 'Unknown payment reference.', 'order_id' => 0];
    $orderId = (int)$pay['order_id'];
    if ($pay['status'] === 'paid') return ['ok' => true, 'status' => 'paid', 'message' => 'Payment already confirmed.', 'order_id' => $orderId];

    $isV2 = chapaIsV2();
    $verifyRef = ($isV2 && !empty($pay['chapa_reference'])) ? (string)$pay['chapa_reference'] : $txRef;
    $verifyPath = $isV2
        ? '/payments/' . rawurlencode($verifyRef) . '/verify'
        : '/transaction/verify/' . rawurlencode($verifyRef);

    [$code, $j, $err] = chapaRequest('GET', $verifyPath);
    if (!is_array($j)) {
        error_log('chapa verify: no usable answer (HTTP ' . $code . ') ' . $err);
        return ['ok' => false, 'status' => 'unknown', 'message' => 'Could not reach Chapa. Please try again in a moment.', 'order_id' => $orderId];
    }
    $d = is_array($j['data'] ?? null) ? $j['data'] : [];
    $chapaStatus = strtolower((string)($d['status'] ?? $j['status'] ?? ''));

    if ($chapaStatus === 'success') {
        // The amount and currency must match what we asked for.
        $paidAmount = (float)($d['amount'] ?? 0);
        if ($isV2) $paidAmount = $paidAmount / 100.0;
        $currency = strtoupper((string)($d['currency'] ?? 'ETB'));
        if ($currency !== 'ETB' || $paidAmount + 0.009 < (float)$pay['amount']) {
            error_log("chapa verify: amount mismatch for $txRef (paid $paidAmount $currency, expected {$pay['amount']})");
            return ['ok' => false, 'status' => 'failed', 'message' => 'The paid amount does not match the order.', 'order_id' => $orderId];
        }
        $pdo->beginTransaction();
        $u = $pdo->prepare("UPDATE chapa_payments SET status='paid', paid_at=NOW(), chapa_reference=? WHERE tx_ref=? AND status<>'paid'");
        $refVal = (string)($d['payment_reference'] ?? $d['reference'] ?? $d['ref_id'] ?? $pay['chapa_reference'] ?? '');
        $u->execute([substr($refVal, 0, 100), $txRef]);
        $first = $u->rowCount() > 0;   // only the first confirmation changes the order and sends notifications
        if ($first) $pdo->prepare("UPDATE orders SET payment_status='Paid' WHERE id=?")->execute([$orderId]);
        $pdo->commit();
        if ($first) chapaNotifyPaid($pdo, $orderId, (float)$pay['amount']);
        return ['ok' => true, 'status' => 'paid', 'message' => 'Payment received. Thank you!', 'order_id' => $orderId];
    }
    if (in_array($chapaStatus, ['failed', 'cancelled', 'canceled', 'reversed'], true)) {
        $pdo->prepare("UPDATE chapa_payments SET status='failed' WHERE tx_ref=? AND status<>'paid'")->execute([$txRef]);
        return ['ok' => false, 'status' => 'failed', 'message' => 'The payment was not completed.', 'order_id' => $orderId];
    }
    return ['ok' => false, 'status' => 'pending', 'message' => 'The payment is still being processed.', 'order_id' => $orderId];
}

function chapaNotifyPaid(PDO $pdo, int $orderId, float $amount): void
{
    try {
        require_once __DIR__ . '/notification_helper.php';
        $q = $pdo->prepare('SELECT o.user_id AS buyer_id, p.user_id AS seller_id FROM orders o INNER JOIN products p ON p.id=o.product_id WHERE o.id=? LIMIT 1');
        $q->execute([$orderId]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        if (!$r) return;
        $ref = '#ORD-' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT);
        $amt = 'ETB ' . number_format($amount, 2);
        createNotification($pdo, (int)$r['buyer_id'], 'Payment received', "Your Chapa payment of $amt for order $ref was successful.", 'payment');
        createNotification($pdo, (int)$r['seller_id'], 'Order paid online', "Order $ref was paid online with Chapa ($amt).", 'payment');
    } catch (Throwable $e) { error_log('chapa notify: ' . $e->getMessage()); }
}
