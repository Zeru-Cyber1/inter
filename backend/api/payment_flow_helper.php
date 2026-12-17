<?php
// Columns for the two-step payment flow (buyer -> cooperative for goods, buyer -> logistics for delivery).
function ensurePaymentColumns(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $have = array_column($pdo->query(
        "SELECT COLUMN_NAME AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'"
    )->fetchAll(PDO::FETCH_ASSOC), 'c');
    $add = [
        'delivery_fee'    => 'DECIMAL(12,2) NULL',            // quoted by the logistics provider when accepting
        'fee_status'      => "VARCHAR(20) NOT NULL DEFAULT 'Unpaid'",  // Unpaid | Paid
        'fee_paid_at'     => 'DATETIME NULL',
        'pay_receipt'     => 'VARCHAR(255) NULL',             // receipt file: buyer -> cooperative
        'pay_reference'   => 'VARCHAR(100) NULL',
        'pay_receipt_at'  => 'DATETIME NULL',
        'pay_reject_note' => 'VARCHAR(255) NULL',
        'fee_receipt'     => 'VARCHAR(255) NULL',             // receipt file: buyer -> logistics
        'fee_reference'   => 'VARCHAR(100) NULL',
        'fee_receipt_at'  => 'DATETIME NULL',
        'fee_reject_note' => 'VARCHAR(255) NULL',
        'fee_distance_km' => 'DECIMAL(8,1) NULL',             // delivery terms quoted by the provider
        'fee_vehicle'     => 'VARCHAR(40) NULL',
        'fee_eta'         => 'VARCHAR(80) NULL',
        'fee_terms'       => 'VARCHAR(500) NULL',
        'fee_agree'       => "VARCHAR(12) NOT NULL DEFAULT 'Proposed'", // Proposed | Agreed | Declined
        'fee_agree_note'  => 'VARCHAR(255) NULL',
    ];
    foreach ($add as $col => $def) {
        if (!in_array($col, $have, true)) $pdo->exec("ALTER TABLE orders ADD COLUMN $col $def");
    }
    $done = true;
}

// Validates the delivery terms a provider quotes. Returns [fee, km|null, vehicle, eta, terms] or a string error.
function parseDeliveryTerms(array $in)
{
    $fee = $in['delivery_fee'] ?? '';
    if (!is_numeric($fee) || (float)$fee <= 0 || (float)$fee > 10000000) return 'Enter your delivery fee (ETB).';
    $km = trim((string)($in['distance_km'] ?? ''));
    if ($km !== '' && (!is_numeric($km) || (float)$km < 0 || (float)$km > 5000)) return 'Distance must be between 0 and 5000 km.';
    $vehicle = trim((string)($in['vehicle'] ?? ''));
    if (!in_array($vehicle, ['Motorbike', 'Three-wheeler (Bajaj)', 'Pickup / small truck', 'Truck', 'Minibus / van', 'Other'], true)) return 'Choose a vehicle type.';
    $eta = mb_substr(trim((string)($in['eta'] ?? '')), 0, 80);
    $terms = mb_substr(trim((string)($in['terms'] ?? '')), 0, 500);
    return [(float)$fee, $km === '' ? null : (float)$km, $vehicle, $eta, $terms];
}
