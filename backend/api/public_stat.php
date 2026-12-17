<?php
// Public landing-page statistics. No login required, so this returns
// aggregate counts only: never names, contacts or individual orders.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');
require_once __DIR__ . '/db.php';

try {
    $cooperatives = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Cooperative Admin'")->fetchColumn();
    $buyers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('Hotel Manager','Wholesaler')")->fetchColumn();
    $listings = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE LOWER(status) = 'available'")->fetchColumn();
    $monthly = (float)$pdo->query("SELECT COALESCE(SUM(total_price),0) FROM orders WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LOWER(status) NOT IN ('cancelled','rejected')")->fetchColumn();

    echo json_encode([
        'success' => true,
        'stats' => [
            'cooperatives'    => $cooperatives,
            'buyers'          => $buyers,
            'active_listings' => $listings,
            'monthly_traded'  => $monthly
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('public_stat error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load statistics.']);
}
