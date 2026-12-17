<?php
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Please login first.']); exit; }
$userId=(int)$_SESSION['user_id'];
$role=trim($_SESSION['role']??'');
$key=strtolower($role);

try {
    $reviewsSql = "SELECT r.id,r.order_id,r.product_id,r.rating,r.review_text,r.created_at,
                          p.product_name,u.name AS reviewer_name
                   FROM reviews r
                   INNER JOIN products p ON p.id=r.product_id
                   LEFT JOIN users u ON u.id=r.reviewer_id";

    if ($key === 'cooperative admin') {
        $stmt=$pdo->prepare($reviewsSql." WHERE r.supplier_id=? ORDER BY r.created_at DESC");
        $stmt->execute([$userId]);
        $eligible=[];
    } elseif (in_array($key,['hotel manager','wholesaler'],true)) {
        $stmt=$pdo->prepare($reviewsSql." WHERE r.reviewer_id=? ORDER BY r.created_at DESC");
        $stmt->execute([$userId]);
        $eligibleStmt=$pdo->prepare("SELECT o.id,o.product_id,o.quantity,o.delivery_date,p.product_name,p.unit,
                                            s.name AS supplier_name
                                     FROM orders o
                                     INNER JOIN products p ON p.id=o.product_id
                                     LEFT JOIN users s ON s.id=p.user_id
                                     WHERE o.user_id=? AND LOWER(o.status)='delivered'
                                       AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.order_id=o.id AND r.reviewer_id=?)
                                     ORDER BY o.created_at DESC");
        $eligibleStmt->execute([$userId,$userId]);
        $eligible=$eligibleStmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($key === 'system admin') {
        $stmt=$pdo->query($reviewsSql." ORDER BY r.created_at DESC");
        $eligible=[];
    } else { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Your account role cannot access reviews.']); exit; }

    echo json_encode(['success'=>true,'role'=>$role,'reviews'=>$stmt->fetchAll(PDO::FETCH_ASSOC),'eligible'=>$eligible]);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Could not load reviews. Make sure the reviews table exists.']);
}
exit;
?>
