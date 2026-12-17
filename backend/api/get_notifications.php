<?php
require_once __DIR__ . '/session.php';
header("Content-Type: application/json; charset=utf-8");
require_once "db.php";
require_once __DIR__ . "/notification_events.php";

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Please login first."]);
    exit;
}

$user_id = (int) $_SESSION["user_id"];

try {
    $hasRelated = ensureNotificationRelatedColumn($pdo);

    $stmt = $pdo->prepare(
        "SELECT id, title, message, type, is_read, created_at"
        . ($hasRelated ? ", related_id" : "")
        . " FROM notifications
          WHERE user_id = ?
          ORDER BY created_at DESC, id DESC
          LIMIT 30"
    );
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $unreadStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $unreadStmt->execute([$user_id]);

    echo json_encode([
        "success" => true,
        "notifications" => $notifications,
        "unread_count" => (int) $unreadStmt->fetchColumn()
    ]);

} catch (PDOException $e) {
    error_log('get_notifications error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Could not load notifications."]);
}
