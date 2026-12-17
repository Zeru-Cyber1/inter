<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

requireAdmin($pdo);

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(100, max(10, (int)($_GET['per_page'] ?? 25)));

try {
    [$sqlWhere, $params] = buildAuditFilter($_GET);

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM audit_log $sqlWhere");
    $cnt->execute($params);
    $total = (int)$cnt->fetchColumn();

    $offset = ($page - 1) * $perPage;
    $s = $pdo->prepare(
        "SELECT id, actor_id, actor_name, action, target_id, target_name, details, ip, created_at
         FROM audit_log $sqlWhere ORDER BY id DESC LIMIT " . (int)$perPage . " OFFSET " . (int)$offset
    );
    $s->execute($params);

    echo json_encode([
        'success' => true,
        'entries' => $s->fetchAll(),
        'total'   => $total,
        'page'    => $page,
        'per_page'=> $perPage
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log('admin_audit_log error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load the audit log.']);
}
