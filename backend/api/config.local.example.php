<?php
// 1. Copy this file and name the copy  config.local.php  (same folder).
// 2. Fill in your details below and save.
// 3. Admin Panel > System Health > "Send test email to me".
//
// config.local.php holds a password: do not share it and do not e-mail it.

/* ---------------- Gmail ----------------
   Gmail does NOT accept your normal password here. You need an "App password":
   Google Account > Security > turn on 2-Step Verification > search "App passwords"
   > create one named "Interconnect" > copy the 16 characters. */
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');                     // 587 = 'tls'   |   465 = 'ssl'
define('SMTP_USER', 'yourname@gmail.com');
define('SMTP_PASS', 'xxxx xxxx xxxx xxxx');       // the App password
define('MAIL_FROM', 'yourname@gmail.com');        // Gmail only sends as the signed-in address
define('MAIL_FROM_NAME', 'Interconnect');


/* ---------------- Other services (check your provider's page) ----------------
   Brevo     smtp-relay.brevo.com  587 tls   user = your Brevo login      pass = SMTP key
   SendGrid  smtp.sendgrid.net     587 tls   user = apikey                 pass = your API key
   Mailgun   smtp.mailgun.org      587 tls   user = postmaster@your-domain pass = SMTP password
   With these, MAIL_FROM must be an address/domain you verified with the service.  */

/* ---------------- Chapa online payment (Telebirr, CBE Birr, cards) ----------------
   1. Create a Chapa account at chapa.co and open Settings > API.
   2. Copy the SECRET key (NOT the public key). Test keys start with CHASECK_TEST-, live keys with CHASECK-.
   3. Paste it below. While it is empty the "Pay online with Chapa" button simply says it is not set up.
   Never share this key or put it in index.php. */
// define('CHAPA_SECRET_KEY', 'CHASECK_TEST-xxxxxxxxxxxxxxxxxxxxxxxx');

/* ---------------- Live server only ---------------- */
// Database of your hosting (NEVER use 'root' with an empty password on a live server):
// define('DB_HOST', 'localhost');
// define('DB_NAME', 'your_hosting_database_name');
// define('DB_USER', 'your_hosting_database_user');
// define('DB_PASS', 'a-long-random-password');
// define('APP_URL', 'https://portal.example.com');   // the address people open; used inside the e-mail links

/* ---------------- Only if the test e-mail says "certificate" ----------------
   XAMPP sometimes cannot find the list of trusted certificates. Point to it: */
// define('SMTP_CAFILE', 'C:/xampp/php/extras/ssl/cacert.pem');


/* ---------------- SMS for phone verification ----------------
   Leave it alone to stay in TEST MODE: the code is shown on screen (localhost only) and no SMS is sent.
   To send real SMS, pick ONE service, create an account with it, and fill its lines. Check the service's own
   documentation: prices, whether it can reach Ethiopian numbers (Ethio telecom / Safaricom), and sender-name rules. */

// Twilio
// define('SMS_PROVIDER', 'twilio');
// define('TWILIO_SID', 'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
// define('TWILIO_TOKEN', 'your_auth_token');
// define('SMS_FROM', '+1xxxxxxxxxx');             // a number from Twilio (or use TWILIO_MESSAGING_SID instead)

// Africa's Talking
// define('SMS_PROVIDER', 'africastalking');
// define('AT_USERNAME', 'your_username');         // 'sandbox' while testing
// define('AT_API_KEY', 'your_api_key');
// define('AT_SANDBOX', false);                    // true while testing in their sandbox
// define('SMS_FROM', '');                         // approved sender name, if you have one

// Any other service with an HTTP API (copy the values from that service's documentation)
// define('SMS_PROVIDER', 'http');
// define('SMS_HTTP_URL', 'https://api.example.com/send');
// define('SMS_HTTP_METHOD', 'POST');
// define('SMS_HTTP_FORMAT', 'json');              // or 'form'
// define('SMS_HTTP_HEADERS', ['Authorization: Bearer YOUR_TOKEN']);
// define('SMS_HTTP_FIELDS', ['to' => '{to}', 'message' => '{message}', 'from' => '{from}']);


/* =====================================================================
   SMS  (phone-number verification)
   ===================================================================== */

// TESTING on your own computer (no account, no cost). The 6-digit code appears on screen
// (only on localhost) and in logs/sms.log:
// define('SMS_DRIVER', 'log');

// Twilio:
// define('SMS_DRIVER', 'twilio');
// define('TWILIO_SID', 'ACxxxxxxxxxxxxxxxx');
// define('TWILIO_TOKEN', 'your auth token');
// define('TWILIO_FROM', '+1xxxxxxxxxx');          // a number or sender ID that Twilio approved for Ethiopia

// Africa's Talking:
// define('SMS_DRIVER', 'africastalking');
// define('AT_USERNAME', 'your username');          // 'sandbox' for testing
// define('AT_API_KEY', 'your api key');
// define('AT_SENDER', '');                         // only if you have a registered sender ID
// define('AT_SANDBOX', false);                     // true while testing with username 'sandbox'

// Any other service that sends SMS through a web address (check your provider's documentation!).
// {to} = +251911223344   {to_plain} = 251911223344   {message}   {sender}
// define('SMS_DRIVER', 'http');
// define('SMS_HTTP_URL', 'https://sms.example.com/api/send');
// define('SMS_HTTP_METHOD', 'POST');
// define('SMS_HTTP_FORMAT', 'form');               // 'form' | 'json' | 'query'
// define('SMS_HTTP_HEADERS', "Authorization: Bearer YOUR_TOKEN");
// define('SMS_HTTP_BODY', 'to={to}&message={message}&sender={sender}');

