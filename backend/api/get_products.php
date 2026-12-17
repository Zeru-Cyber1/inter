<?php

require_once __DIR__ . '/session.php';

header("Content-Type: application/json");

require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);

    exit;
}

try {

    try { if (!$pdo->query("SHOW COLUMNS FROM products LIKE 'approval'")->fetch()) $pdo->exec("ALTER TABLE products ADD COLUMN approval VARCHAR(12) NOT NULL DEFAULT 'Approved', ADD COLUMN reject_reason VARCHAR(200) NULL"); } catch (PDOException $e) {}

    $stmt = $pdo->prepare("
        SELECT
            p.approval, p.reject_reason,
            p.id,
            p.product_name,
            p.category,
            p.quantity,
            p.unit,
            p.quality_grade,
            p.price,
            p.location,
            p.harvest_date,
            p.expiry_date,
            p.description,
            p.image,
            p.status,
            p.created_at,
            p.user_id AS supplier_id,
            u.name AS supplier_name,
            u.organization AS supplier_org
        FROM products p
        LEFT JOIN users u ON u.id = p.user_id
        ORDER BY p.created_at DESC
    ");

    $stmt->execute();

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Build a ready-to-use image URL (null when the product has no photo).
    $viewerId = (int)($_SESSION['user_id'] ?? 0);
    $viewerRole = '';
    if ($viewerId) { $rs = $pdo->prepare('SELECT role FROM users WHERE id = ? LIMIT 1'); $rs->execute([$viewerId]); $viewerRole = trim((string)$rs->fetchColumn()); }
    $isAdminViewer = strcasecmp($viewerRole, 'System Admin') === 0;
    $products = array_values(array_filter($products, function ($p) use ($viewerId, $isAdminViewer) {
        return ($p['approval'] ?? 'Approved') !== 'Rejected' || $isAdminViewer || (int)$p['supplier_id'] === $viewerId;
    }));
    foreach ($products as &$p) {
        $p['can_edit'] = $viewerId && ((int)$p['supplier_id'] === $viewerId);
        $p['image_url'] = !empty($p['image'])
            ? 'uploads/products/' . rawurlencode($p['image'])
            : null;
    }
    unset($p);

    echo json_encode([
        "success" => true,
        "products" => $products
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Could not load products."
    ]);
}

exit;
?>