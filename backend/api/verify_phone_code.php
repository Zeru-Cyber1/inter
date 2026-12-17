<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/sms.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$code = preg_replace('/\s+/', '', (string)($_POST['code'] ?? ''));
if (!preg_match('/^\d{6}$/', $code)) {
    echo json_encode(['success' => false, 'message' => 'Please enter the 6-digit code.']);
    exit;
}

try {
    ensureAuthSchema($pdo);
    $s = $pdo->prepare('SELECT id, name, phone FROM users WHERE id = ? LIMIT 1');
    $s->execute([(int)$_SESSION['user_id']]);
    $u = $s->fetch();
    if (!$u) { echo json_encode(['success' => false, 'message' => 'Account not found.']); exit; }

    $r = checkPhoneCode($pdo, $u, $code);
    echo json_encode(['success' => $r['ok'], 'message' => $r['message']], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('verify_phone_code error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not check the code. Please try again.']);
}
