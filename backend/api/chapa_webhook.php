<?php
// Chapa calls this address after a payment (callback_url / webhook). No login here, so nothing in the
// request is trusted: we only take the reference and ask Chapa directly whether it was paid.
// (This cannot be reached from your own computer while testing on localhost; the "return" page covers that.)
header('Content-Type: application/json; charset=utf-8');
define('SKIP_SESSION_CHECK', true);
require_once 'db.php';
require_once 'chapa_helper.php';

$ref = '';
foreach (['tx_ref', 'trx_ref', 'merchant_reference', 'reference'] as $k) { if (!empty($_GET[$k])) { $ref = (string)$_GET[$k]; break; } }
if ($ref === '') {
    $body = json_decode((string)file_get_contents('php://input'), true);
    if (is_array($body)) {
        $src = is_array($body['data'] ?? null) ? array_merge($body, $body['data']) : $body;
        foreach (['tx_ref', 'trx_ref', 'merchant_reference', 'reference'] as $k) { if (!empty($src[$k])) { $ref = (string)$src[$k]; break; } }
    }
}
if (!preg_match('/^IC\d+-[a-f0-9]{12}$/', $ref)) { http_response_code(400); echo json_encode(['success' => false]); exit; }

try {
    $r = chapaVerifyAndApply($pdo, $ref);
    echo json_encode(['success' => $r['ok'], 'status' => $r['status']]);
} catch (Throwable $e) {
    error_log('chapa_webhook: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false]);
}
