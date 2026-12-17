<?php

require_once __DIR__ . '/session.php';

header('Content-Type: application/json; charset=utf-8');

/*
|--------------------------------------------------------------------------
| Database connection
|--------------------------------------------------------------------------
| db.php lives in the same folder (api/).
*/
require_once __DIR__ . '/db.php';


/*
|--------------------------------------------------------------------------
| Login check
|--------------------------------------------------------------------------
*/
if (empty($_SESSION['user_id'])) {

    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Please login first.'
    ]);

    exit;
}


try {

    /*
    |--------------------------------------------------------------------------
    | Basic statistics
    |--------------------------------------------------------------------------
    */

    $ordersTotal = (int)$pdo
        ->query("SELECT COUNT(*) FROM orders")
        ->fetchColumn();


    $ordersMonth = (int)$pdo
        ->query("
            SELECT COUNT(*)
            FROM orders
            WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
        ")
        ->fetchColumn();


    $buyers = (int)$pdo
        ->query("
            SELECT COUNT(*)
            FROM users
            WHERE role IN ('Hotel Manager', 'Wholesaler')
        ")
        ->fetchColumn();


    $products = (int)$pdo
        ->query("SELECT COUNT(*) FROM products")
        ->fetchColumn();


    $delivered = (int)$pdo
        ->query("
            SELECT COUNT(*)
            FROM orders
            WHERE LOWER(status) = 'delivered'
        ")
        ->fetchColumn();


    $cancelled = (int)$pdo
        ->query("
            SELECT COUNT(*)
            FROM orders
            WHERE LOWER(status) = 'cancelled'
        ")
        ->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | Delivered revenue
    |--------------------------------------------------------------------------
    */

    $revenue = (float)$pdo
        ->query("
            SELECT COALESCE(SUM(total_price), 0)
            FROM orders
            WHERE LOWER(status) = 'delivered'
        ")
        ->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | Reviews / Rating
    |--------------------------------------------------------------------------
    */

    $avgRating = 0.0;
    $reviewCount = 0;
    $ratingDist = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];

    try {

        $avgRating = (float)$pdo
            ->query("
                SELECT COALESCE(AVG(rating), 0)
                FROM reviews
            ")
            ->fetchColumn();


        $reviewCount = (int)$pdo
            ->query("
                SELECT COUNT(*)
                FROM reviews
            ")
            ->fetchColumn();

        foreach ($pdo->query("SELECT ROUND(rating) AS r, COUNT(*) AS c FROM reviews GROUP BY ROUND(rating)")->fetchAll(PDO::FETCH_ASSOC) as $rr) {
            $k = (int)$rr['r'];
            if ($k >= 1 && $k <= 5) $ratingDist[$k] = (int)$rr['c'];
        }

    } catch (Throwable $e) {

        // Reviews table may not exist yet.
        $avgRating = 0.0;
        $reviewCount = 0;
    }


    /*
    |--------------------------------------------------------------------------
    | Top Products
    |--------------------------------------------------------------------------
    |
    | IMPORTANT:
    | orders table contains product_id, not product_name.
    | Therefore we JOIN products table.
    |
    */

    // orders has no product_name column, so join to products for the name.
    $stmt = $pdo->query("SELECT o.product_id, COALESCE(MAX(p.product_name), 'Removed product') AS product_name, SUM(o.quantity) AS qty, SUM(o.total_price) AS revenue FROM orders o LEFT JOIN products p ON p.id = o.product_id WHERE LOWER(o.status)='delivered' GROUP BY o.product_id ORDER BY revenue DESC LIMIT 5");
    $topProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $statusRows = $pdo
        ->query("
            SELECT
                status,
                COUNT(*) AS total

            FROM orders

            GROUP BY status

            ORDER BY total DESC
        ")
        ->fetchAll(PDO::FETCH_ASSOC);


    /*
    |--------------------------------------------------------------------------
    | Send response
    |--------------------------------------------------------------------------
    */

    echo json_encode([

        'success' => true,

        'summary' => [

            'orders_total' => $ordersTotal,

            'orders_month' => $ordersMonth,

            'buyers' => $buyers,

            'products' => $products,

            'delivered' => $delivered,

            'cancelled' => $cancelled,

            'revenue' => $revenue,

            'avg_rating' => $avgRating,

            'review_count' => $reviewCount,
            'rating_dist' => $ratingDist
        ],

        'top_products' => $topProducts,

        'statuses' => $statusRows

    ]);

} catch (PDOException $e) {

    error_log('get_analytics error: ' . $e->getMessage());
    http_response_code(500);

    echo json_encode([

        'success' => false,

        'message' => 'Could not load analytics. Check your database tables.'

    ]);

}

?>