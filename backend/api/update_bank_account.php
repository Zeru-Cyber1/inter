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

function out(bool $ok, string $msg, array $extra = []): void
{
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    ensureProfileColumns($pdo);

    /* ---------- REMOVE ---------- */
    if (($_POST['action'] ?? '') === 'remove') {
        $pdo->prepare("UPDATE users SET bank_name = NULL, bank_account_name = NULL, bank_account_number = NULL WHERE id = ?")
            ->execute([$userId]);
        out(true, 'Bank account removed.', ['bank' => null]);
    }

    /* ---------- SAVE ---------- */
    $bankName   = trim($_POST['bank_name'] ?? '');
    $holder     = trim($_POST['account_name'] ?? '');
    $number     = preg_replace('/[\s\-]+/', '', trim($_POST['account_number'] ?? ''));

    if ($bankName === '' || $holder === '' || $number === '') {
        out(false, 'Bank, account holder name and account number are all required.');
    }
    if (mb_strlen($bankName) > 80) out(false, 'Bank name is too long.');
    if (mb_strlen($holder) < 2 || mb_strlen($holder) > 100) out(false, 'Account holder name must be 2 to 100 characters.');
    if (!preg_match('/^\d{6,20}$/', $number)) out(false, 'Account number must be 6 to 20 digits.');

    $pdo->prepare("UPDATE users SET bank_name = ?, bank_account_name = ?, bank_account_number = ? WHERE id = ?")
        ->execute([$bankName, $holder, $number, $userId]);

    out(true, 'Bank account saved.', [
        'bank' => ['bank_name' => $bankName, 'account_name' => $holder, 'account_number' => $number]
    ]);

} catch (PDOException $e) {
    error_log('update_bank_account error: ' . $e->getMessage());
    http_response_code(500);
    out(false, 'Could not save the bank account.');
}
