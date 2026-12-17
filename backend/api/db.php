<?php
// Do not announce the PHP version; stop browsers guessing file types.
if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
}
// Database settings come from api/config.local.php (DB_HOST, DB_NAME, DB_USER, DB_PASS).
// On XAMPP nothing needs to be set: the defaults below are used.
if (is_file(__DIR__ . '/defaults.php')) require_once __DIR__ . '/defaults.php';
$host = defined('DB_HOST') ? DB_HOST : 'localhost';
$dbname = defined('DB_NAME') ? DB_NAME : 'interconnect_db';
$username = defined('DB_USER') ? DB_USER : 'root';
$password = defined('DB_PASS') ? DB_PASS : '';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    error_log('Interconnect database connection error: ' . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['success' => false, 'message' => 'Database connection failed. Start MySQL in XAMPP and verify interconnect_db in phpMyAdmin.']);
    exit;
}

// Every request from a signed-in user: stop it if the account was suspended, or if this
// device was signed out (by the user from another device, or after a password change).
if (!defined('SKIP_SESSION_CHECK') && session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['user_id'])) {
    try {
        $__sid = hash('sha256', session_id());
        $__q = $pdo->prepare(
            "SELECT u.status,
                    (SELECT COUNT(*) FROM user_sessions us WHERE us.sid_hash = ? AND us.user_id = u.id) AS known
             FROM users u WHERE u.id = ? LIMIT 1"
        );
        $__q->execute([$__sid, (int)$_SESSION['user_id']]);
        $__row = $__q->fetch();

        if ($__row) {
            $__suspended = (($__row['status'] ?? '') === 'Suspended');
            $__revoked = ((int)$__row['known'] === 0);

            if ($__suspended || $__revoked) {
                session_unset();
                session_destroy();
                if (!headers_sent()) {
                    http_response_code(401);
                    header('Content-Type: application/json; charset=utf-8');
                }
                echo json_encode([
                    'success' => false,
                    'suspended' => $__suspended,
                    'signedOut' => true,
                    'message' => $__suspended
                        ? 'Your account has been suspended.'
                        : 'You were signed out. Please sign in again.'
                ]);
                exit;
            }

            // "Last active" for the device list, updated at most once a minute.
            if ((time() - (int)($_SESSION['__touch'] ?? 0)) > 60) {
                $pdo->prepare("UPDATE user_sessions SET last_seen = NOW() WHERE sid_hash = ?")->execute([$__sid]);
                $_SESSION['__touch'] = time();
            }
        }
    } catch (PDOException $e) {
        // The session tables / status column are not created yet: nothing to enforce.
    }
}
