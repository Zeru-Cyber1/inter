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

// Cross-site forms cannot add this header, which blocks forged admin requests.
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'InterconnectAdmin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

function respond(bool $ok, string $msg, array $extra = []): void
{
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

$action = $_POST['action'] ?? '';
$targetId = (int)($_POST['user_id'] ?? 0);

if ($targetId <= 0) respond(false, 'Invalid user.');

try {
    $t = $pdo->prepare("SELECT id, name, email, phone, role, status FROM users WHERE id = ? LIMIT 1");
    $t->execute([$targetId]);
    $target = $t->fetch();
    if (!$target) respond(false, 'User not found.');

    $isSelf = ((int)$target['id'] === (int)$me['id']);

    if ($action === 'set_role') {
        $role = trim($_POST['role'] ?? '');
        if (!in_array($role, ['Cooperative Admin', 'Hotel Manager', 'Wholesaler', 'Logistics', 'System Admin'], true)) {
            respond(false, 'Invalid role.');
        }
        if ($isSelf) respond(false, 'You cannot change your own role.');

        $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $targetId]);
        auditLog($pdo, 'user.role_changed', $me, $target, $target['role'] . ' → ' . $role);
        respond(true, $target['name'] . ' is now a ' . $role . '.');
    }

    if ($action === 'set_status') {
        $status = trim($_POST['status'] ?? '');
        if (!in_array($status, ['Active', 'Suspended'], true)) respond(false, 'Invalid status.');
        if ($isSelf) respond(false, 'You cannot suspend your own account.');

        $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$status, $targetId]);
        auditLog($pdo, $status === 'Suspended' ? 'user.suspended' : 'user.activated', $me, $target, $target['status'] . ' → ' . $status);
        respond(true, $target['name'] . ($status === 'Suspended' ? ' has been suspended.' : ' has been re-activated.'));
    }

    if ($action === 'reset_link') {
        $token = createResetToken($pdo, $targetId);
        $link = buildResetLink($token);
        if ($link === '') {
            respond(false, 'Set APP_URL in api/config.local.php first (for example: http://localhost/interconnect), then try again.');
        }
        auditLog($pdo, 'user.reset_link_created', $me, $target, 'Link valid for ' . RESET_LINK_MINUTES . ' minutes');
        respond(true, 'Reset link created.', [
            'link'    => $link,
            'name'    => $target['name'],
            'minutes' => RESET_LINK_MINUTES
        ]);
    }

    if ($action === 'request_verification') {
        ensureAuthSchema($pdo);

        $r = issueVerification($pdo, $target);
        if ($r['limited']) respond(false, 'Too many links were already sent to this user in the last hour. Try again later.');

        // Marked as not verified from now on; they confirm by opening the new link.
        $pdo->prepare("UPDATE users SET email_verified_at = NULL WHERE id = ?")->execute([$targetId]);
        auditLog($pdo, 'user.verification_requested', $me, $target,
            $r['sent'] ? 'Verification email sent' : 'Marked as not verified, but the email could not be sent');

        $extra = [];
        if ($r['dev_link']) $extra['dev_link'] = $r['dev_link'];
        if ($r['mail_error']) $extra['mail_error'] = $r['mail_error'];

        if (!$r['sent']) {
            respond(false, $target['name'] . ' is now marked as not verified, but the email could not be sent.', $extra);
        }
        respond(true, 'A verification email was sent to ' . $target['email'] . '.', $extra);
    }

    if ($action === 'verify_email') {
        ensureAuthSchema($pdo);
        $pdo->prepare("UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?")->execute([$targetId]);
        auditLog($pdo, 'user.email_verified_by_admin', $me, $target, 'Marked as verified by an administrator');
        respond(true, $target['name'] . "'s email is now marked as verified.");
    }

    if ($action === 'verify_phone') {
        $n = normalizePhone((string)$target['phone']);
        if ($n === null) respond(false, 'This account has no valid mobile number to verify.');
        $pdo->prepare("UPDATE users SET phone_verified_at = COALESCE(phone_verified_at, NOW()), phone_verified_number = ? WHERE id = ?")->execute([$n, $targetId]);
        auditLog($pdo, 'user.phone_verified_by_admin', $me, $target, 'Phone marked as verified by an administrator');
        respond(true, $target['name'] . "'s phone number is now marked as verified.");
    }

    if ($action === 'reset_phone') {
        $pdo->prepare("UPDATE users SET phone_verified_at = NULL, phone_verified_number = NULL WHERE id = ?")->execute([$targetId]);
        auditLog($pdo, 'user.phone_reverify_requested', $me, $target, 'Phone verification reset; the user must verify again');
        respond(true, $target['name'] . ' must verify the phone number again (they will see the prompt in their profile).');
    }

    if ($action === 'unlock') {
        $ids = array_values(array_filter([
            mb_strtolower((string)$target['email']),
            mb_strtolower((string)($target['phone'] ?? ''))
        ]));
        ensureAuthSchema($pdo);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $pdo->prepare("DELETE FROM login_attempts WHERE identifier IN ($in)")->execute($ids);
        auditLog($pdo, 'auth.account_unlocked', $me, $target, 'Failed sign-in counter cleared');
        respond(true, $target['name'] . ' can sign in again.');
    }

    respond(false, 'Unknown action.');

} catch (PDOException $e) {
    error_log('admin_update_user error: ' . $e->getMessage());
    http_response_code(500);
    respond(false, 'Could not update the user.');
}
