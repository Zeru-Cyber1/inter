<?php
// Minimal TOTP (RFC 6238, 30 s, 6 digits, SHA-1) – works with Google Authenticator, Microsoft Authenticator, Authy.
function totpBase32Encode(string $bin): string {
    $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; $out = '';
    foreach (str_split($bin) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    foreach (str_split($bits, 5) as $chunk) $out .= $a[bindec(str_pad($chunk, 5, '0'))];
    return $out;
}
function totpBase32Decode(string $s): string {
    $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = '';
    foreach (str_split(strtoupper(preg_replace('/[^A-Z2-7]/i', '', $s))) as $c) { $p = strpos($a, $c); if ($p !== false) $bits .= str_pad(decbin($p), 5, '0', STR_PAD_LEFT); }
    $out = ''; foreach (str_split($bits, 8) as $b) if (strlen($b) === 8) $out .= chr(bindec($b));
    return $out;
}
function totpNewSecret(): string { return totpBase32Encode(random_bytes(20)); }
function totpCode(string $secret, int $slice): string {
    $h = hash_hmac('sha1', pack('N*', 0, $slice), totpBase32Decode($secret), true);
    $o = ord($h[19]) & 15;
    $n = ((ord($h[$o]) & 0x7f) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
    return str_pad((string)($n % 1000000), 6, '0', STR_PAD_LEFT);
}
function totpVerify(string $secret, string $code): bool {
    $code = preg_replace('/\D/', '', $code); if (strlen($code) !== 6) return false;
    $t = (int)floor(time() / 30);
    for ($i = -1; $i <= 1; $i++) if (hash_equals(totpCode($secret, $t + $i), $code)) return true;
    return false;
}
function totpEnsureColumns(PDO $pdo): void {
    try { if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'totp_enabled'")->fetch()) $pdo->exec("ALTER TABLE users ADD COLUMN totp_secret VARCHAR(64) NULL, ADD COLUMN totp_enabled TINYINT(1) NOT NULL DEFAULT 0, ADD COLUMN totp_recovery TEXT NULL"); } catch (PDOException $e) {}
}
// Returns true when $code is a valid TOTP code or an unused recovery code (which is then used up).
function totpCheckLogin(PDO $pdo, array $user, string $code): bool {
    if (totpVerify((string)$user['totp_secret'], $code)) return true;
    $list = json_decode((string)($user['totp_recovery'] ?? '[]'), true) ?: [];
    $h = hash('sha256', strtoupper(preg_replace('/[^A-Z0-9]/i', '', $code)));
    foreach ($list as $i => $x) if (hash_equals($x, $h)) { unset($list[$i]); $pdo->prepare("UPDATE users SET totp_recovery = ? WHERE id = ?")->execute([json_encode(array_values($list)), (int)$user['id']]); return true; }
    return false;
}
