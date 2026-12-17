<?php
// Profile picture (and name) of one user, for the chat "seen" marker.
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['success' => false]); exit; }
$id = (int)($_GET['id'] ?? 0);
try {
    $s = $pdo->prepare('SELECT name, avatar FROM users WHERE id = ? LIMIT 1'); $s->execute([$id]); $u = $s->fetch(PDO::FETCH_ASSOC);
    echo json_encode(['success' => (bool)$u, 'name' => $u['name'] ?? '', 'avatar_url' => !empty($u['avatar']) ? 'uploads/avatars/' . rawurlencode($u['avatar']) : null]);
} catch (PDOException $e) { echo json_encode(['success' => false]); }
