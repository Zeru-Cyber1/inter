<?php
// Update a product. Only the cooperative that owns the product may do this (a System Admin cannot edit product details).
// POST (multipart): product_id + any of: status, quantity, unit, quality_grade, price,
//                   location, description, image (file), remove_image=1
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

function fail($msg, $code = 200) { http_response_code($code); echo json_encode(['success' => false, 'message' => $msg]); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Invalid request method.', 405);
if (empty($_SESSION['user_id'])) fail('Please login first.', 401);

$userId = (int)$_SESSION['user_id'];
$rs = $pdo->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
$rs->execute([$userId]);
$role = trim((string)$rs->fetchColumn());
$isAdmin = false;   // System Admin manages the platform, not the cooperatives' product details

$productId = (int)($_POST['product_id'] ?? 0);
if ($productId <= 0) fail('Product not specified.');

$ps = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$ps->execute([$productId]);
$cur = $ps->fetch(PDO::FETCH_ASSOC);
if (!$cur) fail('Product not found.', 404);
if ((int)$cur['user_id'] !== $userId && !$isAdmin) fail('Only the cooperative that owns this product can change it.', 403);

$set = [];
$args = [];

// ---- quantity / unit
$qty = (float)$cur['quantity'];
if (isset($_POST['quantity']) && $_POST['quantity'] !== '') {
    if (!is_numeric($_POST['quantity']) || (float)$_POST['quantity'] < 0) fail('Quantity must be 0 or more.');
    $qty = (float)$_POST['quantity'];
    $set[] = 'quantity = ?'; $args[] = $qty;
}
if (isset($_POST['unit']) && trim($_POST['unit']) !== '') {
    $unit = trim($_POST['unit']);
    if (!in_array(strtolower($unit), ['kg', 'ton', 'litre', 'piece'], true)) fail('Invalid unit.');
    $set[] = 'unit = ?'; $args[] = $unit;
}
// ---- grade
if (isset($_POST['quality_grade']) && trim($_POST['quality_grade']) !== '') {
    $g = trim($_POST['quality_grade']);
    if (!in_array($g, ['A', 'B', 'C'], true)) fail('Invalid quality grade.');
    $set[] = 'quality_grade = ?'; $args[] = $g;
}
// ---- price
if (isset($_POST['price']) && $_POST['price'] !== '') {
    if (!is_numeric($_POST['price']) || (float)$_POST['price'] < 0) fail('Price must be a valid number.');
    $set[] = 'price = ?'; $args[] = (float)$_POST['price'];
}
if (isset($_POST['location']) && trim($_POST['location']) !== '') {
    $set[] = 'location = ?'; $args[] = mb_substr(trim($_POST['location']), 0, 150);
}
if (isset($_POST['description'])) {
    $set[] = 'description = ?'; $args[] = trim($_POST['description']);
}

// ---- status: Available | Out of Stock (shown as "Sold out") | Unavailable (paused)
$status = $cur['status'];
if (isset($_POST['status']) && trim($_POST['status']) !== '') {
    $map = ['available' => 'Available', 'out of stock' => 'Out of Stock', 'sold out' => 'Out of Stock', 'unavailable' => 'Unavailable'];
    $k = strtolower(trim($_POST['status']));
    if (!isset($map[$k])) fail('Invalid status.');
    $status = $map[$k];
}
if ($status === 'Available' && $qty <= 0) {
    // Nothing left in stock cannot be "Available".
    if (isset($_POST['status']) && strtolower(trim($_POST['status'])) === 'available' && !isset($_POST['quantity'])) {
        fail('Quantity is 0. Add stock first, or mark the product as Sold out.');
    }
    $status = 'Out of Stock';
}
if ($status === 'Out of Stock' && $qty > 0 && !isset($_POST['status'])) {
    $status = 'Available'; // stock was added again
}
if ($status !== $cur['status']) { $set[] = 'status = ?'; $args[] = $status; }

// ---- picture
$newImage = null; $newPath = null; $dropOld = false;
$uploadDir = __DIR__ . '/../uploads/products/';
if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
    $f = $_FILES['image'];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > 3 * 1024 * 1024) fail('Image is too large. Maximum size is 3 MB.');
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) fail('Image upload failed. Please try again.');
    $info = @getimagesize($f['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if ($info === false || !isset($allowed[$info['mime']])) fail('Only JPG, PNG or WebP images are allowed.');
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) fail('Server could not save the image.', 500);
    $newImage = bin2hex(random_bytes(16)) . '.' . $allowed[$info['mime']];
    $newPath = $uploadDir . $newImage;
    if (!move_uploaded_file($f['tmp_name'], $newPath)) fail('Server could not save the image.', 500);
    $set[] = 'image = ?'; $args[] = $newImage; $dropOld = true;
} elseif (!empty($_POST['remove_image'])) {
    $set[] = 'image = NULL'; $dropOld = true;
}

if (!$set) fail('Nothing to update.');

try {
    $args[] = $productId;
    $pdo->prepare('UPDATE products SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($args);
} catch (PDOException $e) {
    if ($newPath && is_file($newPath)) @unlink($newPath);
    error_log('update_product error: ' . $e->getMessage());
    fail('Database error. Could not update the product.', 500);
}

// Remove the replaced picture only after the database was updated.
if ($dropOld && !empty($cur['image'])) {
    $old = realpath($uploadDir . basename($cur['image']));
    $root = realpath($uploadDir);
    if ($old && $root && strpos($old, $root) === 0 && is_file($old)) @unlink($old);
}

echo json_encode(['success' => true, 'message' => 'Product updated.', 'status' => $status, 'quantity' => $qty]);
