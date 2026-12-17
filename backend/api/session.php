<?php
// Starts the PHP session safely. Every file in api/ includes this instead of calling session_start().
//
//  * the session cookie cannot be read by JavaScript (HttpOnly)
//  * the browser does not send it with requests started by other websites (SameSite=Lax)
//  * it is marked Secure automatically when the site is opened over https
//  * a session id that the server did not create is refused (strict mode)
//  * requests that CHANGE data are refused when they come from another website (CSRF)

if (is_file(__DIR__ . '/defaults.php')) {
    require_once __DIR__ . '/defaults.php';
}

if (session_status() === PHP_SESSION_NONE) {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('INTERCONNECT_SID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

(function () {
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) return;   // reading data is harmless

    // "localhost:80" and "localhost" are the same place.
    $norm = function (string $hostPort): string {
        return preg_replace('/:(80|443)$/', '', strtolower($hostPort));
    };

    $allowed = [$norm($_SERVER['HTTP_HOST'] ?? '')];
    if (defined('APP_URL') && APP_URL !== '') {
        $a = parse_url(APP_URL);
        if (!empty($a['host'])) {
            $allowed[] = $norm($a['host'] . (isset($a['port']) ? ':' . $a['port'] : ''));
        }
    }

    // Browsers always say where a POST came from (Origin, or Referer as a second chance).
    $source = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($source === '') $source = $_SERVER['HTTP_REFERER'] ?? '';
    if ($source === '') return;   // neither header (old tools): SameSite=Lax still protects browsers

    $p = ($source === 'null') ? false : parse_url($source);
    $ok = false;
    if ($p && !empty($p['host'])) {
        $ok = in_array($norm($p['host'] . (isset($p['port']) ? ':' . $p['port'] : '')), $allowed, true);
    }

    if (!$ok) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Request blocked: it came from another website.']);
        exit;
    }
})();
