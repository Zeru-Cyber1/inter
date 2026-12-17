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

function out(bool $ok, string $msg, array $extra = []): void
{
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$ip = clientIp();

try {
    ensureAuthSchema($pdo);

    $s = $pdo->prepare("SELECT id, name, email, role, phone, phone_verified_at, phone_verified_number FROM users WHERE id = ? LIMIT 1");
    $s->execute([$userId]);
    $u = $s->fetch();
    if (!$u) out(false, 'Account not found.');

    if (phoneIsVerified($u)) out(true, 'Your phone number is already verified.', ['already' => true]);

    $phone = normalizePhone((string)$u['phone']);
    if ($phone === null) {
        out(false, 'Your phone number is not a valid mobile number. Fix it in your profile first (for example 0911223344).');
    }

    // System Admin: if no SMS service works, the code can go to the account's e-mail instead.
    $adminMailFallback = ($u['role'] === 'System Admin' && filter_var((string)$u['email'], FILTER_VALIDATE_EMAIL));

    if (!smsEnabled() && !$adminMailFallback) {
        out(false, 'SMS verification is not set up on this server yet.'
            . (RESET_DEV_MODE ? ' (For testing add define(\'SMS_DRIVER\', \'log\'); to api/config.local.php.)' : ''));
    }

    // Limits: 60 seconds between codes, 3 per hour per account, 5 per hour per phone number, 10 per hour per IP address.
    $q = $pdo->prepare("SELECT TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) FROM phone_verifications WHERE user_id = ?");
    $q->execute([$userId]);
    $since = $q->fetchColumn();
    if ($since !== null && $since !== false && (int)$since < 60) {
        $wait = 60 - (int)$since;
        out(false, 'Please wait ' . $wait . ' seconds before asking for another code.', ['retry_after' => $wait]);
    }

    $limits = [
        ['user_id', $userId, 3, 'Too many codes were requested. Please try again in an hour.'],
        ['phone',   $phone,  5, 'Too many codes were sent to this number. Please try again later.'],
        ['ip',      $ip,    10, 'Too many codes were requested from this connection. Please try again later.']
    ];
    foreach ($limits as [$col, $val, $max, $msg]) {
        if ($val === '' || $val === null) continue;
        $q = $pdo->prepare("SELECT COUNT(*) FROM phone_verifications WHERE $col = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
        $q->execute([$val]);
        if ((int)$q->fetchColumn() >= $max) out(false, $msg);
    }

    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $salt = bin2hex(random_bytes(16));
    $hash = hash('sha256', $salt . '|' . $userId . '|' . $phone . '|' . $code);

    $pdo->prepare("UPDATE phone_verifications SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")->execute([$userId]);
    $pdo->prepare(
        "INSERT INTO phone_verifications (user_id, phone, salt, code_hash, expires_at, ip)
         VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL " . (int)SMS_CODE_MINUTES . " MINUTE), ?)"
    )->execute([$userId, $phone, $salt, $hash, $ip !== '' ? $ip : null]);
    $rowId = (int)$pdo->lastInsertId();

    $err = null;
    $via = 'sms';
    $sent = !smsEnabled() ? false : sendSms($phone, 'Interconnect: your verification code is ' . $code . '. It expires in ' . (int)SMS_CODE_MINUTES . ' minutes. Do not share it.', $err);

    if (!$sent && $adminMailFallback) {
        $mailErr = null;
        $body = "Hello " . $u['name'] . ",\n\nYour Interconnect phone verification code is: " . $code . "\nIt expires in " . (int)SMS_CODE_MINUTES . " minutes. Do not share it.\n\n(The SMS service could not deliver it, so it was sent to your e-mail.)";
        if (sendMail((string)$u['email'], (string)$u['name'], 'Interconnect phone verification code', $body, $mailErr)) {
            $sent = true; $via = 'email';
        } else {
            $err = trim(($err ?? '') . ' | e-mail: ' . $mailErr);
        }
    }

    if (!$sent) {
        $pdo->prepare("DELETE FROM phone_verifications WHERE id = ?")->execute([$rowId]);   // a failed send must not use up the limits
        error_log('send_phone_code: ' . $err);
        if (RESET_DEV_MODE) {
            out(false, 'The SMS could not be sent.', ['sms_error' => $err]);   // the real reason, on localhost only
        }
        out(false, 'We could not send the SMS right now. Please try again later or contact the administrator.');
    }

    $extra = ['cooldown' => 60];
    if (RESET_DEV_MODE) $extra['dev_code'] = $code;   // localhost only, for testing
    if ($via === 'email') {
        $em = (string)$u['email']; $at = strpos($em, '@');
        out(true, 'The SMS could not be delivered, so we e-mailed the 6-digit code to ' . substr($em, 0, 2) . '•••' . substr($em, $at) . '. It is valid for ' . (int)SMS_CODE_MINUTES . ' minutes.', ['cooldown' => 60, 'via' => 'email'] + (RESET_DEV_MODE ? ['dev_code' => $code] : []));
    }
    out(true, 'We sent a 6-digit code to ' . maskPhone($phone) . '. It is valid for ' . (int)SMS_CODE_MINUTES . ' minutes.', $extra);

} catch (PDOException $e) {
    error_log('send_phone_code error: ' . $e->getMessage());
    http_response_code(500);
    out(false, 'Could not send the code. Please try again.');
}
