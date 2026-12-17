<?php
// Disputes. Any buyer / cooperative / carrier on an order can raise one; the System Admin reviews and resolves it.
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/notification_helper.php';

function out(bool $ok, string $msg = '', array $extra = []): void { echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE); exit; }
if (empty($_SESSION['user_id'])) { http_response_code(401); out(false, 'Please login first.'); }
$uid = (int)$_SESSION['user_id'];

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS dispute_cases (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        raised_by INT NOT NULL,
        against_id INT NULL,
        subject VARCHAR(120) NOT NULL,
        details TEXT NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'Open',
        resolution TEXT NULL,
        resolved_by INT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        resolved_at DATETIME NULL,
        INDEX (status), INDEX (order_id), INDEX (raised_by)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS dispute_log (
        id INT AUTO_INCREMENT PRIMARY KEY, dispute_id INT NOT NULL, actor_id INT NOT NULL, kind VARCHAR(20) NOT NULL, body TEXT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (dispute_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $me = $pdo->prepare('SELECT id, name, role, status FROM users WHERE id = ? LIMIT 1'); $me->execute([$uid]); $me = $me->fetch(PDO::FETCH_ASSOC);
    if (!$me) out(false, 'Account not found.');
    $isAdmin = $me['role'] === 'System Admin' && $me['status'] !== 'Suspended';
    $action = $_REQUEST['action'] ?? 'list';

    if ($action === 'list') {
        $sql = "SELECT d.*, u.name AS raised_name, u.role AS raised_role, a.name AS against_name
                FROM dispute_cases d LEFT JOIN users u ON u.id = d.raised_by LEFT JOIN users a ON a.id = d.against_id";
        if ($isAdmin) { $rows = $pdo->query($sql . " ORDER BY (d.status IN ('Open','Investigating')) DESC, d.id DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC); }
        else { $q = $pdo->prepare($sql . " WHERE d.raised_by = ? OR d.against_id = ? ORDER BY d.id DESC LIMIT 100"); $q->execute([$uid, $uid]); $rows = $q->fetchAll(PDO::FETCH_ASSOC); }
        out(true, '', ['disputes' => $rows]);
    }
    if ($action === 'detail') {
        if (!$isAdmin) { http_response_code(403); out(false, 'Administrator access required.'); }
        $id = (int)($_GET['id'] ?? 0);
        $q = $pdo->prepare("SELECT d.*, u.name AS raised_name, u.role AS raised_role, u.phone AS raised_phone, a.name AS against_name, a.role AS against_role, a.phone AS against_phone
                            FROM dispute_cases d LEFT JOIN users u ON u.id = d.raised_by LEFT JOIN users a ON a.id = d.against_id WHERE d.id = ?");
        $q->execute([$id]); $d = $q->fetch(PDO::FETCH_ASSOC);
        if (!$d) out(false, 'Dispute not found.');
        $o = $pdo->prepare("SELECT o.id, o.status, o.quantity, o.total_price, o.payment_status, o.created_at, o.delivery_date, p.product_name, p.unit, b.name AS buyer, s.name AS seller, c.name AS carrier
                            FROM orders o LEFT JOIN products p ON p.id = o.product_id LEFT JOIN users b ON b.id = o.user_id LEFT JOIN users s ON s.id = p.user_id LEFT JOIN users c ON c.id = o.carrier_id WHERE o.id = ?");
        $o->execute([(int)$d['order_id']]);
        $l = $pdo->prepare("SELECT l.kind, l.body, l.created_at, u.name AS actor FROM dispute_log l LEFT JOIN users u ON u.id = l.actor_id WHERE l.dispute_id = ? ORDER BY l.id");
        $l->execute([$id]);
        $oth = $pdo->prepare("SELECT id, subject, status FROM dispute_cases WHERE order_id = ? AND id <> ?"); $oth->execute([(int)$d['order_id'], $id]);
        out(true, '', ['dispute' => $d, 'order' => $o->fetch(PDO::FETCH_ASSOC), 'log' => $l->fetchAll(PDO::FETCH_ASSOC), 'other' => $oth->fetchAll(PDO::FETCH_ASSOC)]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Invalid request method.');

    if ($action === 'create') {
        if ($isAdmin) out(false, 'The System Admin resolves disputes; it does not raise them.');
        $oid = (int)($_POST['order_id'] ?? ($_POST['orderId'] ?? 0));
        $pick = function (array $keys) { foreach ($keys as $k) if (isset($_POST[$k]) && trim((string)$_POST[$k]) !== '') return trim((string)$_POST[$k]); return ''; };
        $subject = mb_substr($pick(['subject', 'reason', 'title', 'issue_type']), 0, 120);
        $details = mb_substr($pick(['details', 'description', 'message', 'issue', 'text']), 0, 1500);
        if ($oid <= 0) $oid = (int)$pick(['order_id', 'orderId', 'order']);
        if ($subject === '' || mb_strlen($details) < 10) out(false, 'Write a short title and at least 10 characters describing the problem.');
        $st = $pdo->prepare("SELECT o.id, o.user_id AS buyer_id, o.carrier_id, p.user_id AS supplier_id FROM orders o LEFT JOIN products p ON p.id = o.product_id WHERE o.id = ?");
        $st->execute([$oid]); $o = $st->fetch(PDO::FETCH_ASSOC);
        if (!$o) out(false, 'Order not found.');
        $parties = array_filter([(int)$o['buyer_id'], (int)$o['supplier_id'], (int)($o['carrier_id'] ?? 0)]);
        if (!in_array($uid, $parties, true)) out(false, 'You are not part of this order.');
        $dup = $pdo->prepare("SELECT COUNT(*) FROM dispute_cases WHERE order_id = ? AND raised_by = ? AND status IN ('Open','Investigating')"); $dup->execute([$oid, $uid]);
        if ((int)$dup->fetchColumn() > 0) out(false, 'You already have an open dispute on this order.');
        $against = $uid === (int)$o['buyer_id'] ? (int)$o['supplier_id'] : (int)$o['buyer_id'];
        $pdo->prepare("INSERT INTO dispute_cases (order_id, raised_by, against_id, subject, details) VALUES (?,?,?,?,?)")->execute([$oid, $uid, $against ?: null, $subject, $details]);
        $admins = $pdo->query("SELECT id FROM users WHERE role = 'System Admin' AND status <> 'Suspended'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $a) createNotification($pdo, (int)$a, 'New dispute', $me['name'] . ' raised a dispute on order #ORD-' . str_pad((string)$oid, 5, '0', STR_PAD_LEFT) . ': ' . $subject, 'dispute');
        if ($against) createNotification($pdo, $against, 'A dispute was raised', 'A dispute was raised on order #ORD-' . str_pad((string)$oid, 5, '0', STR_PAD_LEFT) . '. The System Admin will review it.', 'dispute');
        out(true, 'Your dispute was sent to the System Admin.');
    }

    if (in_array($action, ['investigate', 'message', 'note'], true)) {
        if (!$isAdmin) { http_response_code(403); out(false, 'Administrator access required.'); }
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'InterconnectAdmin') { http_response_code(403); out(false, 'Invalid request.'); }
        $id = (int)($_POST['id'] ?? 0); $text = mb_substr(trim((string)($_POST['text'] ?? '')), 0, 1000);
        $st = $pdo->prepare("SELECT * FROM dispute_cases WHERE id = ?"); $st->execute([$id]); $d = $st->fetch(PDO::FETCH_ASSOC);
        if (!$d) out(false, 'Dispute not found.');
        if (!in_array($d['status'], ['Open', 'Investigating'], true)) out(false, 'This dispute is already closed.');
        $ref = '#ORD-' . str_pad((string)$d['order_id'], 5, '0', STR_PAD_LEFT);
        $log = $pdo->prepare("INSERT INTO dispute_log (dispute_id, actor_id, kind, body) VALUES (?,?,?,?)");
        if ($action === 'investigate') {
            $pdo->prepare("UPDATE dispute_cases SET status = 'Investigating' WHERE id = ?")->execute([$id]);
            $log->execute([$id, $uid, 'status', 'Investigation started' . ($text !== '' ? ': ' . $text : '')]);
            foreach (array_filter([(int)$d['raised_by'], (int)$d['against_id']]) as $p) createNotification($pdo, $p, 'Dispute under investigation', 'The System Admin is investigating the dispute on order ' . $ref . '.', 'dispute');
            out(true, 'Investigation started; both sides were told.');
        }
        if ($text === '') out(false, 'Please write something.');
        if ($action === 'note') { $log->execute([$id, $uid, 'note', $text]); out(true, 'Private note saved (only admins see it).'); }
        // message both parties: a normal chat message from the admin + a notification
        $ms = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?,?,?)");
        $to = ($_POST['to'] ?? 'both'); $targets = [];
        if ($to === 'both' || $to === 'raiser') $targets[] = (int)$d['raised_by'];
        if (($to === 'both' || $to === 'other') && (int)$d['against_id']) $targets[] = (int)$d['against_id'];
        foreach ($targets as $t) { $ms->execute([$uid, $t, '[Dispute ' . $ref . '] ' . $text]); createNotification($pdo, $t, 'New Message from ' . $me['name'], 'About dispute on ' . $ref . ': ' . $text, 'message'); }
        $log->execute([$id, $uid, 'message', '(to ' . $to . ') ' . $text]);
        out(true, 'Message sent to ' . ($to === 'both' ? 'both parties' : ($to === 'raiser' ? 'the complainant' : 'the other party')) . '.');
    }

    if ($action === 'resolve') {
        if (!$isAdmin) { http_response_code(403); out(false, 'Administrator access required.'); }
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'InterconnectAdmin') { http_response_code(403); out(false, 'Invalid request.'); }
        $id = (int)($_POST['id'] ?? 0);
        $res = mb_substr(trim((string)($_POST['resolution'] ?? '')), 0, 1000);
        $new = ($_POST['outcome'] ?? '') === 'Dismissed' ? 'Dismissed' : 'Resolved';
        if ($res === '') out(false, 'Please write the decision.');
        $st = $pdo->prepare("SELECT * FROM dispute_cases WHERE id = ? AND status IN ('Open','Investigating')"); $st->execute([$id]); $d = $st->fetch(PDO::FETCH_ASSOC);
        if (!$d) out(false, 'Open dispute not found.');
        $pdo->prepare("UPDATE dispute_cases SET status = ?, resolution = ?, resolved_by = ?, resolved_at = NOW() WHERE id = ?")->execute([$new, $res, $uid, $id]);
        foreach (array_filter([(int)$d['raised_by'], (int)$d['against_id']]) as $p) createNotification($pdo, $p, 'Dispute ' . strtolower($new), 'Dispute "' . $d['subject'] . '" was ' . strtolower($new) . ' by the System Admin: ' . $res, 'dispute');
        $pdo->prepare("INSERT INTO dispute_log (dispute_id, actor_id, kind, body) VALUES (?,?,?,?)")->execute([$id, $uid, 'decision', $new . ': ' . $res]);
        auditLog($pdo, 'dispute.' . strtolower($new), $me, ['id' => $d['raised_by'], 'name' => 'Dispute #' . $id], $res);
        out(true, 'The dispute was marked ' . strtolower($new) . ' and both sides were told.');
    }
    out(false, 'Unknown action.');
} catch (PDOException $e) {
    error_log('disputes: ' . $e->getMessage());
    @mkdir(__DIR__ . '/../logs', 0755, true); @file_put_contents(__DIR__ . '/../logs/dispute_error.log', date('Y-m-d H:i:s') . '  ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
    http_response_code(500);
    out(false, 'Could not complete the action.' . (RESET_DEV_MODE ? ' ' . $e->getMessage() : ''), ['error_ref' => substr(md5($e->getMessage()), 0, 8)]);
}
