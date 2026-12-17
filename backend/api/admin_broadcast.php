<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$me = requireAdmin($pdo);   // System Admin only, checked in the database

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

$action   = $_POST['action'] ?? '';
$audience = $_POST['audience'] ?? 'all';

// Who receives it (suspended accounts never do).
$audiences = [
    'all'          => "1 = 1",
    'cooperatives' => "role = 'Cooperative Admin'",
    'buyers'       => "role IN ('Hotel Manager', 'Wholesaler')",
    'carriers'     => "role = 'Logistics'"
];
if (!isset($audiences[$audience])) respond(false, 'Invalid audience.');
$where = $audiences[$audience] . " AND status <> 'Suspended'";

try {
    if ($action === 'count') {
        $n = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE $where")->fetchColumn();
        respond(true, 'OK', ['recipients' => $n]);
    }

    if ($action === 'send') {
        $title   = trim($_POST['title'] ?? '');
        $message = trim($_POST['message'] ?? '');
        if ($title === '') $title = 'Announcement';

        if (mb_strlen($title) > 100)    respond(false, 'Title must be 100 characters or fewer.');
        if (mb_strlen($message) < 3)    respond(false, 'Please write the announcement message.');
        if (mb_strlen($message) > 500)  respond(false, 'Message must be 500 characters or fewer.');

        // One statement: every recipient gets it, or nobody does.
        $stmt = $pdo->prepare(
            "INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
             SELECT id, ?, ?, 'announcement', 0, NOW() FROM users WHERE $where"
        );
        $stmt->execute([$title, $message]);
        $sent = $stmt->rowCount();
        auditLog($pdo, 'announcement.sent', $me, null, 'To ' . $sent . ' user(s), audience: ' . $audience . '. Title: ' . $title);

        respond(true, 'Announcement sent to ' . $sent . ' user' . ($sent === 1 ? '' : 's') . '.', ['sent' => $sent]);
    }

    respond(false, 'Unknown action.');

} catch (PDOException $e) {
    error_log('admin_broadcast error: ' . $e->getMessage());
    http_response_code(500);
    respond(false, 'Could not send the announcement.');
}
