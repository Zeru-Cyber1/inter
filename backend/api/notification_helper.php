<?php
/**
 * Interconnect Portal
 * STEP 9.13.4 - Automatic Notification Helper
 */
function createNotification(PDO $pdo, int $userId, string $title, string $message, string $type = 'info'): bool
{
    if ($userId <= 0 || trim($title) === '' || trim($message) === '') return false;
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
        return $stmt->execute([$userId, trim($title), trim($message), trim($type)]);
    } catch (PDOException $e) {
        error_log('Interconnect notification error: ' . $e->getMessage());
        return false;
    }
}
?>
