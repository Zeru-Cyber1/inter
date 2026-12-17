<?php
// Default value for EVERY setting.
//
// This file loads config.php (and config.local.php through it) first, then fills in whatever is still
// missing. So an older or hand-edited config.php can never cause "Undefined constant ..." errors
// (which look like "Cannot connect to the server" in the browser). Change settings in
// config.local.php, not here.

if (is_file(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

if (!defined('RESET_DEV_MODE')) define('RESET_DEV_MODE', in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true));
if (!defined('APP_URL')) define('APP_URL', '');
if (!defined('SMTP_HOST'))   define('SMTP_HOST', '');
if (!defined('SMTP_PORT'))   define('SMTP_PORT', 587);
if (!defined('SMTP_SECURE')) define('SMTP_SECURE', 'tls');   // 'tls' = STARTTLS (port 587), 'ssl' = SSL from the start (port 465), '' = none
if (!defined('SMTP_USER'))   define('SMTP_USER', '');
if (!defined('SMTP_PASS'))   define('SMTP_PASS', '');
if (!defined('SMTP_VERIFY_PEER')) define('SMTP_VERIFY_PEER', true);   // keep true; see the instructions if it fails on XAMPP
if (!defined('SMTP_CAFILE')) define('SMTP_CAFILE', '');              // path to cacert.pem if PHP cannot find one itself
if (!defined('MAIL_FROM'))      define('MAIL_FROM', 'no-reply@interconnect.local');
if (!defined('MAIL_FROM_NAME')) define('MAIL_FROM_NAME', 'Interconnect');
if (!defined('RESET_LINK_MINUTES')) define('RESET_LINK_MINUTES', 30);
if (!defined('LOGIN_MAX_FAILS'))    define('LOGIN_MAX_FAILS', 5);
if (!defined('LOGIN_WINDOW_MIN'))   define('LOGIN_WINDOW_MIN', 15);
if (!defined('LOGIN_IP_MAX_FAILS')) define('LOGIN_IP_MAX_FAILS', 20);
if (!defined('REQUIRE_EMAIL_VERIFICATION')) define('REQUIRE_EMAIL_VERIFICATION', false);
if (!defined('VERIFY_LINK_HOURS')) define('VERIFY_LINK_HOURS', 24);
if (!defined('SMS_PROVIDER')) define('SMS_PROVIDER', 'log');
if (!defined('SMS_FROM'))     define('SMS_FROM', '');          // sender name or number, if your service needs one
if (!defined('TWILIO_SID'))           define('TWILIO_SID', '');
if (!defined('TWILIO_TOKEN'))         define('TWILIO_TOKEN', '');
if (!defined('TWILIO_MESSAGING_SID')) define('TWILIO_MESSAGING_SID', '');   // use this OR SMS_FROM
if (!defined('AT_USERNAME')) define('AT_USERNAME', '');
if (!defined('AT_API_KEY'))  define('AT_API_KEY', '');
if (!defined('AT_SANDBOX'))  define('AT_SANDBOX', false);
if (!defined('SMS_HTTP_URL'))    define('SMS_HTTP_URL', '');
if (!defined('SMS_HTTP_METHOD')) define('SMS_HTTP_METHOD', 'POST');     // POST or GET
if (!defined('SMS_HTTP_FORMAT')) define('SMS_HTTP_FORMAT', 'form');     // 'form' or 'json' (ignored for GET)
if (!defined('SMS_HTTP_HEADERS')) define('SMS_HTTP_HEADERS', []);       // e.g. ['Authorization: Bearer YOUR_TOKEN']
if (!defined('SMS_HTTP_FIELDS'))  define('SMS_HTTP_FIELDS', []);        // e.g. ['to' => '{to}', 'message' => '{message}']
if (!defined('SMS_DRIVER')) define('SMS_DRIVER', '');
if (!defined('SMS_SENDER')) define('SMS_SENDER', 'Interconnect');
if (!defined('TWILIO_SID'))   define('TWILIO_SID', '');
if (!defined('TWILIO_TOKEN')) define('TWILIO_TOKEN', '');
if (!defined('TWILIO_FROM'))  define('TWILIO_FROM', '');
if (!defined('AT_USERNAME')) define('AT_USERNAME', '');
if (!defined('AT_API_KEY'))  define('AT_API_KEY', '');
if (!defined('AT_SENDER'))   define('AT_SENDER', '');
if (!defined('AT_SANDBOX'))  define('AT_SANDBOX', false);
if (!defined('SMS_HTTP_URL'))     define('SMS_HTTP_URL', '');
if (!defined('SMS_HTTP_METHOD'))  define('SMS_HTTP_METHOD', 'POST');
if (!defined('SMS_HTTP_FORMAT'))  define('SMS_HTTP_FORMAT', 'form');   // 'form' | 'json' | 'query'
if (!defined('SMS_HTTP_HEADERS')) define('SMS_HTTP_HEADERS', '');      // one "Name: value" per line
if (!defined('SMS_HTTP_BODY'))    define('SMS_HTTP_BODY', '');         // e.g. to={to}&message={message}
if (!defined('SMS_CODE_MINUTES')) define('SMS_CODE_MINUTES', 10);

/* ---------- Database (change these in config.local.php on a live server) ---------- */
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'interconnect_db');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
