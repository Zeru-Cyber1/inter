<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$me = (int)$_SESSION['user_id'];
const LOW_STOCK_LIMIT = 50; // a listing with this quantity or less counts as "low stock"

// orders / notifications may not exist yet: a missing table must never break the dashboard.
function dbRows(PDO $pdo, string $sql, array $p = []): array
{
    try {
        $s = $pdo->prepare($sql);
        $s->execute($p);
        return $s->fetchAll();
    } catch (PDOException $e) {
        error_log('dashboard_stats: ' . $e->getMessage());
        return [];
    }
}

function dbOne(PDO $pdo, string $sql, array $p = [], $default = 0)
{
    $r = dbRows($pdo, $sql, $p);
    return $r ? array_values($r[0])[0] : $default;
}

// Returns [trend, text] for a "this period vs the last one" line.
function compareText(float $cur, float $prev, string $suffix): array
{
    if ($prev > 0) {
        $pct = (int)round(($cur - $prev) / $prev * 100);
        return [$pct >= 0 ? 'up' : 'down', ($pct >= 0 ? '↑ ' : '↓ ') . abs($pct) . '% ' . $suffix];
    }
    if ($cur > 0) return ['up', 'New ' . $suffix];
    return ['', 'No sales to compare yet'];
}

try {
    $st = $pdo->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
    $st->execute([$me]);
    $role = (string)$st->fetchColumn();
    $isSupplier = ($role === 'Cooperative Admin');
    $isAdmin = ($role === 'System Admin');

    // Whose orders / products does this dashboard cover?
    if ($isSupplier)    { $oCond = 'p.user_id = ?'; $oPar = [$me]; $pCond = 'user_id = ?'; $pPar = [$me]; }
    elseif ($isAdmin)   { $oCond = '1 = 1';         $oPar = [];    $pCond = '1 = 1';       $pPar = []; }
    else                { $oCond = 'o.user_id = ?'; $oPar = [$me]; $pCond = '1 = 1';       $pPar = []; }

    $oFrom = "FROM orders o INNER JOIN products p ON p.id = o.product_id WHERE $oCond";
    $live = "LOWER(o.status) NOT IN ('cancelled','rejected')";
    $monthStart = "DATE_FORMAT(CURDATE(), '%Y-%m-01')";

    $listings = (int)dbOne($pdo, "SELECT COUNT(*) FROM products WHERE $pCond AND LOWER(status) = 'available'", $pPar);
    $totalProducts = (int)dbOne($pdo, "SELECT COUNT(*) FROM products WHERE $pCond", $pPar);
    $pending = (int)dbOne($pdo, "SELECT COUNT(*) $oFrom AND LOWER(o.status) = 'pending'", $oPar);
    $pendingToday = (int)dbOne($pdo, "SELECT COUNT(*) $oFrom AND LOWER(o.status) = 'pending' AND o.created_at >= CURDATE()", $oPar);
    $cur = (float)dbOne($pdo, "SELECT COALESCE(SUM(o.total_price),0) $oFrom AND $live AND o.created_at >= $monthStart", $oPar);
    $last = (float)dbOne($pdo,
        "SELECT COALESCE(SUM(o.total_price),0) $oFrom AND $live
         AND o.created_at >= DATE_SUB($monthStart, INTERVAL 1 MONTH) AND o.created_at < $monthStart", $oPar);
    [$salesTrend, $salesSub] = compareText($cur, $last, 'vs last month');

    $cards = [];
    $cards[] = [
        'icon' => '🌾',
        'label' => $isSupplier || $isAdmin ? 'Active Listings' : 'Available Listings',
        'value' => $listings, 'kind' => 'number',
        'sub' => $isSupplier || $isAdmin ? number_format($totalProducts) . ' products in total' : 'On the marketplace',
        'trend' => ''
    ];
    $cards[] = [
        'icon' => '📦', 'label' => 'Pending Orders', 'value' => $pending, 'kind' => 'number',
        'sub' => $pendingToday > 0 ? '↑ ' . $pendingToday . ' new today' : 'No new orders today',
        'trend' => $pendingToday > 0 ? 'up' : ''
    ];
    $cards[] = [
        'icon' => '💰', 'label' => $isSupplier || $isAdmin ? 'Sales (Month)' : 'Spent (Month)',
        'value' => $cur, 'kind' => 'money', 'sub' => $salesSub, 'trend' => $salesTrend
    ];
    if ($isSupplier || $isAdmin) {
        $low = (int)dbOne($pdo,
            "SELECT COUNT(*) FROM products WHERE $pCond AND LOWER(status) = 'available' AND quantity <= ?",
            array_merge($pPar, [LOW_STOCK_LIMIT]));
        $cards[] = [
            'icon' => '⚠️', 'label' => 'Low Stock Items', 'value' => $low, 'kind' => 'number',
            'sub' => $low > 0 ? 'Needs attention (≤ ' . LOW_STOCK_LIMIT . ')' : 'Everything is stocked',
            'trend' => $low > 0 ? 'down' : ''
        ];
    } else {
        $transit = (int)dbOne($pdo, "SELECT COUNT(*) $oFrom AND LOWER(o.status) = 'in transit'", $oPar);
        $cards[] = [
            'icon' => '🚚', 'label' => 'In Transit', 'value' => $transit, 'kind' => 'number',
            'sub' => $transit > 0 ? 'On the way to you' : 'Nothing on the way', 'trend' => ''
        ];
    }

    // ---- Recent orders ----
    $recentRows = dbRows($pdo,
        "SELECT o.id, o.quantity, o.total_price, o.status, o.created_at, p.product_name, p.unit,
                b.name AS buyer_name, b.organization AS buyer_org, b.role AS buyer_role,
                s.name AS supplier_name, s.organization AS supplier_org
         FROM orders o
         INNER JOIN products p ON p.id = o.product_id
         LEFT JOIN users b ON b.id = o.user_id
         LEFT JOIN users s ON s.id = p.user_id
         WHERE $oCond ORDER BY o.created_at DESC, o.id DESC LIMIT 5", $oPar);
    $recent = [];
    foreach ($recentRows as $r) {
        $buyerSide = $isSupplier || $isAdmin;
        $recent[] = [
            'number'     => '#ORD-' . str_pad((string)$r['id'], 5, '0', STR_PAD_LEFT),
            'party'      => $buyerSide ? ($r['buyer_org'] ?: $r['buyer_name']) : ($r['supplier_org'] ?: $r['supplier_name']),
            'party_role' => $buyerSide ? $r['buyer_role'] : 'Cooperative Admin',
            'product'    => $r['product_name'],
            'quantity'   => (float)$r['quantity'],
            'unit'       => $r['unit'],
            'total'      => (float)$r['total_price'],
            'status'     => $r['status'],
            'created_at' => $r['created_at']
        ];
    }

    // ---- Last 7 days of sales ----
    $today = (string)dbOne($pdo, 'SELECT CURDATE()', [], date('Y-m-d'));
    $wk = dbRows($pdo,
        "SELECT DATE(o.created_at) AS d, SUM(o.total_price) AS v $oFrom AND $live
         AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(o.created_at)", $oPar);
    $byDay = [];
    foreach ($wk as $r) $byDay[$r['d']] = (float)$r['v'];
    $days = [];
    $weekTotal = 0.0;
    for ($i = 6; $i >= 0; $i--) {
        $dt = new DateTime($today);
        $dt->modify("-$i day");
        $v = $byDay[$dt->format('Y-m-d')] ?? 0.0;
        $weekTotal += $v;
        $days[] = ['label' => $dt->format('D'), 'value' => $v];
    }
    $prevWeek = (float)dbOne($pdo,
        "SELECT COALESCE(SUM(o.total_price),0) $oFrom AND $live
         AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) AND o.created_at < DATE_SUB(CURDATE(), INTERVAL 6 DAY)", $oPar);
    [$weekTrend, $weekText] = compareText($weekTotal, $prevWeek, 'vs previous 7 days');
    // same weekday one week earlier, for the dashed comparison line
    $pw = dbRows($pdo,
        "SELECT DATE(o.created_at) AS d, SUM(o.total_price) AS v $oFrom AND $live
         AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) AND o.created_at < DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(o.created_at)", $oPar);
    $prevByDay = [];
    foreach ($pw as $r) $prevByDay[$r['d']] = (float)$r['v'];
    foreach ($days as $k => $_d) {
        $dt = new DateTime($today);
        $dt->modify('-' . (6 - $k + 7) . ' day');
        $days[$k]['prev'] = $prevByDay[$dt->format('Y-m-d')] ?? 0.0;
    }
    $recentTotal = (int)dbOne($pdo, "SELECT COUNT(*) $oFrom", $oPar);

    // ---- Activity feed = this user's latest notifications ----
    $activity = dbRows($pdo,
        'SELECT title, message, type, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 5', [$me]);

    // ---- Inventory (lowest stock first) ----
    $inv = dbRows($pdo,
        "SELECT product_name, quantity, unit FROM products WHERE $pCond AND LOWER(status) = 'available'
         ORDER BY quantity ASC LIMIT 5", $pPar);
    $maxQty = (float)dbOne($pdo, "SELECT COALESCE(MAX(quantity),0) FROM products WHERE $pCond AND LOWER(status) = 'available'", $pPar);
    foreach ($inv as &$x) $x['quantity'] = (float)$x['quantity'];
    unset($x);

    echo json_encode([
        'success'   => true,
        'role'      => $role,
        'subtitle'  => $isSupplier ? "Here's what's happening in your cooperative today."
                     : ($isAdmin ? "Here's what's happening across the platform today."
                                 : "Here's what's happening with your orders today."),
        'cards'     => $cards,
        'recent_orders' => $recent,
        'recent_total' => $recentTotal,
        'week'      => ['days' => $days, 'total' => $weekTotal, 'change_text' => $weekText, 'trend' => $weekTrend],
        'activity'  => $activity,
        'inventory' => [
            'title' => $isSupplier ? 'Inventory Health' : ($isAdmin ? 'Inventory Health (All Products)' : 'Marketplace Stock'),
            'items' => $inv, 'max' => $maxQty, 'low_limit' => LOW_STOCK_LIMIT
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log('dashboard_stats error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load the dashboard.']);
}
