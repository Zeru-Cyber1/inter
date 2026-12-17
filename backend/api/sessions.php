<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$mine = hash('sha256', session_id());

function out(bool $ok, string $msg, array $extra = []): void
{
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    ensureAuthSchema($pdo);

    /* ---------- LIST ---------- */
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $s = $pdo->prepare(
            "SELECT id, sid_hash, ip, user_agent, created_at, last_seen
             FROM user_sessions
             WHERE user_id = ? AND last_seen > (NOW() - INTERVAL 7 DAY)
             ORDER BY last_seen DESC"
        );
        $s->execute([$userId]);
        $rows = $s->fetchAll();
        foreach ($rows as &$r) {
            $r['current'] = hash_equals($mine, $r['sid_hash']);
            $r['id'] = (int)$r['id'];
            unset($r['sid_hash']);      // never sent to the browser
        }
        unset($r);
        out(true, 'OK', ['sessions' => $rows]);
    }

    /* ---------- SIGN OUT ---------- */
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        out(false, 'Invalid request method.');
    }

    // Cross-site forms cannot add this header, which blocks forged sign-out requests.
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'Interconnect') {
        http_response_code(403);
        out(false, 'Invalid request.');
    }

    $me = ['id' => $userId, 'name' => (string)($_SESSION['name'] ?? '')];
    $action = $_POST['action'] ?? '';

    if ($action === 'revoke') {
        $id = (int)($_POST['id'] ?? 0);
        $d = $pdo->prepare("DELETE FROM user_sessions WHERE id = ? AND user_id = ? AND sid_hash <> ?");
        $d->execute([$id, $userId, $mine]);
        if ($d->rowCount() === 0) out(false, 'That device is no longer signed in.');
        auditLog($pdo, 'user.sessions_revoked', $me, $me, 'Signed out one device');
        out(true, 'Device signed out.');
    }

    if ($action === 'revoke_others') {
        $d = $pdo->prepare("DELETE FROM user_sessions WHERE user_id = ? AND sid_hash <> ?");
        $d->execute([$userId, $mine]);
        $n = $d->rowCount();
        auditLog($pdo, 'user.sessions_revoked', $me, $me, 'Signed out ' . $n . ' other device(s)');
        out(true, $n > 0 ? 'Signed out ' . $n . ' other device' . ($n === 1 ? '' : 's') . '.' : 'There were no other devices.');
    }

    out(false, 'Unknown action.');

} catch (PDOException $e) {
    error_log('sessions error: ' . $e->getMessage());
    http_response_code(500);
    out(false, 'Could not complete the request.');
}
