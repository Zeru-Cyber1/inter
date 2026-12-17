<?php
// Adds the profile columns to `users` the first time they are needed,
// so no manual SQL step is required (database/profile_update.sql does the same).
function ensureProfileColumns(PDO $pdo): void
{
    $stmt = $pdo->query(
        "SELECT COLUMN_NAME AS c FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'"
    );
    $have = array_column($stmt->fetchAll(), 'c');

    if (!in_array('location', $have, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN location VARCHAR(150) NULL AFTER organization");
    }
    if (!in_array('bio', $have, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN bio TEXT NULL");
    }
    if (!in_array('avatar', $have, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL");
    }
    if (!in_array('bank_name', $have, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN bank_name VARCHAR(80) NULL");
    }
    if (!in_array('bank_account_name', $have, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN bank_account_name VARCHAR(100) NULL");
    }
    if (!in_array('bank_account_number', $have, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN bank_account_number VARCHAR(30) NULL");
    }
}
