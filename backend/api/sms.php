<?php
require_once __DIR__ . '/defaults.php';
require_once __DIR__ . '/mailer.php';   // for smtpCaFile()

function smsEnabled(): bool
{
    return SMS_DRIVER !== '';
}

// [works?, text for the Admin Panel]
function smsModeLabel(): array
{
    switch (strtolower(SMS_DRIVER)) {
        case '':               return [false, 'Off — not configured'];
        case 'log':            return [RESET_DEV_MODE, RESET_DEV_MODE ? 'Test mode (logs/sms.log)' : 'Test mode works only on localhost'];
        case 'twilio':         return [true, 'Twilio'];
        case 'africastalking': return [true, "Africa's Talking" . (AT_SANDBOX ? ' (sandbox)' : '')];
        case 'http':           return [true, 'Custom web service'];
        default:               return [false, 'Unknown driver "' . SMS_DRIVER . '"'];
    }
}

// Turns what a person typed into +251911223344. Returns null when it is not a mobile number.
// Ethiopian formats: 0911223344, 0711223344, 251911223344, +251911223344, 911223344.
// Numbers from other countries must start with + (or 00).
function normalizePhone(string $raw): ?string
{
    $p = preg_replace('/[\s\-().]+/', '', trim($raw));
    if ($p === '' || $p === null) return null;
    if (strpos($p, '00') === 0) $p = '+' . substr($p, 2);

    if ($p[0] === '+')                                    $e = $p;
    elseif (preg_match('/^0([79]\d{8})$/', $p, $m))       $e = '+251' . $m[1];
    elseif (preg_match('/^251([79]\d{8})$/', $p, $m))     $e = '+251' . $m[1];
    elseif (preg_match('/^([79]\d{8})$/', $p, $m))        $e = '+251' . $m[1];
    else return null;

    return preg_match('/^\+[1-9]\d{7,14}$/', $e) ? $e : null;
}

function maskPhone(string $e164): string
{
    return substr($e164, 0, 4) . str_repeat('•', max(0, strlen($e164) - 7)) . substr($e164, -3);
}

function smsLog(string $to, string $message): void
{
    $dir = __DIR__ . '/../logs';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    @file_put_contents($dir . '/sms.log', date('Y-m-d H:i:s') . "  " . $to . "  " . $message . PHP_EOL, FILE_APPEND);
}

// Sends one web request. Returns [HTTP status, response text] or null (and fills $error).
function smsHttp(string $method, string $url, array $headers, ?string $body, ?string &$error): ?array
{
    $method = strtoupper($method);
    $ca = smtpCaFile();

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_FOLLOWLOCATION => false
        ]);
        if ($ca !== '') curl_setopt($ch, CURLOPT_CAINFO, $ca);
        if ($body !== null && $method !== 'GET') curl_setopt($ch, CURLOPT_POSTFIELDS, $body);

        $resp = curl_exec($ch);
        if ($resp === false) {
            $error = 'Could not reach the SMS service: ' . curl_error($ch)
                   . ' (if it mentions a certificate, set SMTP_CAFILE in api/config.local.php)';
            curl_close($ch);
            return null;
        }
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return [$status, (string)$resp];
    }

    // No cURL extension: use PHP streams.
    $opts = ['http' => ['method' => $method, 'header' => implode("\r\n", $headers), 'timeout' => 20, 'ignore_errors' => true]];
    if ($body !== null && $method !== 'GET') $opts['http']['content'] = $body;
    if ($ca !== '') $opts['ssl'] = ['cafile' => $ca];

    $resp = @file_get_contents($url, false, stream_context_create($opts));
    if ($resp === false) {
        $error = 'Could not reach the SMS service. Check the internet connection and the web address.';
        return null;
    }
    $status = 0;
    foreach (($http_response_header ?? []) as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) $status = (int)$m[1];
    }
    return [$status, $resp];
}

// Sends one text message. $to must already be +E.164 (see normalizePhone). On failure returns false and fills $error.
function sendSms(string $to, string $message, ?string &$error = null): bool
{
    $driver = strtolower(SMS_DRIVER);

    if ($driver === '') {
        $error = 'SMS is not set up. Set SMS_DRIVER in api/config.local.php.';
        return false;
    }

    if ($driver === 'log') {
        if (!RESET_DEV_MODE) {
            $error = 'SMS test mode works only on localhost. Choose a real SMS service in api/config.local.php.';
            return false;
        }
        smsLog($to, $message);
        return true;
    }

    /* ---------- Twilio ---------- */
    if ($driver === 'twilio') {
        if (TWILIO_SID === '' || TWILIO_TOKEN === '' || TWILIO_FROM === '') {
            $error = 'Twilio is not fully set up: TWILIO_SID, TWILIO_TOKEN and TWILIO_FROM are needed.';
            return false;
        }
        $res = smsHttp(
            'POST',
            'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode(TWILIO_SID) . '/Messages.json',
            ['Authorization: Basic ' . base64_encode(TWILIO_SID . ':' . TWILIO_TOKEN), 'Content-Type: application/x-www-form-urlencoded'],
            http_build_query(['To' => $to, 'From' => TWILIO_FROM, 'Body' => $message]),
            $error
        );
        if ($res === null) return false;
        if ($res[0] === 200 || $res[0] === 201) return true;
        $j = json_decode($res[1], true);
        $error = 'Twilio refused the message (HTTP ' . $res[0] . '): ' . ($j['message'] ?? substr($res[1], 0, 200));
        return false;
    }

    /* ---------- Africa's Talking ---------- */
    if ($driver === 'africastalking') {
        if (AT_USERNAME === '' || AT_API_KEY === '') {
            $error = "Africa's Talking is not fully set up: AT_USERNAME and AT_API_KEY are needed.";
            return false;
        }
        $fields = ['username' => AT_USERNAME, 'to' => $to, 'message' => $message];
        if (AT_SENDER !== '') $fields['from'] = AT_SENDER;

        $res = smsHttp(
            'POST',
            (AT_SANDBOX ? 'https://api.sandbox.africastalking.com' : 'https://api.africastalking.com') . '/version1/messaging',
            ['apiKey: ' . AT_API_KEY, 'Accept: application/json', 'Content-Type: application/x-www-form-urlencoded'],
            http_build_query($fields),
            $error
        );
        if ($res === null) return false;

        $j = json_decode($res[1], true);
        $rec = $j['SMSMessageData']['Recipients'][0] ?? null;
        if ($res[0] >= 200 && $res[0] < 300 && $rec && (($rec['status'] ?? '') === 'Success' || in_array((int)($rec['statusCode'] ?? 0), [100, 101, 102], true))) {
            return true;
        }
        $error = "Africa's Talking refused the message (HTTP " . $res[0] . '): '
               . ($rec['status'] ?? ($j['SMSMessageData']['Message'] ?? substr($res[1], 0, 200)));
        return false;
    }

    /* ---------- Any service with a web API ---------- */
    if ($driver === 'http') {
        if (SMS_HTTP_URL === '') {
            $error = 'SMS_HTTP_URL is empty in api/config.local.php.';
            return false;
        }
        $vals = ['to' => $to, 'to_plain' => ltrim($to, '+'), 'message' => $message, 'sender' => SMS_SENDER];
        $fmt = strtolower(SMS_HTTP_FORMAT);

        $fill = function (string $tpl) use ($vals, $fmt): string {
            foreach ($vals as $k => $v) {
                $enc = ($fmt === 'json') ? substr(json_encode($v, JSON_UNESCAPED_UNICODE), 1, -1) : rawurlencode($v);
                $tpl = str_replace('{' . $k . '}', $enc, $tpl);
            }
            return $tpl;
        };

        $url = SMS_HTTP_URL;
        $body = null;
        $headers = [];
        foreach (preg_split('/\r?\n/', SMS_HTTP_HEADERS) as $h) {
            if (trim($h) !== '') $headers[] = trim($h);
        }

        if ($fmt === 'query') {
            $url = $fill($url);
        } else {
            $body = $fill(SMS_HTTP_BODY);
            $headers[] = 'Content-Type: ' . ($fmt === 'json' ? 'application/json' : 'application/x-www-form-urlencoded');
        }

        $res = smsHttp(SMS_HTTP_METHOD, $url, $headers, $body, $error);
        if ($res === null) return false;
        if ($res[0] >= 200 && $res[0] < 300) return true;
        $error = 'The SMS service answered HTTP ' . $res[0] . ': ' . substr(trim($res[1]), 0, 200);
        return false;
    }

    $error = 'Unknown SMS_DRIVER "' . SMS_DRIVER . '".';
    return false;
}


/* ===================== Phone verification ===================== */

const PHONE_CODE_MAX_TRIES = 5;

// A phone number counts as verified only while it is still the number that was confirmed:
// if the person changes the number in their profile, it silently becomes "not verified" again.
// $u needs: phone, phone_verified_at, phone_verified_number
function phoneIsVerified(array $u): bool
{
    if (empty($u['phone_verified_at']) || empty($u['phone_verified_number'])) return false;
    return normalizePhone((string)($u['phone'] ?? '')) === (string)$u['phone_verified_number'];
}

// Checks a 6-digit code against the newest unused code of this user.
// $u needs: id, name, phone. Returns ['ok' => bool, 'message' => string].
function checkPhoneCode(PDO $pdo, array $u, string $code): array
{
    $fail = fn(string $m): array => ['ok' => false, 'message' => $m];

    $userId = (int)$u['id'];
    $phone = normalizePhone((string)$u['phone']);
    if ($phone === null) return $fail('Your phone number is not a valid mobile number. Fix it in your profile first.');

    $q = $pdo->prepare(
        "SELECT id, phone, salt, code_hash, attempts FROM phone_verifications
         WHERE user_id = ? AND used_at IS NULL AND expires_at > NOW()
         ORDER BY id DESC LIMIT 1"
    );
    $q->execute([$userId]);
    $row = $q->fetch();

    if (!$row) return $fail('The code has expired or was not requested. Ask for a new code.');
    if ($row['phone'] !== $phone) return $fail('Your phone number changed after the code was sent. Ask for a new code.');

    if ((int)$row['attempts'] >= PHONE_CODE_MAX_TRIES) {
        $pdo->prepare("UPDATE phone_verifications SET used_at = NOW() WHERE id = ?")->execute([(int)$row['id']]);
        return $fail('Too many wrong codes. Ask for a new code.');
    }

    $expected = hash('sha256', $row['salt'] . '|' . $userId . '|' . $row['phone'] . '|' . $code);

    if (!hash_equals($row['code_hash'], $expected)) {
        $pdo->prepare("UPDATE phone_verifications SET attempts = attempts + 1 WHERE id = ?")->execute([(int)$row['id']]);
        $left = PHONE_CODE_MAX_TRIES - ((int)$row['attempts'] + 1);
        if ($left <= 0) {
            $pdo->prepare("UPDATE phone_verifications SET used_at = NOW() WHERE id = ?")->execute([(int)$row['id']]);
            return $fail('Too many wrong codes. Ask for a new code.');
        }
        return $fail('That code is not correct. ' . $left . ' ' . ($left === 1 ? 'try' : 'tries') . ' left.');
    }

    $pdo->prepare("UPDATE users SET phone_verified_at = NOW(), phone_verified_number = ? WHERE id = ?")->execute([$phone, $userId]);
    $pdo->prepare("UPDATE phone_verifications SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")->execute([$userId]);

    if (function_exists('auditLog')) {
        $who = ['id' => $userId, 'name' => (string)($u['name'] ?? '')];
        auditLog($pdo, 'user.phone_verified', $who, $who, 'Phone number confirmed with an SMS code');
    }

    return ['ok' => true, 'message' => 'Phone number verified!'];
}
