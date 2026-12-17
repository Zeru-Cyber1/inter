<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$email = strtolower(trim($_POST['email'] ?? ''));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

// Same answer whether or not the account exists, so nobody can probe for registered emails.
$response = [
    'success' => true,
    'message' => 'If an account exists for that email, a password reset link has been sent. It is valid for ' . RESET_LINK_MINUTES . ' minutes.'
];

try {
    ensureAuthSchema($pdo);

    $stmt = $pdo->prepare("SELECT id, name, email, status FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $u = $stmt->fetch();

    if ($u && $u['status'] !== 'Suspended') {

        // At most 3 requests per account per hour.
        $recent = $pdo->prepare("SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
        $recent->execute([(int)$u['id']]);

        if ((int)$recent->fetchColumn() < 3) {
            $token = createResetToken($pdo, (int)$u['id']);
            $link = buildResetLink($token);

            if ($link === '') {
                error_log('forgot_password: APP_URL is not set in api/config.php');
            } else {
                $mailErr = null;
                $sent = sendResetEmail($u['email'], $u['name'], $link, $mailErr);

                if (RESET_DEV_MODE) {
                    logResetLink($u['email'], $link);
                    $response['dev_link'] = $link; // localhost only
                    if (!$sent) $response['mail_error'] = $mailErr;
                } elseif (!$sent) {
                    error_log('forgot_password: mail failed for user ' . $u['id'] . ': ' . $mailErr);
                }
            }
        }
    }

    echo json_encode($response);

} catch (PDOException $e) {
    error_log('forgot_password error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not process the request. Please try again.']);
}
