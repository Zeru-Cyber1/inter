<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/profile_helper.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/sms.php';

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$viewerId = (int)$_SESSION['user_id'];
$targetId = (isset($_GET['id']) && $_GET['id'] !== '') ? (int)$_GET['id'] : $viewerId;

if ($targetId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid profile.']);
    exit;
}

// Optional tables (orders, reviews) may not exist yet: never break the profile because of them.
function safeAll(PDO $pdo, string $sql, array $params = []): array
{
    try {
        $s = $pdo->prepare($sql);
        $s->execute($params);
        return $s->fetchAll();
    } catch (PDOException $e) {
        error_log('get_profile: ' . $e->getMessage());
        return [];
    }
}

function safeVal(PDO $pdo, string $sql, array $params = [], $default = 0)
{
    $rows = safeAll($pdo, $sql, $params);
    return $rows ? array_values($rows[0])[0] : $default;
}

try {
    ensureProfileColumns($pdo);
    ensureAuthSchema($pdo);

    $stmt = $pdo->prepare(
        "SELECT id, role, name, organization, location, bio, avatar, bank_name, bank_account_name, bank_account_number, email, email_verified_at, phone, phone_verified_at, phone_verified_number, gender, created_at
         FROM users WHERE id = ? LIMIT 1"
    );
    $stmt->execute([$targetId]);
    $u = $stmt->fetch();

    if (!$u) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Profile not found.']);
        exit;
    }

    $isOwn = ($targetId === $viewerId);
    $isSupplier = (strcasecmp(trim($u['role']), 'Cooperative Admin') === 0);

    $profile = [
        'id'           => (int)$u['id'],
        'role'         => $u['role'],
        'name'         => $u['name'],
        'organization' => $u['organization'],
        'location'     => $u['location'],
        'bio'          => $u['bio'],
        'avatar_url'   => !empty($u['avatar']) ? 'uploads/avatars/' . rawurlencode($u['avatar']) : null,
        'member_since' => $u['created_at'],
        'is_own'       => $isOwn,
        'is_supplier'  => $isSupplier,
        'phone_verified' => phoneIsVerified($u)   // only yes/no; the number itself stays private
    ];

    // Contact details are private: only the owner sees them. Others use Messages.
    if ($isOwn) {
        $profile['email'] = $u['email'];
        $profile['email_verified'] = !empty($u['email_verified_at']);
        $profile['phone'] = $u['phone'];
        $profile['gender'] = $u['gender'];
    }

    $stats = [];
    $products = [];
    $reviews = [];

    if ($isSupplier) {
        $stats['active_listings'] = (int)safeVal($pdo, "SELECT COUNT(*) FROM products WHERE user_id = ? AND LOWER(status) = 'available'", [$targetId]);
        $stats['total_products']  = (int)safeVal($pdo, "SELECT COUNT(*) FROM products WHERE user_id = ?", [$targetId]);
        $stats['delivered_orders'] = (int)safeVal($pdo,
            "SELECT COUNT(*) FROM orders o INNER JOIN products p ON p.id = o.product_id
             WHERE p.user_id = ? AND LOWER(o.status) = 'delivered'", [$targetId]);

        $r = safeAll($pdo, "SELECT COUNT(*) AS c, AVG(rating) AS a FROM reviews WHERE supplier_id = ?", [$targetId]);
        $stats['review_count'] = $r ? (int)$r[0]['c'] : 0;
        $stats['avg_rating'] = ($r && $r[0]['a'] !== null) ? round((float)$r[0]['a'], 1) : 0;

        $products = safeAll($pdo,
            "SELECT id, product_name, category, price, unit, quality_grade, image
             FROM products WHERE user_id = ? AND LOWER(status) = 'available'
             ORDER BY created_at DESC LIMIT 6", [$targetId]);
        foreach ($products as &$p) {
            $p['image_url'] = !empty($p['image']) ? 'uploads/products/' . rawurlencode($p['image']) : null;
            unset($p['image']);
        }
        unset($p);

        $reviews = safeAll($pdo,
            "SELECT r.rating, r.review_text, r.created_at, p.product_name, u.name AS reviewer_name
             FROM reviews r
             LEFT JOIN products p ON p.id = r.product_id
             LEFT JOIN users u ON u.id = r.reviewer_id
             WHERE r.supplier_id = ? ORDER BY r.created_at DESC LIMIT 5", [$targetId]);
    } else {
        $stats['orders_placed']    = (int)safeVal($pdo, "SELECT COUNT(*) FROM orders WHERE user_id = ?", [$targetId]);
        $stats['delivered_orders'] = (int)safeVal($pdo, "SELECT COUNT(*) FROM orders WHERE user_id = ? AND LOWER(status) = 'delivered'", [$targetId]);
        $stats['active_orders']    = (int)safeVal($pdo, "SELECT COUNT(*) FROM orders WHERE user_id = ? AND LOWER(status) NOT IN ('delivered','cancelled','rejected')", [$targetId]);
        $stats['reviews_written']  = (int)safeVal($pdo, "SELECT COUNT(*) FROM reviews WHERE reviewer_id = ?", [$targetId]);
    }

    // Bank details: always for the owner. For others only when they share an order with this
    // person (so a buyer can pay a supplier, or a supplier can refund a buyer).
    $bank = null;
    if (!empty($u['bank_account_number'])) {
        $canSee = $isOwn;
        if (!$canSee) {
            $canSee = (int)safeVal($pdo,
                "SELECT COUNT(*) FROM orders o INNER JOIN products p ON p.id = o.product_id
                 WHERE LOWER(o.status) NOT IN ('cancelled','rejected')
                   AND ((o.user_id = ? AND p.user_id = ?) OR (o.user_id = ? AND p.user_id = ?))",
                [$viewerId, $targetId, $targetId, $viewerId]) > 0;
        }
        if ($canSee) {
            $bank = [
                'bank_name'      => $u['bank_name'],
                'account_name'   => $u['bank_account_name'],
                'account_number' => $u['bank_account_number']
            ];
        }
    }

    echo json_encode([
        'success'  => true,
        'bank'     => $bank,
        'profile'  => $profile,
        'stats'    => $stats,
        'products' => $products,
        'reviews'  => $reviews
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log('get_profile error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load the profile.']);
}
exit;
