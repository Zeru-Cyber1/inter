<?php
// System Admin: product moderation, order monitoring and reports.
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/notification_helper.php';
$me = requireAdmin($pdo);
function out(bool $ok, string $msg = '', array $x = []): void { echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $x), JSON_UNESCAPED_UNICODE); exit; }
$action = $_REQUEST['action'] ?? '';
$unfinished = "LOWER(TRIM(o.status)) NOT IN ('delivered','completed','cancelled','rejected')";

try {
    try { if (!$pdo->query("SHOW COLUMNS FROM products LIKE 'approval'")->fetch()) $pdo->exec("ALTER TABLE products ADD COLUMN approval VARCHAR(12) NOT NULL DEFAULT 'Approved', ADD COLUMN reject_reason VARCHAR(200) NULL"); } catch (PDOException $e) {}

    if ($action === 'products') {
        $rows = $pdo->query("SELECT p.id, p.product_name, p.category, p.quantity, p.unit, p.price, p.status, p.approval, p.reject_reason, p.expiry_date, p.created_at,
                    u.name AS owner, u.organization AS owner_org
                FROM products p LEFT JOIN users u ON u.id = p.user_id ORDER BY p.id DESC LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
        $today = date('Y-m-d'); $sum = ['total' => 0, 'low' => 0, 'expired' => 0, 'unavailable' => 0, 'rejected' => 0, 'soldout' => 0];
        foreach ($rows as &$r) {
            $sum['total']++;
            $r['expired'] = !empty($r['expiry_date']) && $r['expiry_date'] < $today;
            $r['low'] = (float)$r['quantity'] > 0 && (float)$r['quantity'] <= 10;
            if ($r['expired']) $sum['expired']++;
            if ($r['low']) $sum['low']++;
            if (strtolower($r['status']) === 'unavailable') $sum['unavailable']++;
            if (strtolower($r['status']) === 'out of stock') $sum['soldout']++;
            if ($r['approval'] === 'Rejected') $sum['rejected']++;
        }
        unset($r);
        $cats = $pdo->query("SELECT category, COUNT(*) AS n FROM products GROUP BY category ORDER BY n DESC")->fetchAll(PDO::FETCH_ASSOC);
        out(true, '', ['products' => $rows, 'summary' => $sum, 'categories' => $cats]);
    }

    if ($action === 'orders') {
        $rows = $pdo->query("SELECT o.id, o.status, o.total_price, o.quantity, o.created_at, o.delivery_date, o.payment_status, p.product_name,
                    b.name AS buyer, b.phone AS buyer_phone, s.name AS seller, s.phone AS seller_phone, DATEDIFF(CURDATE(), o.delivery_date) AS late_days
                FROM orders o LEFT JOIN products p ON p.id = o.product_id LEFT JOIN users b ON b.id = o.user_id LEFT JOIN users s ON s.id = p.user_id
                ORDER BY o.id DESC LIMIT 300")->fetchAll(PDO::FETCH_ASSOC);
        $cnt = []; $delayed = 0;
        foreach ($rows as &$r) {
            $k = $r['status']; $cnt[$k] = ($cnt[$k] ?? 0) + 1;
            $open = !in_array(strtolower(trim($r['status'])), ['delivered', 'completed', 'cancelled', 'rejected'], true);
            $r['delayed'] = $open && $r['delivery_date'] && (int)$r['late_days'] > 0;
            if ($r['delayed']) $delayed++;
        }
        unset($r);
        out(true, '', ['orders' => $rows, 'counts' => $cnt, 'delayed' => $delayed]);
    }

    if ($action === 'report') {
        $period = $_GET['period'] ?? 'week';
        $days = $period === 'day' ? 1 : ($period === 'month' ? 30 : 7);
        $from = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
        $f = [$from];
        $one = function ($sql) use ($pdo, $f) { $s = $pdo->prepare($sql); $s->execute($f); return $s->fetchAll(PDO::FETCH_ASSOC); };
        $t = $one("SELECT COUNT(*) AS orders, SUM(LOWER(TRIM(status)) = 'delivered') AS delivered, SUM(LOWER(TRIM(status)) = 'cancelled') AS cancelled,
                   COALESCE(SUM(CASE WHEN LOWER(TRIM(status)) = 'delivered' THEN total_price END),0) AS sales,
                   SUM(LOWER(payment_status) = 'paid') AS paid_tx FROM orders WHERE created_at >= ?")[0];
        $orders = (int)$t['orders'];
        $coops = $one("SELECT u.name, COUNT(*) AS orders, COALESCE(SUM(CASE WHEN LOWER(TRIM(o.status)) = 'delivered' THEN o.total_price END),0) AS sales
                       FROM orders o JOIN products p ON p.id = o.product_id JOIN users u ON u.id = p.user_id WHERE o.created_at >= ? GROUP BY u.id ORDER BY orders DESC, sales DESC LIMIT 5");
        $hotels = $one("SELECT u.name, COUNT(*) AS orders, COALESCE(SUM(o.total_price),0) AS spent FROM orders o JOIN users u ON u.id = o.user_id WHERE o.created_at >= ? GROUP BY u.id ORDER BY orders DESC, spent DESC LIMIT 5");
        $prods = $one("SELECT p.product_name AS name, COUNT(*) AS orders, COALESCE(SUM(o.quantity),0) AS qty FROM orders o JOIN products p ON p.id = o.product_id WHERE o.created_at >= ? GROUP BY p.id ORDER BY orders DESC, qty DESC LIMIT 5");
        $d = ['available' => false, 'raised' => 0, 'resolved' => 0, 'open' => 0];
        try { $x = $one("SELECT COUNT(*) AS n, SUM(status = 'Resolved') AS r, SUM(status = 'Open') AS o FROM dispute_cases WHERE created_at >= ?")[0]; $d = ['available' => true, 'raised' => (int)$x['n'], 'resolved' => (int)$x['r'], 'open' => (int)$x['o']]; } catch (PDOException $e) {}
        out(true, '', ['period' => $period, 'from' => substr($from, 0, 10), 'to' => date('Y-m-d'),
            'totals' => ['orders' => $orders, 'delivered' => (int)$t['delivered'], 'cancelled' => (int)$t['cancelled'], 'sales' => (float)$t['sales'], 'transactions' => (int)$t['paid_tx'],
                'completion_rate' => $orders ? round($t['delivered'] / $orders * 100) : 0],
            'coops' => $coops, 'hotels' => $hotels, 'products' => $prods, 'disputes' => $d]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Invalid request method.');
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'InterconnectAdmin') { http_response_code(403); out(false, 'Invalid request.'); }

    if ($action === 'set_approval') {
        $id = (int)($_POST['product_id'] ?? 0);
        $dec = ($_POST['decision'] ?? '') === 'Rejected' ? 'Rejected' : 'Approved';
        $reason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 200);
        if ($dec === 'Rejected' && $reason === '') out(false, 'Please write the reason for rejecting.');
        $st = $pdo->prepare("SELECT product_name, user_id FROM products WHERE id = ?"); $st->execute([$id]); $p = $st->fetch(PDO::FETCH_ASSOC);
        if (!$p) out(false, 'Product not found.');
        $pdo->prepare("UPDATE products SET approval = ?, reject_reason = ? WHERE id = ?")->execute([$dec, $dec === 'Rejected' ? $reason : null, $id]);
        createNotification($pdo, (int)$p['user_id'], 'Product listing ' . strtolower($dec), 'Your product "' . $p['product_name'] . '" was ' . strtolower($dec) . ' by the System Admin.' . ($reason !== '' ? ' Reason: ' . $reason : ''), 'product');
        auditLog($pdo, 'product.' . strtolower($dec), $me, ['id' => $p['user_id'], 'name' => $p['product_name']], $reason);
        out(true, '"' . $p['product_name'] . '" was ' . strtolower($dec) . '.');
    }

    if ($action === 'rename_category') {
        $from = trim((string)($_POST['from'] ?? '')); $to = mb_substr(trim((string)($_POST['to'] ?? '')), 0, 60);
        if ($from === '' || $to === '') out(false, 'Both names are required.');
        $st = $pdo->prepare("UPDATE products SET category = ? WHERE category = ?"); $st->execute([$to, $from]);
        auditLog($pdo, 'category.renamed', $me, null, $from . ' -> ' . $to . ' (' . $st->rowCount() . ' products)');
        out(true, $st->rowCount() . ' product(s) moved from "' . $from . '" to "' . $to . '".');
    }
    out(false, 'Unknown action.');
} catch (PDOException $e) {
    error_log('admin_manage: ' . $e->getMessage());
    http_response_code(500);
    out(false, 'Could not load or save.' . (RESET_DEV_MODE ? ' ' . $e->getMessage() : ''));
}
