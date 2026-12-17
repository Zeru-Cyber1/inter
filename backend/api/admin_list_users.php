<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/sms.php';
require_once __DIR__ . '/profile_helper.php';

$me = requireAdmin($pdo);

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(50, max(5, (int)($_GET['per_page'] ?? 15)));
$q       = trim($_GET['q'] ?? '');
$role    = trim($_GET['role'] ?? '');
$status  = trim($_GET['status'] ?? '');

try {
    ensureProfileColumns($pdo);

    $where = [];
    $params = [];

    if ($q !== '') {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $where[] = "(name LIKE ? OR organization LIKE ? OR email LIKE ? OR phone LIKE ?)";
        array_push($params, $like, $like, $like, $like);
    }
    if (in_array($role, ['Cooperative Admin', 'Hotel Manager', 'Wholesaler', 'Logistics', 'System Admin'], true)) {
        $where[] = "role = ?";
        $params[] = $role;
    }
    if (in_array($status, ['Active', 'Suspended'], true)) {
        $where[] = "status = ?";
        $params[] = $status;
    }
    $sqlWhere = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM users $sqlWhere");
    $cnt->execute($params);
    $total = (int)$cnt->fetchColumn();

    $offset = ($page - 1) * $perPage;
    $list = $pdo->prepare(
        "SELECT id, name, organization, email, phone, phone_verified_at, phone_verified_number, role, status, avatar, email_verified_at, created_at
         FROM users $sqlWhere
         ORDER BY created_at DESC, id DESC
         LIMIT " . (int)$perPage . " OFFSET " . (int)$offset
    );
    $list->execute($params);
    $users = $list->fetchAll();

    // Which e-mails / phones are locked out right now because of failed sign-ins?
    $lockedMap = [];
    try {
        $lk = $pdo->query(
            "SELECT identifier FROM login_attempts
             WHERE created_at > (NOW() - INTERVAL " . (int)LOGIN_WINDOW_MIN . " MINUTE)
             GROUP BY identifier HAVING COUNT(*) >= " . (int)LOGIN_MAX_FAILS
        );
        foreach ($lk->fetchAll() as $lr) $lockedMap[$lr['identifier']] = true;
    } catch (PDOException $e) {
        error_log('admin_list_users lock lookup: ' . $e->getMessage());
    }

    foreach ($users as &$u) {
        $u['id'] = (int)$u['id'];
        $u['email_verified'] = !empty($u['email_verified_at']);
        $u['phone_verified'] = phoneIsVerified($u);
        unset($u['phone_verified_at'], $u['phone_verified_number']);
        unset($u['email_verified_at']);
        $u['locked'] = isset($lockedMap[mb_strtolower((string)$u['email'])]) || isset($lockedMap[mb_strtolower((string)$u['phone'])]);
        $u['avatar_url'] = !empty($u['avatar']) ? 'uploads/avatars/' . rawurlencode($u['avatar']) : null;
        unset($u['avatar']);
    }
    unset($u);

    $s = $pdo->query(
        "SELECT COUNT(*) AS total,
                SUM(status = 'Active') AS active,
                SUM(status = 'Suspended') AS suspended,
                SUM(role = 'Cooperative Admin') AS coops,
                SUM(role IN ('Hotel Manager','Wholesaler')) AS buyers,
                SUM(role = 'System Admin') AS admins
         FROM users"
    )->fetch();

    echo json_encode([
        'success'  => true,
        'self_id'  => (int)$me['id'],
        'users'    => $users,
        'total'    => $total,
        'page'     => $page,
        'per_page' => $perPage,
        'stats'    => array_map('intval', $s)
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log('admin_list_users error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load users.']);
}
