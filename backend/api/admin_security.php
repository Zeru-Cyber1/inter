<?php
// Any signed-in user: account information, login history, two-factor authentication.
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/totp.php';
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['success' => false, 'message' => 'Please login first.']); exit; }
$me = ['id' => (int)$_SESSION['user_id'], 'name' => (string)($_SESSION['name'] ?? '')];
function out(bool $ok, string $msg = '', array $x = []): void { echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $x), JSON_UNESCAPED_UNICODE); exit; }
$uid = (int)$me['id'];
$action = $_REQUEST['action'] ?? 'info';
try {
    totpEnsureColumns($pdo);
    $st = $pdo->prepare("SELECT id, name, email, role, status, created_at, password, totp_secret, totp_enabled, totp_recovery FROM users WHERE id = ?"); $st->execute([$uid]); $u = $st->fetch(PDO::FETCH_ASSOC);

    if ($action === 'info') {
        $h = $pdo->prepare("SELECT action, details, ip, created_at FROM audit_log WHERE (actor_id = ? AND action IN ('auth.login','auth.logout','auth.password_changed')) OR (target_id = ? AND action IN ('auth.login_failed','auth.account_locked','auth.2fa_failed')) ORDER BY id DESC LIMIT 25");
        $h->execute([$uid, $uid]); $hist = $h->fetchAll(PDO::FETCH_ASSOC);
        $last = null; $seen = 0;
        foreach ($hist as $r) if ($r['action'] === 'auth.login') { if (++$seen === 2) { $last = $r['created_at']; break; } }
        $left = count(json_decode((string)$u['totp_recovery'], true) ?: []);
        out(true, '', ['account' => ['name' => $u['name'], 'email' => $u['email'], 'role' => $u['role'], 'status' => $u['status'] ?: 'Active', 'created_at' => $u['created_at'], 'last_login' => $last],
            'history' => $hist, 'twofa' => ['enabled' => (bool)$u['totp_enabled'], 'recovery_left' => $left]]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Invalid request method.');
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'InterconnectAdmin') { http_response_code(403); out(false, 'Invalid request.'); }

    if ($action === '2fa_setup') {
        if ($u['totp_enabled']) out(false, 'Two-factor authentication is already on.');
        $secret = totpNewSecret(); $_SESSION['totp_pending'] = $secret;
        $uri = 'otpauth://totp/' . rawurlencode('Interconnect:' . $u['email']) . '?secret=' . $secret . '&issuer=Interconnect';
        out(true, '', ['secret' => $secret, 'uri' => $uri]);
    }
    if ($action === '2fa_enable') {
        $secret = $_SESSION['totp_pending'] ?? '';
        if ($secret === '' || !totpVerify($secret, (string)($_POST['code'] ?? ''))) out(false, 'That code is not correct. Check the code in your authenticator app and try again.');
        $codes = []; $hashes = [];
        for ($i = 0; $i < 8; $i++) { $c = strtoupper(bin2hex(random_bytes(4))); $codes[] = substr($c, 0, 4) . '-' . substr($c, 4); $hashes[] = hash('sha256', $c); }
        $pdo->prepare("UPDATE users SET totp_secret = ?, totp_enabled = 1, totp_recovery = ? WHERE id = ?")->execute([$secret, json_encode($hashes), $uid]);
        unset($_SESSION['totp_pending']);
        auditLog($pdo, 'auth.2fa_enabled', $me, $me, 'Two-factor authentication turned on');
        out(true, 'Two-factor authentication is now on.', ['recovery_codes' => $codes]);
    }
    if ($action === '2fa_disable') {
        if (!password_verify((string)($_POST['password'] ?? ''), (string)$u['password'])) out(false, 'Your password is not correct.');
        if (!$u['totp_enabled'] || !totpCheckLogin($pdo, $u, (string)($_POST['code'] ?? ''))) out(false, 'The code is not correct.');
        $pdo->prepare("UPDATE users SET totp_secret = NULL, totp_enabled = 0, totp_recovery = NULL WHERE id = ?")->execute([$uid]);
        auditLog($pdo, 'auth.2fa_disabled', $me, $me, 'Two-factor authentication turned off');
        out(true, 'Two-factor authentication was turned off.');
    }
    out(false, 'Unknown action.');
} catch (PDOException $e) {
    error_log('admin_security: ' . $e->getMessage());
    http_response_code(500);
    out(false, 'Could not complete the action.' . (RESET_DEV_MODE ? ' ' . $e->getMessage() : ''));
}
