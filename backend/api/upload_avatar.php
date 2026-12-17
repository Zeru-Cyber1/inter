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
$uploadDir = __DIR__ . '/../uploads/avatars/';

function out(bool $ok, string $msg, array $extra = []): void
{
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra));
    exit;
}

// Only ever delete files that match the exact name pattern we create.
function deleteAvatarFile(string $dir, ?string $name): void
{
    if ($name && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name) && is_file($dir . $name)) {
        @unlink($dir . $name);
    }
}

try {
    ensureProfileColumns($pdo);

    $cur = $pdo->prepare("SELECT avatar FROM users WHERE id = ? LIMIT 1");
    $cur->execute([$userId]);
    $oldAvatar = $cur->fetchColumn() ?: null;

    /* ---------- REMOVE PHOTO ---------- */
    if (($_POST['action'] ?? '') === 'remove') {
        $pdo->prepare("UPDATE users SET avatar = NULL WHERE id = ?")->execute([$userId]);
        deleteAvatarFile($uploadDir, $oldAvatar);
        out(true, 'Profile picture removed.', ['avatar_url' => null]);
    }

    /* ---------- UPLOAD PHOTO ---------- */
    if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] === UPLOAD_ERR_NO_FILE) {
        out(false, 'Please choose a picture first.');
    }

    $file = $_FILES['avatar'];
    $maxBytes = 2 * 1024 * 1024; // 2 MB

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        out(false, 'Picture is too large. Maximum size is 2 MB.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        out(false, 'Upload failed. Please try again.');
    }
    if ($file['size'] > $maxBytes) {
        out(false, 'Picture is too large. Maximum size is 2 MB.');
    }

    // Check the real file content, not the name the browser sent.
    $info = @getimagesize($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if ($info === false || !isset($allowed[$info['mime']])) {
        out(false, 'Only JPG, PNG or WebP pictures are allowed.');
    }

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        error_log('upload_avatar: cannot create ' . $uploadDir);
        http_response_code(500);
        out(false, 'Server could not save the picture.');
    }

    $newName = bin2hex(random_bytes(16)) . '.' . $allowed[$info['mime']];
    $newPath = $uploadDir . $newName;

    if (!move_uploaded_file($file['tmp_name'], $newPath)) {
        error_log('upload_avatar: move failed for ' . $newPath);
        http_response_code(500);
        out(false, 'Server could not save the picture.');
    }

    try {
        $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?")->execute([$newName, $userId]);
    } catch (PDOException $e) {
        @unlink($newPath); // do not leave an orphan file
        throw $e;
    }

    deleteAvatarFile($uploadDir, $oldAvatar); // replace the old picture

    out(true, 'Profile picture updated!', [
        'avatar_url' => 'uploads/avatars/' . rawurlencode($newName)
    ]);

} catch (PDOException $e) {
    error_log('upload_avatar error: ' . $e->getMessage());
    http_response_code(500);
    out(false, 'Could not save the profile picture.');
}
