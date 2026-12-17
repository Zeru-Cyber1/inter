<?php
// Chat attachments: pictures / GIFs and short voice messages. Returns the file path used inside the message.
require_once __DIR__ . '/session.php';
header('Content-Type: application/json; charset=utf-8');
function out(bool $ok, string $msg, array $x = []): void { echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $x), JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); out(false, 'Invalid request method.'); }
if (empty($_SESSION['user_id'])) { http_response_code(401); out(false, 'Please login first.'); }
$f = $_FILES['file'] ?? null;
if (!$f || $f['error'] !== UPLOAD_ERR_OK) out(false, 'No file received' . ($f && $f['error'] === UPLOAD_ERR_INI_SIZE ? ' (file too big for the server).' : '.'));
$kind = ($_POST['kind'] ?? 'img') === 'audio' ? 'audio' : 'img';
$max = $kind === 'img' ? 4 * 1024 * 1024 : 3 * 1024 * 1024;
if ($f['size'] > $max) out(false, $kind === 'img' ? 'The picture must be 4 MB or less.' : 'The voice message is too long (3 MB max).');
$ext = null;
if ($kind === 'img') {
    $info = @getimagesize($f['tmp_name']);
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $ext = $info ? ($map[$info['mime']] ?? null) : null;
    if (!$ext) out(false, 'Only JPG, PNG, WebP or GIF pictures are allowed.');
} else {
    $head = file_get_contents($f['tmp_name'], false, null, 0, 16);
    if (strncmp($head, "\x1A\x45\xDF\xA3", 4) === 0) $ext = 'webm';
    elseif (strncmp($head, 'OggS', 4) === 0) $ext = 'ogg';
    elseif (substr($head, 4, 4) === 'ftyp') $ext = 'm4a';
    elseif (strncmp($head, 'ID3', 3) === 0 || (ord($head[0]) === 0xFF && (ord($head[1]) & 0xE0) === 0xE0)) $ext = 'mp3';
    elseif (strncmp($head, 'RIFF', 4) === 0) $ext = 'wav';
    if (!$ext) out(false, 'This audio format is not supported.');
}
$dir = __DIR__ . '/../uploads/chat';
if (!is_dir($dir) && !@mkdir($dir, 0755, true)) out(false, 'Could not create the upload folder.');
@file_put_contents($dir . '/.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar)$\">\nDeny from all\n</FilesMatch>\n");
$name = bin2hex(random_bytes(12)) . '.' . $ext;
if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) out(false, 'Could not save the file.');
out(true, 'OK', ['path' => 'uploads/chat/' . $name, 'kind' => $kind]);
