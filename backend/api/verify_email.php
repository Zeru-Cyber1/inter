<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

const BAD_LINK = 'This verification link is invalid or has expired. Sign in and request a new one.';

$token = trim($_POST['token'] ?? '');
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    echo json_encode(['success' => false, 'message' => BAD_LINK]);
    exit;
}

try {
    ensureAuthSchema($pdo);

    $s = $pdo->prepare(
        "SELECT ev.user_id, ev.email, u.email AS current_email, u.name
         FROM email_verifications ev
         INNER JOIN users u ON u.id = ev.user_id
         WHERE ev.token_hash = ? AND ev.used_at IS NULL AND ev.expires_at > NOW()
         LIMIT 1"
    );
    $s->execute([hash('sha256', $token)]);
    $row = $s->fetch();

    // The link only counts for the address it was sent to.
    if (!$row || mb_strtolower($row['email']) !== mb_strtolower($row['current_email'])) {
        echo json_encode(['success' => false, 'message' => BAD_LINK]);
        exit;
    }

    $uid = (int)$row['user_id'];
    $pdo->prepare("UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?")->execute([$uid]);
    $pdo->prepare("UPDATE email_verifications SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")->execute([$uid]);

    $who = ['id' => $uid, 'name' => $row['name']];
    auditLog($pdo, 'user.email_verified', $who, $who, 'Email address confirmed with a link');

    echo json_encode(['success' => true, 'message' => 'Email verified! You can now sign in.']);

} catch (PDOException $e) {
    error_log('verify_email error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not verify the email. Please try again.']);
}
