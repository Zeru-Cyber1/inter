<?php
require_once __DIR__ . '/defaults.php';

// [is SMTP configured?, text for the Admin Panel]
function mailModeLabel(): array
{
    if (SMTP_HOST !== '') return [true, 'SMTP · ' . SMTP_HOST . ':' . SMTP_PORT];
    return [false, 'PHP mail() — not configured'];
}

function smtpCaFile(): string
{
    $candidates = [
        SMTP_CAFILE,
        (string)ini_get('openssl.cafile'),
        'C:/xampp/php/extras/ssl/cacert.pem',
        'C:/xampp/apache/bin/curl-ca-bundle.crt',
        '/etc/ssl/certs/ca-certificates.crt'
    ];
    foreach ($candidates as $f) {
        if ($f !== '' && @is_file($f)) return $f;
    }
    return '';
}

function smtpHint(string $msg): string
{
    if (stripos($msg, 'certificate') !== false || stripos($msg, 'ssl') !== false || stripos($msg, 'crypto') !== false) {
        $msg .= ' | Hint: PHP could not verify the mail server\'s certificate. Set SMTP_CAFILE in api/config.local.php'
              . ' (for example C:/xampp/php/extras/ssl/cacert.pem) or openssl.cafile in php.ini.';
    }
    return $msg;
}

// Sends a plain-text e-mail. Uses the SMTP server from config when SMTP_HOST is set,
// otherwise PHP mail(). On failure returns false and fills $error.
function sendMail(string $to, string $toName, string $subject, string $body, ?string &$error = null): bool
{
    $to = trim(str_replace(["\r", "\n"], '', $to));
    $subject = str_replace(["\r", "\n"], ' ', $subject);
    $toName = str_replace(["\r", "\n"], ' ', $toName);

    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid recipient address.';
        return false;
    }

    if (SMTP_HOST !== '') {
        $ok = smtpSend($to, $toName, $subject, $body, $error);
        if (!$ok) error_log('Interconnect SMTP failed: ' . $error);
        return $ok;
    }

    $headers = "From: " . MAIL_FROM . "\r\nContent-Type: text/plain; charset=utf-8\r\n";
    $ok = @mail($to, $subject, $body, $headers);
    if (!$ok) {
        $error = 'PHP mail() is not set up on this server. Set up SMTP in api/config.local.php.';
        error_log('Interconnect mail() failed for ' . $to);
    }
    return $ok;
}

function smtpSend(string $to, string $toName, string $subject, string $body, ?string &$error): bool
{
    $host   = SMTP_HOST;
    $port   = (int)SMTP_PORT;
    $secure = strtolower((string)SMTP_SECURE);

    $smtpUser = trim(str_replace("\xC2\xA0", '', (string)SMTP_USER));
    $smtpPass = (string)SMTP_PASS;

    // The example values were never replaced: say so clearly instead of a confusing login error.
    if (stripos($smtpUser, 'YOUR_') !== false || stripos($smtpPass, 'YOUR_') !== false
        || stripos(MAIL_FROM, 'YOUR_') !== false || $smtpPass === 'xxxx xxxx xxxx xxxx') {
        $error = 'api/config.local.php still contains the example values. Replace SMTP_USER, SMTP_PASS and MAIL_FROM with your own.';
        return false;
    }

    // Google shows App passwords in groups of four with spaces; the spaces are not part of the password.
    if (stripos($host, 'gmail') !== false || stripos($host, 'google') !== false) {
        $smtpPass = str_replace(["\xC2\xA0", ' ', "\t", "\r", "\n"], '', $smtpPass);
    }

    $ssl = [
        'verify_peer'      => (bool)SMTP_VERIFY_PEER,
        'verify_peer_name' => (bool)SMTP_VERIFY_PEER,
        'peer_name'        => $host,
        'SNI_enabled'      => true
    ];
    $ca = smtpCaFile();
    if ($ca !== '') $ssl['cafile'] = $ca;
    $ctx = stream_context_create(['ssl' => $ssl]);

    $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        $error = smtpHint("Could not connect to $host:$port. " . ($errstr !== '' ? $errstr : 'No answer') . " ($errno)");
        return false;
    }
    stream_set_timeout($fp, 15);

    // One reply, which may span several lines ("250-..." continues, "250 ..." ends).
    $read = function () use ($fp): array {
        $text = '';
        $last = '';
        while (($line = fgets($fp, 2048)) !== false) {
            $text .= $line;
            $last = $line;
            if (strlen($line) < 4 || $line[3] !== '-') break;
        }
        return [(int)substr($last, 0, 3), trim($text)];
    };
    $send = function (string $line) use ($fp, $read): array {
        fwrite($fp, $line . "\r\n");
        return $read();
    };
    $fail = function (string $step, int $code, string $text) use (&$error, $fp): bool {
        $error = smtpHint("The mail server refused at step \"$step\": " . ($code ?: 'no reply') . ' ' . $text);
        @fclose($fp);
        return false;
    };

    [$code, $text] = $read();
    if ($code !== 220) return $fail('connect', $code, $text);

    [$code, $text] = $send('EHLO localhost');
    if ($code !== 250) return $fail('EHLO', $code, $text);

    if ($secure === 'tls') {
        [$code, $text] = $send('STARTTLS');
        if ($code !== 220) return $fail('STARTTLS', $code, $text);

        $ok = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if ($ok !== true) {
            $le = error_get_last();
            $error = smtpHint('Could not start the encrypted (TLS) connection. ' . ($le['message'] ?? ''));
            @fclose($fp);
            return false;
        }
        [$code, $text] = $send('EHLO localhost');
        if ($code !== 250) return $fail('EHLO (after TLS)', $code, $text);
    }

    if ($smtpUser !== '') {
        [$code, $text] = $send('AUTH LOGIN');
        if ($code !== 334) return $fail('AUTH', $code, $text);
        [$code, $text] = $send(base64_encode($smtpUser));
        if ($code !== 334) return $fail('AUTH (username)', $code, $text);
        [$code, $text] = $send(base64_encode($smtpPass));
        if ($code !== 235) return $fail('AUTH (password)', $code, $text . ' — Google did not accept this login. Most common reasons: (1) your normal Gmail password was used instead of an App password; (2) the App password was typed or copied wrongly (create a new one); (3) SMTP_USER is not the same Gmail account that created the App password; (4) 2-Step Verification is not turned on for that account.');
    }

    $from = str_replace(["\r", "\n", '<', '>'], '', MAIL_FROM);

    [$code, $text] = $send('MAIL FROM:<' . $from . '>');
    if ($code !== 250) return $fail('MAIL FROM', $code, $text);
    [$code, $text] = $send('RCPT TO:<' . $to . '>');
    if (!in_array($code, [250, 251], true)) return $fail('RCPT TO', $code, $text);
    [$code, $text] = $send('DATA');
    if ($code !== 354) return $fail('DATA', $code, $text);

    $isAscii = fn(string $s): bool => (bool)preg_match('/^[\x20-\x7E]*$/', $s);
    $encName = fn(string $s): string => $isAscii($s) ? '"' . addcslashes($s, '"\\') . '"' : '=?UTF-8?B?' . base64_encode($s) . '?=';
    $subjectEnc = $isAscii($subject) ? $subject : '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $domain = ltrim((string)strrchr($from, '@'), '@') ?: 'localhost';

    $headers = [
        'Date: ' . date('r'),
        'From: ' . $encName(MAIL_FROM_NAME) . ' <' . $from . '>',
        'To: ' . ($toName !== '' ? $encName($toName) . ' ' : '') . '<' . $to . '>',
        'Subject: ' . $subjectEnc,
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64'
    ];

    // The body is base64, so no line can start with "." and no dot-stuffing is needed.
    $data = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n");
    fwrite($fp, $data . ".\r\n");
    [$code, $text] = $read();
    if ($code !== 250) return $fail('sending the message', $code, $text);

    $send('QUIT');
    @fclose($fp);
    return true;
}
