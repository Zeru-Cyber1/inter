<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';

$me = requireAdmin($pdo);   // System Admin only (errors are JSON, sent before any CSV)

const EXPORT_MAX_ROWS = 10000;

// A cell that starts with = + - @ would be run as a formula by Excel. Names and details can be typed by
// anyone (for example a failed sign-in), so such cells get a leading apostrophe.
function csvSafe($v): string
{
    $v = (string)$v;
    return ($v !== '' && preg_match('/^[=+\-@\t\r]/', $v)) ? "'" . $v : $v;
}

try {
    [$sqlWhere, $params, $filterText] = buildAuditFilter($_GET);

    $s = $pdo->prepare(
        "SELECT id, created_at, actor_name, action, target_name, details, ip
         FROM audit_log $sqlWhere ORDER BY id DESC LIMIT " . (int)EXPORT_MAX_ROWS
    );
    $s->execute($params);
    $rows = $s->fetchAll();

    // The export itself is recorded.
    auditLog($pdo, 'audit.exported', $me, null, count($rows) . ' row(s); ' . $filterText);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="audit-log-' . date('Ymd-His') . '.csv"');
    header('Cache-Control: no-store');

    echo "\xEF\xBB\xBF";   // so Excel opens it as UTF-8
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'When', 'Who', 'Action', 'Affected', 'Details', 'IP'], ',', '"', '');
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'],
            $r['created_at'],
            csvSafe($r['actor_name']),
            $r['action'],
            csvSafe($r['target_name']),
            csvSafe($r['details']),
            $r['ip']
        ], ',', '"', '');
    }
    fclose($out);

} catch (PDOException $e) {
    error_log('admin_audit_export error: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Could not export the audit log.']);
}
