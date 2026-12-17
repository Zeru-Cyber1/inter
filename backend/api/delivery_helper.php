<?php
// Columns the delivery / logistics-provider features need. Created automatically the first time they are used.
function ensureDeliveryColumns(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $have = array_column($pdo->query(
        "SELECT COLUMN_NAME AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'"
    )->fetchAll(PDO::FETCH_ASSOC), 'c');

    $add = [
        'received_at'         => 'DATETIME NULL',      // buyer confirmed the goods arrived
        'video_token'         => 'VARCHAR(32) NULL',   // private key of the order's video room
        'carrier_id'          => 'INT NULL',           // the logistics provider (users.id, role Logistics)
        'carrier_accepted_at' => 'DATETIME NULL',      // when the provider accepted the job
        'dispatched_at'       => 'DATETIME NULL',      // when the cooperative asked for delivery
    ];
    foreach ($add as $col => $def) {
        if (!in_array($col, $have, true)) $pdo->exec("ALTER TABLE orders ADD COLUMN $col $def");
    }
    if (!in_array('carrier_id', $have, true)) {
        try { $pdo->exec("ALTER TABLE orders ADD INDEX idx_orders_carrier (carrier_id)"); } catch (PDOException $e) { /* index already there */ }
    }
    // Ratings that buyers give to the logistics provider after a delivery (one per order).
    $pdo->exec("CREATE TABLE IF NOT EXISTS carrier_reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        carrier_id INT NOT NULL,
        reviewer_id INT NOT NULL,
        rating TINYINT NOT NULL,
        review_text TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_carrier_review_order (order_id, reviewer_id),
        INDEX idx_carrier_reviews_carrier (carrier_id)
    )");
    $done = true;
}

function orderRef(int $id): string
{
    return '#ORD-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
}
