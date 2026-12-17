<?php
require_once __DIR__ . '/defaults.php';
require_once __DIR__ . '/mailer.php';

// Creates the pieces the reset + admin features need (first call only).
function ensureAuthSchema(PDO $pdo): void
{
    static $done = false;
    if ($done) return;

    $stmt = $pdo->query(
        "SELECT COLUMN_NAME AS c FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'"
    );
    $have = array_column($stmt->fetchAll(), 'c');

    if (!in_array('status', $have, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Active'");
    }

    if (!in_array('email_verified_at', $have, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN email_verified_at DATETIME NULL");
        // Accounts that exist now were created before verification existed: count them as verified.
        $pdo->exec("UPDATE users SET email_verified_at = NOW() WHERE email_verified_at IS NULL");
    }

    // Phone numbers are NOT trusted automatically: nobody has proved them yet.
    if (!in_array('phone_verified_at', $have, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN phone_verified_at DATETIME NULL");
    }
    if (!in_array('phone_verified_number', $have, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN phone_verified_number VARCHAR(20) NULL");
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_token_hash (token_hash),
            INDEX idx_user (user_id)
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS audit_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            actor_id INT NULL,
            actor_name VARCHAR(100) NULL,
            action VARCHAR(50) NOT NULL,
            target_id INT NULL,
            target_name VARCHAR(100) NULL,
            details VARCHAR(500) NULL,
            ip VARCHAR(45) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_audit_created (created_at),
            INDEX idx_audit_action (action),
            INDEX idx_audit_actor (actor_id)
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            identifier VARCHAR(190) NOT NULL,
            ip VARCHAR(45) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_la_ident (identifier, created_at),
            INDEX idx_la_ip (ip, created_at)
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS user_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            sid_hash CHAR(64) NOT NULL,
            ip VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_sid_hash (sid_hash),
            INDEX idx_us_user (user_id)
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS email_verifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            email VARCHAR(190) NOT NULL,
            token_hash CHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ev_token (token_hash),
            INDEX idx_ev_user (user_id, created_at)
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS phone_verifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            phone VARCHAR(20) NOT NULL,
            salt CHAR(32) NOT NULL,
            code_hash CHAR(64) NOT NULL,
            attempts TINYINT NOT NULL DEFAULT 0,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            ip VARCHAR(45) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_pv_user (user_id, created_at),
            INDEX idx_pv_phone (phone, created_at),
            INDEX idx_pv_ip (ip, created_at)
        )"
    );

    $done = true;
}

// Same rule as the registration form: 8+ characters with letters and numbers.
function passwordIsStrong(string $p): bool
{
    return strlen($p) >= 8 && preg_match('/[A-Za-z]/', $p) && preg_match('/\d/', $p);
}

// Returns the raw token (only its SHA-256 hash is stored in the database).
function createResetToken(PDO $pdo, int $userId, int $minutes = RESET_LINK_MINUTES): string
{
    $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")
        ->execute([$userId]);

    $token = bin2hex(random_bytes(32));
    $pdo->prepare(
        "INSERT INTO password_resets (user_id, token_hash, expires_at)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL " . (int)$minutes . " MINUTE))"
    )->execute([$userId, hash('sha256', $token)]);

    return $token;
}

function appBaseUrl(): string
{
    if (APP_URL !== '') return rtrim(APP_URL, '/');

    // Only trust the Host header on localhost; on a real server APP_URL must be set.
    if (RESET_DEV_MODE || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $base = preg_replace('#(?:/backend)?/api$#', '', $scriptDir);
        $base = rtrim((string)$base, '/');
        return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $base;
    }
    return '';
}

function buildResetLink(string $token): string
{
    $base = appBaseUrl();
    return $base === '' ? '' : $base . '/index.html?reset=' . $token;
}

function sendResetEmail(string $to, string $name, string $link, ?string &$error = null): bool
{
    $subject = 'Reset your Interconnect password';
    $body = "Hello " . $name . ",\r\n\r\n"
          . "We received a request to reset your Interconnect password.\r\n"
          . "Open this link to choose a new password (valid for " . RESET_LINK_MINUTES . " minutes):\r\n\r\n"
          . $link . "\r\n\r\n"
          . "If you did not ask for this, you can ignore this message. Your password will not change.\r\n";
    return sendMail($to, $name, $subject, $body, $error);
}

function logResetLink(string $email, string $link): void
{
    $dir = __DIR__ . '/../logs';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    @file_put_contents($dir . '/password_reset.log', date('Y-m-d H:i:s') . "  " . $email . "  " . $link . PHP_EOL, FILE_APPEND);
}

// Admin check against the database every time (a demoted admin loses access at once).
function requireAdmin(PDO $pdo): array
{
    header('Content-Type: application/json; charset=utf-8');

    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please login first.']);
        exit;
    }

    ensureAuthSchema($pdo);

    $s = $pdo->prepare("SELECT id, name, role, status FROM users WHERE id = ? LIMIT 1");
    $s->execute([(int)$_SESSION['user_id']]);
    $me = $s->fetch();

    if (!$me || $me['role'] !== 'System Admin' || $me['status'] === 'Suspended') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Administrator access required.']);
        exit;
    }
    return $me;
}


// Records who did what. Names are stored too, so the history stays readable if an account changes.
// Best effort: a logging problem is written to the PHP error log and never blocks the action.
function auditLog(PDO $pdo, string $action, ?array $actor, ?array $target = null, string $details = ''): void
{
    try {
        ensureAuthSchema($pdo);
        $pdo->prepare(
            "INSERT INTO audit_log (actor_id, actor_name, action, target_id, target_name, details, ip)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        )->execute([
            $actor['id'] ?? null,
            isset($actor['name']) ? mb_substr((string)$actor['name'], 0, 100) : null,
            $action,
            $target['id'] ?? null,
            isset($target['name']) ? mb_substr((string)$target['name'], 0, 100) : null,
            $details !== '' ? mb_substr($details, 0, 500) : null,
            substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45)   // REMOTE_ADDR only: proxy headers can be forged
        ]);
    } catch (Throwable $e) {
        error_log('audit_log error: ' . $e->getMessage());
    }
}


/* ===================== Sign-in protection ===================== */

function clientIp(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);   // REMOTE_ADDR only: proxy headers can be forged
}

function loginIdentifier(string $raw): string
{
    return mb_substr(mb_strtolower(trim($raw)), 0, 190);
}

// What we may write to the log. Someone can type their password into the e-mail box by mistake,
// so anything that is not shaped like an e-mail or phone number is never stored.
function auditIdentifier(string $raw): string
{
    $t = trim($raw);
    if (filter_var($t, FILTER_VALIDATE_EMAIL) || preg_match('/^\+?[0-9 ()\-]{7,20}$/', $t)) {
        return mb_substr($t, 0, 100);
    }
    return '(unrecognised format)';
}

// Seconds until the lock for this e-mail/phone (or IP) ends. 0 = not locked.
function lockSecondsBy(PDO $pdo, string $column, string $value, int $max): int
{
    if (!in_array($column, ['identifier', 'ip'], true) || $value === '') return 0;
    $win = (int)LOGIN_WINDOW_MIN;
    $max = (int)$max;
    $s = $pdo->prepare(
        "SELECT TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(MIN(t.created_at), INTERVAL $win MINUTE)) AS secs
         FROM (SELECT created_at FROM login_attempts
               WHERE $column = ? AND created_at > (NOW() - INTERVAL $win MINUTE)
               ORDER BY created_at DESC LIMIT $max) t
         HAVING COUNT(*) >= $max"
    );
    $s->execute([$value]);
    $v = $s->fetchColumn();
    return ($v === false || $v === null) ? 0 : max(0, (int)$v);
}

function loginLockSeconds(PDO $pdo, string $identifier, string $ip): int
{
    ensureAuthSchema($pdo);
    return max(
        lockSecondsBy($pdo, 'identifier', $identifier, LOGIN_MAX_FAILS),
        lockSecondsBy($pdo, 'ip', $ip, LOGIN_IP_MAX_FAILS)
    );
}

// Stores one failed attempt. Returns true when this failure is the one that locks the sign-in.
function recordLoginFailure(PDO $pdo, string $identifier, string $ip): bool
{
    ensureAuthSchema($pdo);
    $pdo->prepare("INSERT INTO login_attempts (identifier, ip) VALUES (?, ?)")->execute([$identifier, $ip]);
    if (random_int(1, 50) === 1) {
        $pdo->exec("DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 30 DAY)");
    }
    return lockSecondsBy($pdo, 'identifier', $identifier, LOGIN_MAX_FAILS) > 0;
}

function clearLoginFailures(PDO $pdo, array $identifiers): void
{
    $ids = array_values(array_unique(array_filter($identifiers, fn($x) => $x !== '' && $x !== null)));
    if (!$ids) return;
    $in = implode(',', array_fill(0, count($ids), '?'));
    $pdo->prepare("DELETE FROM login_attempts WHERE identifier IN ($in)")->execute($ids);
}

function lockMessage(int $seconds): string
{
    $m = max(1, (int)ceil($seconds / 60));
    return 'Too many failed sign-in attempts. Please try again in ' . $m . ' minute' . ($m === 1 ? '' : 's') . '.';
}

/* ===================== Signed-in devices ===================== */

function currentSidHash(): string
{
    return hash('sha256', session_id());
}

// Remembers this browser as one of the user's signed-in devices.
function registerSession(PDO $pdo, int $userId): void
{
    ensureAuthSchema($pdo);
    $pdo->prepare("DELETE FROM user_sessions WHERE user_id = ? AND last_seen < (NOW() - INTERVAL 7 DAY)")->execute([$userId]);
    $pdo->prepare(
        "INSERT INTO user_sessions (user_id, sid_hash, ip, user_agent) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), ip = VALUES(ip), user_agent = VALUES(user_agent), last_seen = NOW()"
    )->execute([$userId, currentSidHash(), clientIp(), substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]);
}

function forgetSession(PDO $pdo): void
{
    $pdo->prepare("DELETE FROM user_sessions WHERE sid_hash = ?")->execute([currentSidHash()]);
}


/* ===================== E-mail verification ===================== */

// Returns the raw token; only its SHA-256 hash is stored. The e-mail address is stored with it,
// so a link can only ever verify the address it was sent to.
function createVerificationToken(PDO $pdo, int $userId, string $email, int $hours = VERIFY_LINK_HOURS): string
{
    $pdo->prepare("UPDATE email_verifications SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")->execute([$userId]);

    $token = bin2hex(random_bytes(32));
    $pdo->prepare(
        "INSERT INTO email_verifications (user_id, email, token_hash, expires_at)
         VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL " . (int)$hours . " HOUR))"
    )->execute([$userId, $email, hash('sha256', $token)]);

    return $token;
}

function buildVerifyLink(string $token): string
{
    $base = appBaseUrl();
    return $base === '' ? '' : $base . '/index.html?verify=' . $token;
}

function sendVerificationEmail(string $to, string $name, string $link, ?string &$error = null): bool
{
    $subject = 'Verify your Interconnect email address';
    $body = "Hello " . $name . ",\r\n\r\n"
          . "Welcome to Interconnect. Please confirm that this is your email address by opening this link (valid for " . VERIFY_LINK_HOURS . " hours):\r\n\r\n"
          . $link . "\r\n\r\n"
          . "If you did not create an account, you can ignore this message.\r\n";
    return sendMail($to, $name, $subject, $body, $error);
}

function logDevLink(string $file, string $email, string $link): void
{
    $dir = __DIR__ . '/../logs';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    @file_put_contents($dir . '/' . $file, date('Y-m-d H:i:s') . "  " . $email . "  " . $link . PHP_EOL, FILE_APPEND);
}

// Creates and sends a link for this user (max 3 per hour).
// Returns ['limited', 'sent', 'dev_link', 'mail_error']. The dev link and the real error text are
// only included when the request comes from this computer (localhost); never to visitors of a live server.
function issueVerification(PDO $pdo, array $user): array
{
    ensureAuthSchema($pdo);

    $recent = $pdo->prepare("SELECT COUNT(*) FROM email_verifications WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
    $recent->execute([(int)$user['id']]);
    if ((int)$recent->fetchColumn() >= 3) {
        return ['limited' => true, 'sent' => false, 'dev_link' => null, 'mail_error' => null];
    }

    $token = createVerificationToken($pdo, (int)$user['id'], (string)$user['email']);
    $link = buildVerifyLink($token);
    $dev = null;
    $sent = false;
    $err = null;

    if ($link === '') {
        $err = 'APP_URL is not set in api/config.local.php, so the link could not be built.';
        error_log('email verification: ' . $err);
    } else {
        $sent = sendVerificationEmail($user['email'], $user['name'], $link, $err);
        if (RESET_DEV_MODE) {
            logDevLink('email_verification.log', $user['email'], $link);
            $dev = $link;
        } elseif (!$sent) {
            error_log('email verification: the email could not be sent for user ' . $user['id'] . ': ' . $err);
        }
    }

    return [
        'limited'    => false,
        'sent'       => $sent,
        'dev_link'   => $dev,
        'mail_error' => (RESET_DEV_MODE && !$sent) ? $err : null
    ];
}

/* ===================== Audit-log filters (shared by the list and the CSV export) ===================== */

function buildAuditFilter(array $src): array
{
    $validDate = function (string $d): bool {
        $dt = DateTime::createFromFormat('Y-m-d', $d);
        return $dt && $dt->format('Y-m-d') === $d;
    };

    $action = trim($src['action'] ?? '');
    $q      = trim($src['q'] ?? '');
    $from   = $validDate($src['from'] ?? '') ? $src['from'] : '';
    $to     = $validDate($src['to'] ?? '') ? $src['to'] : '';
    if ($from !== '' && $to !== '' && $from > $to) { [$from, $to] = [$to, $from]; }

    $where = [];
    $params = [];

    if ($action !== '' && preg_match('/^[a-z_.]{3,50}$/', $action)) {
        $where[] = 'action = ?';
        $params[] = $action;
    }
    if ($q !== '') {
        $like = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';
        $where[] = '(actor_name LIKE ? OR target_name LIKE ? OR details LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    if ($from !== '') {
        $where[] = 'created_at >= ?';
        $params[] = $from . ' 00:00:00';
    }
    if ($to !== '') {
        $where[] = 'created_at < DATE_ADD(?, INTERVAL 1 DAY)';
        $params[] = $to . ' 00:00:00';
    }

    $desc = [];
    if ($action !== '') $desc[] = 'action=' . $action;
    if ($q !== '')      $desc[] = 'search="' . mb_substr($q, 0, 40) . '"';
    if ($from !== '')   $desc[] = 'from=' . $from;
    if ($to !== '')     $desc[] = 'to=' . $to;

    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params, $desc ? implode(', ', $desc) : 'no filters'];
}
