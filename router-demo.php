<?php
// Router khusus PHP built-in server untuk demo melalui tunnel.
chdir(__DIR__);
// Hanya izinkan aset CSS/JS/gambar dan jalur aplikasi, bukan direktori XAMPP lain.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if (strpos($path, '/assets/') === 0) {
    $root = realpath(__DIR__.DIRECTORY_SEPARATOR.'assets');
    $target = realpath(__DIR__.$path);
    if ($target && strpos($target, $root.DIRECTORY_SEPARATOR) === 0 && is_file($target) && preg_match('/\.(css|js|png|jpg|jpeg|ttf|woff|woff2)$/i', $target)) return false;
    http_response_code(404); exit('Not found');
}
if ($path === '/' || $path === '/index.php' || strpos($path, '/index.php/') === 0) {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = __DIR__.DIRECTORY_SEPARATOR.'index.php';
    require __DIR__.DIRECTORY_SEPARATOR.'index.php';
    return true;
}
http_response_code(404); echo 'Not found';
