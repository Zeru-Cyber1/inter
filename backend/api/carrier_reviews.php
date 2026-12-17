<?php
// Ratings for logistics providers.
//   GET                      -> carrier: my average + my reviews | buyer: orders I can still rate + my ratings | admin: all
//   POST action=submit       -> buyer rates the provider of a delivered order (1-5 stars, optional comment)
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
require_once 'delivery_helper.php';
require_once 'notification_helper.php';

function out($ok, $msg = '', $extra = [], $code = 200) { http_response_code($code); echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra)); exit; }
if (empty($_SESSION['user_id'])) out(false, 'Please login first.', [], 401);
$userId = (int)$_SESSION['user_id'];
$role = strtolower(trim($_SESSION['role'] ?? ''));

try {
    ensureDeliveryColumns($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (($_POST['action'] ?? '') !== 'submit') out(false, 'Unknown action.');
        if (!in_array($role, ['hotel manager', 'wholesaler'], true)) out(false, 'Only buyers can rate a logistics provider.', [], 403);
        $orderId = (int)($_POST['order_id'] ?? 0);
        $rating = (int)($_POST['rating'] ?? 0);
        $text = trim($_POST['review_text'] ?? '');
        if ($orderId <= 0 || $rating < 1 || $rating > 5) out(false, 'Please choose 1 to 5 stars.');
        if (mb_strlen($text) > 1000) out(false, 'Comment is too long (max 1000 characters).');

        $s = $pdo->prepare('SELECT id, status, carrier_id FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
        $s->execute([$orderId, $userId]);
        $o = $s->fetch(PDO::FETCH_ASSOC);
        if (!$o) out(false, 'Order not found.', [], 404);
        if (strtolower(trim($o['status'])) !== 'delivered') out(false, 'You can rate the provider after the order is delivered.');
        if (empty($o['carrier_id'])) out(false, 'This order had no logistics provider.');
        $c = $pdo->prepare('SELECT id FROM carrier_reviews WHERE order_id = ? AND reviewer_id = ? LIMIT 1');
        $c->execute([$orderId, $userId]);
        if ($c->fetch()) out(false, 'You have already rated this delivery.');

        $pdo->prepare('INSERT INTO carrier_reviews (order_id, carrier_id, reviewer_id, rating, review_text) VALUES (?,?,?,?,?)')
            ->execute([$orderId, (int)$o['carrier_id'], $userId, $rating, $text]);
        createNotification($pdo, (int)$o['carrier_id'], 'New rating', orderRef($orderId) . ': you received ' . $rating . ' ★.', 'review');
        out(true, 'Thank you! Your rating was saved.');
    }

    $sel = "SELECT r.id, r.order_id, r.carrier_id, r.rating, r.review_text, r.created_at, u.name AS reviewer_name, c.name AS carrier_name
            FROM carrier_reviews r LEFT JOIN users u ON u.id = r.reviewer_id LEFT JOIN users c ON c.id = r.carrier_id";
    if ($role === 'logistics') {
        $st = $pdo->prepare($sel . ' WHERE r.carrier_id = ? ORDER BY r.created_at DESC LIMIT 50');
        $st->execute([$userId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $sum = 0; foreach ($rows as $r) $sum += (int)$r['rating'];
        $a = $pdo->prepare('SELECT ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS cnt FROM carrier_reviews WHERE carrier_id = ?');
        $a->execute([$userId]);
        $agg = $a->fetch(PDO::FETCH_ASSOC);
        out(true, 'OK', ['avg_rating' => $agg['avg_rating'] !== null ? (float)$agg['avg_rating'] : null, 'review_count' => (int)$agg['cnt'], 'reviews' => $rows]);
    }
    if (in_array($role, ['hotel manager', 'wholesaler'], true)) {
        $st = $pdo->prepare($sel . ' WHERE r.reviewer_id = ? ORDER BY r.created_at DESC LIMIT 50');
        $st->execute([$userId]);
        out(true, 'OK', ['reviews' => $st->fetchAll(PDO::FETCH_ASSOC)]);
    }
    if ($role === 'system admin') {
        out(true, 'OK', ['reviews' => $pdo->query($sel . ' ORDER BY r.created_at DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC)]);
    }
    out(false, 'Not allowed.', [], 403);
} catch (PDOException $e) {
    error_log('carrier_reviews error: ' . $e->getMessage());
    out(false, 'Could not process the rating.', [], 500);
}
