<?php
declare(strict_types=1);
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please sign in again.']);
    exit;
}

require_once __DIR__ . '/db.php';

try {
    $viewerId = (int) $_SESSION['user_id'];
    $targetId = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
    if (!$targetId || $targetId < 1 || $targetId === $viewerId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'A valid contact user ID is required.']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT last_seen_at FROM user_presence WHERE user_id = :user_id LIMIT 1');
    $stmt->execute(['user_id' => $targetId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode(['success' => true, 'online' => false, 'last_seen_at' => null]);
        exit;
    }

    $lastSeen = $row['last_seen_at'];
    $lastSeenTs = strtotime($lastSeen);
    $online = $lastSeenTs !== false && (time() - $lastSeenTs) <= 45;
    echo json_encode([
        'success' => true,
        'online' => $online,
        'last_seen_at' => $lastSeen
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not read presence.']);
}
