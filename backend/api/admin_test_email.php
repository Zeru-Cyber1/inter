<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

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
    // Only ever to the administrator's own address, so this cannot be used to send mail to others.
    $s = $pdo->prepare('SELECT name, email FROM users WHERE id = ? LIMIT 1');
    $s->execute([(int)$me['id']]);
    $u = $s->fetch();

    [$smtpOn, $label] = mailModeLabel();
    $error = null;
    $ok = sendMail(
        $u['email'], $u['name'],
        'Interconnect test email',
        "Hello " . $u['name'] . ",\r\n\r\nThis is a test message from Interconnect.\r\nIf you can read it, e-mail sending works.\r\n\r\nSent: " . date('Y-m-d H:i:s') . "\r\nVia: " . $label . "\r\n",
        $error
    );

    auditLog($pdo, 'system.test_email', $me, null, ($ok ? 'Sent' : 'FAILED') . ' to ' . $u['email'] . ' via ' . $label);

    echo json_encode([
        'success' => $ok,
        'message' => $ok
            ? 'Test email sent to ' . $u['email'] . '. Check your inbox (and the spam folder).'
            : 'Could not send: ' . $error
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log('admin_test_email error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not run the test.']);
}
