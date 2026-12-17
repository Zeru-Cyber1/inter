<?php

require_once __DIR__ . '/session.php';

header('Content-Type: application/json; charset=utf-8');

require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);

    exit;
}


/* ==============================
   CHECK LOGIN
   ============================== */

if (empty($_SESSION['user_id'])) {

    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Please login first.'
    ]);

    exit;
}


$userId = (int) $_SESSION['user_id'];

// Role is read from the database, so a role changed by an admin applies at once.
$roleStmt = $pdo->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
$roleStmt->execute([$userId]);
$role = trim((string)$roleStmt->fetchColumn());


/* ==============================
   CHECK ROLE
   ============================== */

if (strcasecmp($role, 'Cooperative Admin') !== 0) {

    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'Your account is not registered as Cooperative Admin.'
    ]);

    exit;
}


/* ==============================
   GET FORM DATA
   ============================== */

$productName = trim($_POST['product_name'] ?? '');
$category = trim($_POST['category'] ?? '');

$quantity = $_POST['quantity'] ?? '';
$unit = trim($_POST['unit'] ?? '');

$grade = trim($_POST['quality_grade'] ?? '');

$price = $_POST['price'] ?? '';

$location = trim($_POST['location'] ?? '');

$harvestDate = trim($_POST['harvest_date'] ?? '');
$expiryDate = trim($_POST['expiry_date'] ?? '');

$description = trim($_POST['description'] ?? '');


/* ==============================
   REQUIRED FIELDS
   ============================== */

if (
    $productName === '' ||
    $category === '' ||
    $quantity === '' ||
    $unit === '' ||
    $grade === '' ||
    $price === '' ||
    $location === ''
) {

    echo json_encode([
        'success' => false,
        'message' => 'Please fill all required product fields.'
    ]);

    exit;
}


/* ==============================
   QUANTITY
   ============================== */

if (!is_numeric($quantity) || (float)$quantity <= 0) {

    echo json_encode([
        'success' => false,
        'message' => 'Quantity must be greater than 0.'
    ]);

    exit;
}


/* ==============================
   PRICE
   ============================== */

if (!is_numeric($price) || (float)$price < 0) {

    echo json_encode([
        'success' => false,
        'message' => 'Price must be a valid number.'
    ]);

    exit;
}


/* ==============================
   QUALITY GRADE
   ============================== */

$allowedGrades = ['A', 'B', 'C'];

if (!in_array($grade, $allowedGrades, true)) {

    echo json_encode([
        'success' => false,
        'message' => 'Invalid quality grade.'
    ]);

    exit;
}


/* ==============================
   DATE VALIDATION
   ============================== */

$harvest = null;
$expiry = null;

if ($harvestDate !== '') {

    $date = DateTime::createFromFormat('!Y-m-d', $harvestDate);

    if (!$date || $date->format('Y-m-d') !== $harvestDate) {

        echo json_encode([
            'success' => false,
            'message' => 'Invalid harvest date.'
        ]);

        exit;
    }

    $harvest = $harvestDate;
}


if ($expiryDate !== '') {

    $date = DateTime::createFromFormat('!Y-m-d', $expiryDate);

    if (!$date || $date->format('Y-m-d') !== $expiryDate) {

        echo json_encode([
            'success' => false,
            'message' => 'Invalid expiry date.'
        ]);

        exit;
    }

    $expiry = $expiryDate;
}


/* ==============================
   EXPIRY MUST NOT BE BEFORE HARVEST
   ============================== */

if ($harvest !== null && $expiry !== null) {

    if ($expiry < $harvest) {

        echo json_encode([
            'success' => false,
            'message' => 'Expiry date cannot be before harvest date.'
        ]);

        exit;
    }
}


/* ==============================
   OPTIONAL PRODUCT IMAGE
   ============================== */

$imageName = null;
$imagePath = null;

if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {

    $file = $_FILES['image'];
    $maxBytes = 3 * 1024 * 1024; // 3 MB

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        echo json_encode(['success' => false, 'message' => 'Image is too large. Maximum size is 3 MB.']);
        exit;
    }

    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        echo json_encode(['success' => false, 'message' => 'Image upload failed. Please try again.']);
        exit;
    }

    if ($file['size'] > $maxBytes) {
        echo json_encode(['success' => false, 'message' => 'Image is too large. Maximum size is 3 MB.']);
        exit;
    }

    // Check the real file content, not the name the browser sent.
    $info = @getimagesize($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if ($info === false || !isset($allowed[$info['mime']])) {
        echo json_encode(['success' => false, 'message' => 'Only JPG, PNG or WebP images are allowed.']);
        exit;
    }

    $uploadDir = __DIR__ . '/../uploads/products/';

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        error_log('add_product: cannot create upload folder ' . $uploadDir);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Server could not save the image.']);
        exit;
    }

    // Random name: never use the visitor's file name.
    $imageName = bin2hex(random_bytes(16)) . '.' . $allowed[$info['mime']];
    $imagePath = $uploadDir . $imageName;

    if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
        error_log('add_product: move_uploaded_file failed for ' . $imagePath);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Server could not save the image.']);
        exit;
    }
}


/* ==============================
   INSERT PRODUCT
   ============================== */

try {

    $sql = "
        INSERT INTO products
        (
            user_id,
            product_name,
            category,
            quantity,
            unit,
            quality_grade,
            price,
            location,
            harvest_date,
            expiry_date,
            description,
            image,
            status
        )
        VALUES
        (
            :user_id,
            :product_name,
            :category,
            :quantity,
            :unit,
            :quality_grade,
            :price,
            :location,
            :harvest_date,
            :expiry_date,
            :description,
            :image,
            :status
        )
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([

        ':user_id' => $userId,

        ':product_name' => $productName,

        ':category' => $category,

        ':quantity' => (float)$quantity,

        ':unit' => $unit,

        ':quality_grade' => $grade,

        ':price' => (float)$price,

        ':location' => $location,

        ':harvest_date' => $harvest,

        ':expiry_date' => $expiry,

        ':description' => $description,

        ':image' => $imageName,

        ':status' => 'Available'
    ]);


    $productId = $pdo->lastInsertId();


    echo json_encode([

        'success' => true,

        'message' => 'Product listed successfully!',

        'product_id' => (int)$productId

    ]);

    exit;


} catch (PDOException $e) {

    // Do not leave an orphan image behind if the product was not saved.
    if ($imagePath !== null && is_file($imagePath)) {
        @unlink($imagePath);
    }

    error_log('add_product error: ' . $e->getMessage());
    http_response_code(500);

    echo json_encode([

        'success' => false,

        'message' => 'Database error. Could not save the product.'

    ]);

    exit;
}
?>