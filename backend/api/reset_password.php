<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$action   = $_POST['action'] ?? 'reset';
$token    = trim($_POST['token'] ?? '');
$password = $_POST['password'] ?? '';

const INVALID_LINK = 'This reset link is invalid or has expired. Please request a new one.';

if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    echo json_encode(['success' => false, 'message' => INVALID_LINK]);
    exit;
}

try {
    ensureAuthSchema($pdo);

    $stmt = $pdo->prepare(
        "SELECT pr.id, pr.user_id, u.status
         FROM password_resets pr
         INNER JOIN users u ON u.id = pr.user_id
         WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()
         LIMIT 1"
    );
    $stmt->execute([hash('sha256', $token)]);
    $row = $stmt->fetch();

    if (!$row || $row['status'] === 'Suspended') {
        // Say WHY the link does not work, so the person knows what to do next.
        $why = $pdo->prepare("SELECT used_at, expires_at, (expires_at <= NOW()) AS is_expired FROM password_resets WHERE token_hash = ? LIMIT 1");
        $why->execute([hash('sha256', $token)]);
        $w = $why->fetch();
        $msg = INVALID_LINK;
        if ($w && !empty($w['used_at'])) {
            $msg = 'This link was already used, or a newer reset link replaced it. Please use the newest link, or request a new one.';
        } elseif ($w && (int)$w['is_expired'] === 1) {
            $msg = 'This reset link has expired (it is valid for ' . RESET_LINK_MINUTES . ' minutes). Please request a new one.';
        }
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }

    if ($action === 'check') {
        echo json_encode(['success' => true]);
        exit;
    }

    if (!passwordIsStrong($password)) {
        echo json_encode(['success' => false, 'message' => 'Use at least 8 characters including letters and numbers.']);
        exit;
    }

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
        ->execute([password_hash($password, PASSWORD_DEFAULT), (int)$row['user_id']]);
    // Burn this link and any other open links for the account.
    $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")
        ->execute([(int)$row['user_id']]);
    $pdo->commit();

    // Someone who needed a reset may have lost control of the account: sign out every device.
    $pdo->prepare('DELETE FROM user_sessions WHERE user_id = ?')->execute([(int)$row['user_id']]);

    $nm = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $nm->execute([(int)$row['user_id']]);
    $who = ['id' => (int)$row['user_id'], 'name' => (string)$nm->fetchColumn()];
    auditLog($pdo, 'user.password_reset', $who, $who, 'Password reset with a one-time link');

    echo json_encode(['success' => true, 'message' => 'Password updated! You can now sign in with your new password.']);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('reset_password error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not reset the password. Please try again.']);
}
