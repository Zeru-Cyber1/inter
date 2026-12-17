<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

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

function out(bool $ok, string $msg): void
{
    echo json_encode(['success' => $ok, 'message' => $msg]);
    exit;
}

$userId  = (int)$_SESSION['user_id'];
$current = (string)($_POST['current_password'] ?? '');
$new     = (string)($_POST['new_password'] ?? '');

// Stop someone with a stolen session from guessing the current password.
if (($_SESSION['pw_lock_until'] ?? 0) > time()) {
    $mins = (int)ceil(($_SESSION['pw_lock_until'] - time()) / 60);
    out(false, 'Too many wrong attempts. Try again in ' . $mins . ' minute' . ($mins === 1 ? '' : 's') . '.');
}

try {
    $st = $pdo->prepare('SELECT id, name, password FROM users WHERE id = ? LIMIT 1');
    $st->execute([$userId]);
    $u = $st->fetch();
    if (!$u) out(false, 'Account not found.');

    if (!password_verify($current, $u['password'])) {
        $_SESSION['pw_fail'] = (int)($_SESSION['pw_fail'] ?? 0) + 1;
        if ($_SESSION['pw_fail'] >= 5) {
            $_SESSION['pw_lock_until'] = time() + 300;
            $_SESSION['pw_fail'] = 0;
            out(false, 'Too many wrong attempts. Try again in 5 minutes.');
        }
        out(false, 'Your current password is incorrect.');
    }

    if (!passwordIsStrong($new)) {
        out(false, 'Use at least 8 characters including letters and numbers.');
    }
    if (hash_equals($current, $new)) {
        out(false, 'The new password must be different from the current one.');
    }

    ensureAuthSchema($pdo);
    $pdo->beginTransaction();
    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
        ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
    // Any reset link issued earlier must stop working.
    $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')
        ->execute([$userId]);
    $pdo->commit();

    unset($_SESSION['pw_fail'], $_SESSION['pw_lock_until']);
    // New session id after a password change; the old one is replaced, and every OTHER device is signed out.
    $oldHash = hash('sha256', session_id());
    session_regenerate_id(true);
    $newHash = hash('sha256', session_id());
    $pdo->prepare('UPDATE user_sessions SET sid_hash = ? WHERE sid_hash = ?')->execute([$newHash, $oldHash]);
    $pdo->prepare('DELETE FROM user_sessions WHERE user_id = ? AND sid_hash <> ?')->execute([$userId, $newHash]);

    $who = ['id' => $userId, 'name' => $u['name']];
    auditLog($pdo, 'user.password_changed', $who, $who, 'Changed from the profile page');

    out(true, 'Password changed. Your other devices were signed out.');

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('change_password error: ' . $e->getMessage());
    http_response_code(500);
    out(false, 'Could not change the password.');
}
