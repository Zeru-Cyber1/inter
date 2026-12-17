<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/sms.php';

requireAdmin($pdo);

// orders / products may not exist yet on a fresh install: never fail the whole panel.
function safeRow(PDO $pdo, string $sql): ?array
{
    try {
        $row = $pdo->query($sql)->fetch();
        return $row ?: null;
    } catch (PDOException $e) {
        error_log('admin_stats: ' . $e->getMessage());
        return null;
    }
}

try {
    // Database health: time one trivial query.
    $t0 = microtime(true);
    $pdo->query('SELECT 1');
    $dbMs = round((microtime(true) - $t0) * 1000, 1);

    $u = $pdo->query(
        "SELECT COUNT(*) AS total,
                SUM(role = 'Cooperative Admin') AS coops,
                SUM(role IN ('Hotel Manager','Wholesaler')) AS buyers,
                SUM(role = 'System Admin') AS admins,
                SUM(status = 'Suspended') AS suspended
         FROM users"
    )->fetch();

    $p = safeRow($pdo,
        "SELECT COUNT(*) AS total, SUM(LOWER(status) = 'available') AS listed FROM products");

    $o = safeRow($pdo,
        "SELECT COUNT(*) AS cnt, COALESCE(SUM(total_price), 0) AS val
         FROM orders
         WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
           AND LOWER(status) NOT IN ('cancelled', 'rejected')");

    $recent = $pdo->query(
        "SELECT id, name, organization, role, created_at
         FROM users ORDER BY created_at DESC, id DESC LIMIT 6"
    )->fetchAll();

    // extra numbers for the admin charts (each one optional: never breaks the panel)
    $byRole = [];
    foreach ($pdo->query("SELECT role, COUNT(*) AS c FROM users GROUP BY role")->fetchAll() as $r) $byRole[$r['role']] = (int)$r['c'];
    $months = [];
    try {
        $reg = [];
        foreach ($pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') AS m, COUNT(*) AS c FROM users
                              WHERE created_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH) GROUP BY m")->fetchAll() as $r) $reg[$r['m']] = (int)$r['c'];
        for ($i = 5; $i >= 0; $i--) { $k = date('Y-m', strtotime("-$i month", strtotime(date('Y-m-01')))); $months[] = ['m' => $k, 'n' => $reg[$k] ?? 0]; }
    } catch (PDOException $e) { $months = []; }
    $new30 = (int)($pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->fetchColumn() ?: 0);
    $daily = [];
    try {
        $dm = [];
        foreach ($pdo->query("SELECT DATE(created_at) AS d, COUNT(*) AS c, COALESCE(SUM(total_price),0) AS v FROM orders
                              WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 11 DAY) AND LOWER(status) NOT IN ('cancelled','rejected') GROUP BY DATE(created_at)")->fetchAll() as $r) $dm[$r['d']] = $r;
        for ($i = 11; $i >= 0; $i--) { $k = date('Y-m-d', strtotime("-$i day")); $daily[] = ['d' => $k, 'cnt' => (int)($dm[$k]['c'] ?? 0), 'val' => (float)($dm[$k]['v'] ?? 0)]; }
    } catch (PDOException $e) { $daily = []; }
    $disputes = ['available' => false, 'open' => 0, 'total' => 0];
    try {
        $d1 = $pdo->query("SELECT COUNT(*) AS t, SUM(LOWER(status) IN ('open','investigating')) AS o FROM dispute_cases")->fetch();
        $disputes = ['available' => true, 'open' => (int)($d1['o'] ?? 0), 'total' => (int)($d1['t'] ?? 0)];
    } catch (PDOException $e) { /* no disputes table yet */ }

    [$mailSmtp, $mailLabel] = mailModeLabel();
    [$smsReal, $smsLabel] = smsModeLabel();

    $uploadsOk = true;
    foreach (['products', 'avatars'] as $d) {
        $dir = __DIR__ . '/../uploads/' . $d;
        if (!is_dir($dir) || !is_writable($dir)) $uploadsOk = false;
    }

    echo json_encode([
        'success' => true,
        'users' => [
            'total'     => (int)$u['total'],
            'coops'     => (int)$u['coops'],
            'buyers'    => (int)$u['buyers'],
            'admins'    => (int)$u['admins'],
            'suspended' => (int)$u['suspended']
        ],
        'products' => $p ? ['total' => (int)$p['total'], 'listed' => (int)$p['listed']] : null,
        'orders'   => $o ? ['month_count' => (int)$o['cnt'], 'month_value' => (float)$o['val']] : null,
        'recent_users' => $recent,
        'by_role' => $byRole,
        'registrations' => $months,
        'new_30d' => $new30,
        'orders_daily' => $daily,
        'disputes' => $disputes,
        'health' => [
            'db_ms'            => $dbMs,
            'uploads_writable' => $uploadsOk,
            'php_version'      => PHP_VERSION,
            'mail_smtp'        => $mailSmtp,
            'mail_label'       => $mailLabel,
            'sms_real'         => $smsReal,
            'sms_label'        => $smsLabel,
            'config_error'     => defined('CONFIG_LOCAL_ERROR') ? CONFIG_LOCAL_ERROR : null,
            'server_time'      => date('Y-m-d H:i:s')
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log('admin_stats error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load platform statistics.']);
}
