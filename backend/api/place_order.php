<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
require_once 'notification_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$role = strtolower(trim($_SESSION['role'] ?? ''));
if (!in_array($role, ['hotel manager', 'wholesaler'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Only Hotel Managers and Wholesalers can place orders.']);
    exit;
}

$productId       = (int)($_POST['product_id'] ?? 0);
$quantity        = $_POST['quantity'] ?? '';
$deliveryDate    = trim($_POST['delivery_date'] ?? '');
$deliveryAddress = trim($_POST['delivery_address'] ?? '');
$paymentMethod   = trim($_POST['payment_method'] ?? '');
$instructions    = trim($_POST['special_instructions'] ?? '');

if ($productId <= 0 || $quantity === '' || $deliveryDate === '' || $deliveryAddress === '' || $paymentMethod === '') {
    echo json_encode(['success' => false, 'message' => 'Please fill all required order fields.']);
    exit;
}

if (!is_numeric($quantity) || (float)$quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Order quantity must be greater than 0.']);
    exit;
}

$quantity = (float)$quantity;
$allowedPayments = ['Mobile Money', 'Bank Transfer', 'Cash on Delivery', 'Chapa (Telebirr / CBE Birr / Card)'];
if (!in_array($paymentMethod, $allowedPayments, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid payment method.']);
    exit;
}

$dateObj = DateTime::createFromFormat('Y-m-d', $deliveryDate);
if (!$dateObj || $dateObj->format('Y-m-d') !== $deliveryDate) {
    echo json_encode(['success' => false, 'message' => 'Invalid delivery date.']);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'SELECT id, user_id, product_name, quantity, unit, price, status
         FROM products
         WHERE id = ?
         FOR UPDATE'
    );
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Product not found.']);
        exit;
    }

    // A cooperative (or anyone) cannot order the product they listed themselves.
    if ((int)$product['user_id'] === (int)$_SESSION['user_id']) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'You cannot order a product that you listed yourself.']);
        exit;
    }

    if (strtolower(trim($product['status'])) !== 'available') {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'This product is not currently available.']);
        exit;
    }

    $available = (float)$product['quantity'];
    if ($quantity > $available) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Not enough stock available. Only ' . $available . ' ' . $product['unit'] . ' remains.'
        ]);
        exit;
    }

    $unitPrice = (float)$product['price'];
    $totalPrice = round($quantity * $unitPrice, 2);
    $newQuantity = $available - $quantity;
    $newStatus = $newQuantity <= 0 ? 'Out of Stock' : 'Available';

    $insert = $pdo->prepare(
        'INSERT INTO orders
        (user_id, product_id, quantity, unit_price, total_price, delivery_date, delivery_address, payment_method, special_instructions, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insert->execute([
        (int)$_SESSION['user_id'],
        $productId,
        $quantity,
        $unitPrice,
        $totalPrice,
        $deliveryDate,
        $deliveryAddress,
        $paymentMethod,
        $instructions,
        'Pending'
    ]);

    $update = $pdo->prepare('UPDATE products SET quantity = ?, status = ? WHERE id = ?');
    $update->execute([$newQuantity, $newStatus, $productId]);

    $orderId = (int)$pdo->lastInsertId();

    // 9.13.5 — notify the cooperative that owns the product.
    createNotification(
        $pdo,
        (int)$product['user_id'],
        'New Order Received',
        'A new order (#ORD-' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT) . ') was placed for ' . $product['product_name'] . '.',
        'order'
    );

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully!',
        'order_id' => $orderId,
        'total_price' => $totalPrice,
        'remaining_quantity' => $newQuantity
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Could not place order. Make sure the orders table exists.'
    ]);
}
exit;
?>
