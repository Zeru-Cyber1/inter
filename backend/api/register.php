<?php

header("Content-Type: application/json");

require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request."
    ]);
    exit;
}

$name         = trim($_POST["name"] ?? "");
$organization = trim($_POST["organization"] ?? "");
$phone        = trim($_POST["phone"] ?? "");
$email        = trim($_POST["email"] ?? "");
$gender       = trim($_POST["gender"] ?? "");
$role         = trim($_POST["role"] ?? "");
$password     = $_POST["password"] ?? "";


if (
    empty($name) ||
    empty($organization) ||
    empty($phone) ||
    empty($email) ||
    empty($gender) ||
    empty($role) ||
    empty($password)
) {
    echo json_encode([
        "success" => false,
        "message" => "Please fill all required fields."
    ]);
    exit;
}


/* Only these roles can be chosen at sign-up. "System Admin" is granted by an
   existing administrator (or database/make_admin.sql), never by registering. */

if (!in_array($role, ["Cooperative Admin", "Hotel Manager", "Logistics"], true)) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid account type."
    ]);

    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    echo json_encode([
        "success" => false,
        "message" => "Please enter a valid email address."
    ]);

    exit;
}

if (strlen($password) < 8 || !preg_match("/[A-Za-z]/", $password) || !preg_match("/\\d/", $password)) {

    echo json_encode([
        "success" => false,
        "message" => "Use at least 8 characters including letters and numbers."
    ]);

    exit;
}


/* Check existing email or phone */

$stmt = $pdo->prepare(
    "SELECT id FROM users
     WHERE email = ? OR phone = ?
     LIMIT 1"
);

$stmt->execute([$email, $phone]);

if ($stmt->fetch()) {

    echo json_encode([
        "success" => false,
        "message" => "Email or phone number already exists."
    ]);

    exit;
}


/* The same number written differently (0911…, +251 911…) is still the same number */

require_once __DIR__ . "/sms.php";

$normPhone = normalizePhone($phone);

if ($normPhone !== "") {
    $stmt = $pdo->prepare("SELECT phone FROM users WHERE phone LIKE ?");
    $stmt->execute(["%" . substr($normPhone, -9)]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $existing) {
        if (normalizePhone((string)$existing) === $normPhone) {
            echo json_encode([
                "success" => false,
                "message" => "Email or phone number already exists."
            ]);
            exit;
        }
    }
}


/* Secure password */

$hashedPassword = password_hash(
    $password,
    PASSWORD_DEFAULT
);


/* Make sure the e-mail verification pieces exist BEFORE saving the new user, so the new
   account is never mistaken for an old (already trusted) one. */

require_once __DIR__ . "/auth_helper.php";
ensureAuthSchema($pdo);


/* Save user */

$stmt = $pdo->prepare(
    "INSERT INTO users
    (role, name, organization, phone, email, gender, password)
    VALUES (?, ?, ?, ?, ?, ?, ?)"
);

$stmt->execute([
    $role,
    $name,
    $organization,
    $phone,
    $email,
    $gender,
    $hashedPassword
]);


$newId = (int)$pdo->lastInsertId();
$extra = [];

/* Send the verification link (a problem here must not undo the registration) */

try {
    $r = issueVerification($pdo, ["id" => $newId, "name" => $name, "email" => $email]);
    $extra["mail_sent"] = (bool)$r["sent"];
    if (!empty($r["dev_link"])) {
        $extra["dev_link"] = $r["dev_link"];   // localhost only
    }
    if (!empty($r["mail_error"])) {
        $extra["mail_error"] = $r["mail_error"];   // localhost only
    }
} catch (Throwable $e) {
    $extra["mail_sent"] = false;
    error_log("register: could not send verification: " . $e->getMessage());
}

/* Send the SMS code to the phone number */

try {
    $sr = issuePhoneCode($pdo, ["id" => $newId, "name" => $name, "phone" => $phone]);
    $extra["sms_sent"] = (bool)$sr["sent"];
    if (!empty($sr["dev_code"]))  $extra["dev_code"]  = $sr["dev_code"];    // localhost only
    if (!empty($sr["sms_error"])) $extra["sms_error"] = $sr["sms_error"];   // localhost only
} catch (Throwable $e) {
    $extra["sms_sent"] = false;
    error_log("register: could not send SMS code: " . $e->getMessage());
}

echo json_encode(array_merge([
    "success" => true,
    "message" => "Registration successful!"
], $extra));

?>