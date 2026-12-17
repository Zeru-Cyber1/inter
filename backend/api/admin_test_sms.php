<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/sms.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$me = requireAdmin($pdo);

if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'InterconnectAdmin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

try {
    // Only to the administrator's own phone, so this cannot be used to text other people.
    $s = $pdo->prepare('SELECT phone FROM users WHERE id = ? LIMIT 1');
    $s->execute([(int)$me['id']]);
    $phone = normalizePhone((string)$s->fetchColumn());

    if ($phone === null) {
        echo json_encode(['success' => false, 'message' => 'Your own phone number is not a valid mobile number. Fix it in My Profile first.']);
        exit;
    }

    [, $label] = smsModeLabel();
    $err = null;
    $ok = sendSms($phone, 'Interconnect test SMS. If you can read this, SMS sending works. ' . date('H:i:s'), $err);

    auditLog($pdo, 'system.test_sms', $me, null, ($ok ? 'Sent' : 'FAILED') . ' to ' . maskPhone($phone) . ' via ' . $label);

    echo json_encode([
        'success' => $ok,
        'message' => $ok
            ? 'Test SMS sent to ' . maskPhone($phone) . '.' . ((strtolower(SMS_DRIVER) === 'log') ? ' (Test mode: see logs/sms.log.)' : ' It can take a minute to arrive.')
            : 'Could not send: ' . $err
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log('admin_test_sms error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not run the test.']);
}
