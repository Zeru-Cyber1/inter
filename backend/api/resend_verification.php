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

function out(bool $ok, string $msg, array $extra = []): void
{
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    ensureAuthSchema($pdo);

    /* ---- Signed in: resend to my own address ---- */
    if (!empty($_SESSION['user_id'])) {
        $s = $pdo->prepare("SELECT id, name, email, email_verified_at FROM users WHERE id = ? LIMIT 1");
        $s->execute([(int)$_SESSION['user_id']]);
        $u = $s->fetch();
        if (!$u) out(false, 'Account not found.');
        if (!empty($u['email_verified_at'])) out(true, 'Your email is already verified.', ['already' => true]);

        $r = issueVerification($pdo, $u);
        if ($r['limited']) out(false, 'Please wait a while before asking again (3 links per hour).');
        $extra = $r['dev_link'] ? ['dev_link' => $r['dev_link']] : [];
        if (!$r['sent']) {
            out(false, 'The email could not be sent.' . ($r['mail_error'] ? ' ' . $r['mail_error'] : ' Please try again later or contact the administrator.'), $extra);
        }
        out(true, 'A new verification link was sent to ' . $u['email'] . '.', $extra);
    }

    /* ---- Signed out (used when verification is required to sign in) ----
       Same answer for every account, so nobody can use this to find out who is registered. */
    $login = trim($_POST['login'] ?? '');
    $generic = 'If that account exists and is not verified yet, a new link was sent to its email address.';
    if ($login === '') out(false, 'Please enter your email or phone number first.');

    $s = $pdo->prepare("SELECT id, name, email, email_verified_at FROM users WHERE email = ? OR phone = ? LIMIT 1");
    $s->execute([$login, $login]);
    $u = $s->fetch();

    $extra = [];
    if ($u && empty($u['email_verified_at'])) {
        $r = issueVerification($pdo, $u);
        if (!empty($r['dev_link'])) $extra['dev_link'] = $r['dev_link'];   // localhost only
        if (!empty($r['mail_error'])) $extra['mail_error'] = $r['mail_error'];
    }
    out(true, $generic, $extra);

} catch (PDOException $e) {
    error_log('resend_verification error: ' . $e->getMessage());
    http_response_code(500);
    out(false, 'Could not send the link. Please try again.');
}
