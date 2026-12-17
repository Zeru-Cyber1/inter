<?php
// Interconnect settings.
//
// Private settings (the e-mail password, APP_URL ...) belong in api/config.local.php.
// That file is loaded first, is never overwritten when you update the project,
// and is never sent to anyone. See config.local.example.php.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

// Test mode for password-reset / e-mail-verification links. ON only when the request comes from
// this very computer (XAMPP on localhost): the link is shown on screen and written to logs/.
// On a real server it is automatically OFF and links are only e-mailed.
if (!defined('RESET_DEV_MODE')) define('RESET_DEV_MODE', in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true));

// Public address of the portal, no trailing slash. REQUIRED on a real server, e.g.
// 'https://portal.example.com' or 'https://example.com/interconnect'. Empty = worked out on localhost.
if (!defined('APP_URL')) define('APP_URL', '');

/* ---------- E-mail ---------- */

// SMTP server. Leave SMTP_HOST empty to fall back to PHP mail() (usually does NOT work on XAMPP).
if (!defined('SMTP_HOST'))   define('SMTP_HOST', '');
if (!defined('SMTP_PORT'))   define('SMTP_PORT', 587);
if (!defined('SMTP_SECURE')) define('SMTP_SECURE', 'tls');   // 'tls' = STARTTLS (port 587), 'ssl' = SSL from the start (port 465), '' = none
if (!defined('SMTP_USER'))   define('SMTP_USER', '');
if (!defined('SMTP_PASS'))   define('SMTP_PASS', '');
if (!defined('SMTP_VERIFY_PEER')) define('SMTP_VERIFY_PEER', true);   // keep true; see the instructions if it fails on XAMPP
if (!defined('SMTP_CAFILE')) define('SMTP_CAFILE', '');              // path to cacert.pem if PHP cannot find one itself

if (!defined('MAIL_FROM'))      define('MAIL_FROM', 'no-reply@interconnect.local');
if (!defined('MAIL_FROM_NAME')) define('MAIL_FROM_NAME', 'Interconnect');

/* ---------- Behaviour ---------- */

if (!defined('RESET_LINK_MINUTES')) define('RESET_LINK_MINUTES', 30);

// Sign-in protection: this many wrong passwords within the window locks that sign-in for the rest
// of the window. A single IP address gets a higher limit.
if (!defined('LOGIN_MAX_FAILS'))    define('LOGIN_MAX_FAILS', 5);
if (!defined('LOGIN_WINDOW_MIN'))   define('LOGIN_WINDOW_MIN', 15);
if (!defined('LOGIN_IP_MAX_FAILS')) define('LOGIN_IP_MAX_FAILS', 20);

// false = people can sign in before verifying their e-mail (they see a reminder).
// true  = people must verify their e-mail before they can sign in.
if (!defined('REQUIRE_EMAIL_VERIFICATION')) define('REQUIRE_EMAIL_VERIFICATION', false);
if (!defined('VERIFY_LINK_HOURS')) define('VERIFY_LINK_HOURS', 24);

/* ---------- SMS (phone number verification) ---------- */

// Who sends the SMS: 'africastalking' | 'twilio' | '' (empty = nothing is sent; on localhost the
// code is shown on screen and written to logs/sms.log so you can test without paying for SMS).
if (!defined('SMS_PROVIDER')) define('SMS_PROVIDER', '');

// Africa's Talking (works in Ethiopia). Username 'sandbox' uses their free test environment.
if (!defined('AT_USERNAME')) define('AT_USERNAME', '');
if (!defined('AT_API_KEY'))  define('AT_API_KEY', '');
if (!defined('AT_SENDER_ID')) define('AT_SENDER_ID', '');   // optional approved sender name

// Twilio
if (!defined('TWILIO_SID'))   define('TWILIO_SID', '');
if (!defined('TWILIO_TOKEN')) define('TWILIO_TOKEN', '');
if (!defined('TWILIO_FROM'))  define('TWILIO_FROM', '');    // your Twilio number, e.g. +1555...  (or use the messaging service below)
if (!defined('TWILIO_MESSAGING_SID')) define('TWILIO_MESSAGING_SID', '');

if (!defined('SMS_CODE_MINUTES'))   define('SMS_CODE_MINUTES', 10);   // how long a code works
if (!defined('SMS_MAX_ATTEMPTS'))   define('SMS_MAX_ATTEMPTS', 5);    // wrong guesses before the code is cancelled
if (!defined('SMS_RESEND_SECONDS')) define('SMS_RESEND_SECONDS', 60); // wait between two codes
if (!defined('SMS_MAX_PER_HOUR'))   define('SMS_MAX_PER_HOUR', 5);    // codes per account per hour

// false = people can sign in before verifying their phone (they see a reminder).
// true  = people must verify their phone number before they can sign in.
if (!defined('REQUIRE_PHONE_VERIFICATION')) define('REQUIRE_PHONE_VERIFICATION', false);
