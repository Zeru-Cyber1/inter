<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

/*
|--------------------------------------------------------------------------
| Database connection
|--------------------------------------------------------------------------
| get_analytics.php is inside the js folder,
| so we go one folder back and enter api.
*/
require_once __DIR__ . '/../api/db.php';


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

    $topProducts = [];

    $stmt = $pdo->query("
        SELECT
            o.product_id,
            p.product_name,
            SUM(o.quantity) AS qty,
            SUM(o.total_price) AS revenue

        FROM orders o

        LEFT JOIN products p
            ON p.id = o.product_id

        WHERE LOWER(o.status) = 'delivered'

        GROUP BY
            o.product_id,
            p.product_name

        ORDER BY revenue DESC

        LIMIT 5
    ");

    $topProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);


    /*
    |--------------------------------------------------------------------------
    | Order Status Summary
    |--------------------------------------------------------------------------
    */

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

            'review_count' => $reviewCount
        ],

        'top_products' => $topProducts,

        'statuses' => $statusRows

    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([

        'success' => false,

        'message' => 'Could not load analytics: ' . $e->getMessage()

    ]);

}

?>