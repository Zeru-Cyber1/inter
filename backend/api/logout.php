<?php
define('SKIP_SESSION_CHECK', true);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

try {
    if (!empty($_SESSION['user_id'])) auditLog($pdo, 'auth.logout', ['id' => (int)$_SESSION['user_id'], 'name' => (string)($_SESSION['name'] ?? '')], null, 'Signed out');
    forgetSession($pdo);   // this browser is no longer one of the user's signed-in devices
} catch (Throwable $e) {
    error_log('logout: ' . $e->getMessage());
}

$_SESSION = [];
session_destroy();

header("Content-Type: application/json");
echo json_encode(["success" => true, "message" => "Logged out successfully."]);
exit;
