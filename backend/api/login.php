<?php
// Skip the "is this session still valid" check in db.php: this is the page that creates sessions.
define('SKIP_SESSION_CHECK', true);

require_once __DIR__ . '/session.php';
header("Content-Type: application/json; charset=utf-8");

require_once "db.php";
require_once __DIR__ . "/auth_helper.php";
require_once __DIR__ . "/sms.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["success" => false, "message" => "Invalid request."]);
    exit;
}

$login    = trim($_POST["login"] ?? "");
$password = $_POST["password"] ?? "";

if ($login === "" || $password === "") {
    echo json_encode(["success" => false, "message" => "Email/phone and password are required."]);
    exit;
}

$ident = loginIdentifier($login);
$ip    = clientIp();

try {

    /* 1) Is this sign-in locked because of too many wrong passwords? */

    $wait = 0;
    try {
        $wait = loginLockSeconds($pdo, $ident, $ip);
    } catch (PDOException $e) {
        error_log('login lock check failed: ' . $e->getMessage());   // never lock everyone out because of this
    }

    if ($wait > 0) {
        http_response_code(429);
        echo json_encode([
            "success" => false,
            "locked" => true,
            "retry_after" => $wait,
            "message" => lockMessage($wait)
        ]);
        exit;
    }


    /* 2) Find the user by email or phone */

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR phone = ? LIMIT 1");
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $ok = $user && password_verify($password, $user["password"]);


    /* 3) Wrong e-mail/phone or password: record it. The answer is the same in both cases,
          so nobody can use this page to find out which accounts exist. */

    if (!$ok) {
        $nowLocked = false;
        try {
            $nowLocked = recordLoginFailure($pdo, $ident, $ip);
        } catch (PDOException $e) {
            error_log('login failure record failed: ' . $e->getMessage());
        }

        auditLog(
            $pdo,
            $nowLocked ? 'auth.account_locked' : 'auth.login_failed',
            null,
            ['id' => $user['id'] ?? null, 'name' => $user ? $user['name'] : auditIdentifier($login)],
            $user ? 'Wrong password' : 'No account with this email/phone'
        );

        if ($nowLocked) {
            http_response_code(429);
            echo json_encode([
                "success" => false,
                "locked" => true,
                "message" => "Too many failed sign-in attempts. This sign-in is locked for " . (int)LOGIN_WINDOW_MIN . " minutes."
            ]);
            exit;
        }

        echo json_encode(["success" => false, "message" => "Incorrect email/phone or password."]);
        exit;
    }


    /* 3b) The role picked on the sign-in page must be the account's real role */

    $pickedRole = trim((string)($_POST["role"] ?? ""));
    if ($pickedRole === "" || strcasecmp($pickedRole, trim((string)$user["role"])) !== 0) {
        auditLog($pdo, 'auth.login_wrong_role', null, ['id' => $user['id'], 'name' => $user['name']], 'Picked role: ' . ($pickedRole === '' ? '(none)' : $pickedRole));
        echo json_encode([
            "success" => false,
            "wrong_role" => true,
            "message" => $pickedRole === ""
                ? "Please select your role first, then sign in."
                : "Wrong role selected. Please choose the role this account was registered with."
        ]);
        exit;
    }


    /* 4) Suspended accounts cannot sign in */

    if (($user["status"] ?? "Active") === "Suspended") {
        echo json_encode([
            "success" => false,
            "message" => "Your account has been suspended. Please contact the administrator."
        ]);
        exit;
    }


    /* 4b) Optional: e-mail must be verified before signing in (see REQUIRE_EMAIL_VERIFICATION) */

    $verified = !array_key_exists("email_verified_at", $user) || !empty($user["email_verified_at"]);

    if (REQUIRE_EMAIL_VERIFICATION && !$verified) {
        echo json_encode([
            "success" => false,
            "needsVerification" => true,
            "message" => "Please verify your email address first. Open the link we sent you."
        ]);
        exit;
    }


    /* 4c) Two-factor authentication (only for accounts that turned it on) */

    if (array_key_exists('totp_enabled', $user) && !empty($user['totp_enabled'])) {
        require_once __DIR__ . '/totp.php';
        $code = trim((string)($_POST['totp'] ?? ''));
        if ($code === '') {
            echo json_encode(["success" => false, "need_2fa" => true, "message" => "Enter the 6-digit code from your authenticator app."]);
            exit;
        }
        if (!totpCheckLogin($pdo, $user, $code)) {
            $nowLocked = false;
            try { $nowLocked = recordLoginFailure($pdo, $ident, $ip); } catch (PDOException $e) {}
            auditLog($pdo, 'auth.2fa_failed', null, ['id' => $user['id'], 'name' => $user['name']], 'Wrong two-factor code');
            echo json_encode(["success" => false, "need_2fa" => true, "message" => $nowLocked ? "Too many failed attempts. Try again later." : "That code is not correct. Try again."]);
            exit;
        }
    }

    /* 5) Success: forget the failures, start a fresh session */

    clearLoginFailures($pdo, [$ident, mb_strtolower((string)$user["email"]), mb_strtolower((string)$user["phone"])]);

    forgetSession($pdo);            // drop the device record of any older session in this browser
    session_regenerate_id(true);    // new session id after login (prevents session fixation)

    $_SESSION["user_id"] = $user["id"];
    $_SESSION["role"]    = $user["role"];
    $_SESSION["name"]    = $user["name"];
    $_SESSION["email"]   = $user["email"];

    registerSession($pdo, (int)$user["id"]);
    auditLog($pdo, 'auth.login', ['id' => $user['id'], 'name' => $user['name']], ['id' => $user['id'], 'name' => $user['name']], 'Signed in');

    echo json_encode([
        "success" => true,
        "message" => "Login successful!",
        "user" => [
            "id"    => $user["id"],
            "name"  => $user["name"],
            "email" => $user["email"],
            "role"  => $user["role"],
            "email_verified" => $verified,
            // Phone check: the page opens the "Verify your phone" box right after sign-in when this is false.
            "phone_verified" => function_exists("phoneIsVerified") ? phoneIsVerified($user) : true,
            "phone_prompt"   => smsEnabled() && (!function_exists("phoneIsVerified") || !phoneIsVerified($user)),
            "phone_required" => REQUIRE_PHONE_VERIFICATION
        ]
    ]);

} catch (PDOException $e) {
    error_log('login error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Could not sign in. Please try again."]);
}
