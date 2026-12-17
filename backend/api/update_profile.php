<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/profile_helper.php';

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

$userId = (int)$_SESSION['user_id'];

$name         = trim($_POST['name'] ?? '');
$organization = trim($_POST['organization'] ?? '');
$phone        = trim($_POST['phone'] ?? '');
$location     = trim($_POST['location'] ?? '');
$bio          = trim($_POST['bio'] ?? '');

function fail(string $msg): void
{
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

if ($name === '' || $organization === '' || $phone === '') {
    fail('Name, organization and phone are required.');
}
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    fail('Name must be between 2 and 100 characters.');
}
if (mb_strlen($organization) < 2 || mb_strlen($organization) > 150) {
    fail('Organization must be between 2 and 150 characters.');
}

$digits = preg_replace('/\D+/', '', $phone);
if (!preg_match('/^\+?[0-9 ()\-]{7,30}$/', $phone) || strlen($digits) < 7 || strlen($digits) > 15) {
    fail('Please enter a valid phone number.');
}
if (mb_strlen($location) > 150) {
    fail('Location must be 150 characters or fewer.');
}
if (mb_strlen($bio) > 500) {
    fail('About text must be 500 characters or fewer.');
}

try {
    ensureProfileColumns($pdo);

    $dup = $pdo->prepare("SELECT id FROM users WHERE phone = ? AND id <> ? LIMIT 1");
    $dup->execute([$phone, $userId]);
    if ($dup->fetch()) {
        fail('This phone number is already used by another account.');
    }

    $stmt = $pdo->prepare(
        "UPDATE users
         SET name = ?, organization = ?, phone = ?, location = ?, bio = ?
         WHERE id = ?"
    );
    $stmt->execute([
        $name,
        $organization,
        $phone,
        $location !== '' ? $location : null,
        $bio !== '' ? $bio : null,
        $userId
    ]);

    $_SESSION['name'] = $name;

    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully!',
        'name'    => $name
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log('update_profile error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not update the profile.']);
}
exit;
