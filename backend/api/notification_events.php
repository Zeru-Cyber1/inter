<?php
// Shared notification functions for Interconnect Portal.
// Notification errors are logged and must not stop the main action.

// notifications.related_id: what the notification is about (for messages: the sender's id).
// The column is added automatically the first time it is needed.
if (!function_exists('ensureNotificationRelatedColumn')) {
    function ensureNotificationRelatedColumn(PDO $pdo): bool {
        static $ok = null;
        if ($ok !== null) return $ok;
        try {
            $q = $pdo->query(
                "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifications' AND COLUMN_NAME = 'related_id'"
            );
            if ((int)$q->fetchColumn() === 0) {
                $pdo->exec("ALTER TABLE notifications ADD COLUMN related_id INT NULL");
            }
            return $ok = true;
        } catch (Throwable $e) {
            error_log('Could not add notifications.related_id: ' . $e->getMessage());
            return $ok = false;
        }
    }
}

if (!function_exists('notifyPaymentStatus')) {
    function notifyPaymentStatus(PDO $pdo, int $userId, string $orderNumber, string $paymentStatus): bool {
        return create_notification(
            $pdo, $userId, 'Payment Status Updated',
            "Payment for order #{$orderNumber} is now {$paymentStatus}.", 'payment'
        );
    }
}

if (!function_exists('notifyNewReview')) {
    function notifyNewReview(PDO $pdo, int $userId, string $orderNumber, int $rating): bool {
        return create_notification(
            $pdo, $userId, 'New Review',
            "A buyer submitted a {$rating}-star review for order #{$orderNumber}.", 'review'
        );
    }
}

if (!function_exists('notifyNewMessage')) {
    function notifyNewMessage(PDO $pdo, int $receiverId, int $senderId = 0): bool {
        $senderName = '';
        if ($senderId > 0) {
            try {
                $stmt = $pdo->prepare('SELECT name FROM users WHERE id = ? LIMIT 1');
                $stmt->execute([$senderId]);
                $senderName = trim((string)$stmt->fetchColumn());
            } catch (Throwable $e) {
                error_log('Could not resolve message notification sender: ' . $e->getMessage());
            }
        }
        $title = $senderName !== '' ? 'New Message from ' . $senderName : 'New Message';
        $message = $senderName !== ''
            ? 'You received a new message from ' . $senderName . '.'
            : 'You received a new message.';
        // The sender's id is stored so clicking the notification opens the right chat.
        return create_notification($pdo, $receiverId, $title, $message, 'message', $senderId > 0 ? $senderId : null);
    }
}

/**
 * Backwards-compatible function name used by existing payment/review APIs.
 * $relatedId (optional) is saved in notifications.related_id.
 */
if (!function_exists('create_notification')) {
    function create_notification(PDO $pdo, int $userId, string $title, string $message, string $type = 'info', $relatedId = null): bool {
        if ($userId <= 0 || trim($title) === '' || trim($message) === '') {
            return false;
        }
        try {
            if ($relatedId !== null && ensureNotificationRelatedColumn($pdo)) {
                $stmt = $pdo->prepare(
                    'INSERT INTO notifications (user_id, title, message, type, related_id, is_read, created_at)
                     VALUES (?, ?, ?, ?, ?, 0, NOW())'
                );
                return $stmt->execute([$userId, trim($title), trim($message), trim($type), (int)$relatedId]);
            }
            $stmt = $pdo->prepare(
                'INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                 VALUES (?, ?, ?, ?, 0, NOW())'
            );
            return $stmt->execute([$userId, trim($title), trim($message), trim($type)]);
        } catch (Throwable $e) {
            error_log('Interconnect notification error: ' . $e->getMessage());
            return false;
        }
    }
}
?>
