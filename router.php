<?php
// router.php - Router for PHP built-in server (php -S localhost:8000 router.php)
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false; // Serve existing static/PHP files directly
}

if ($path === '/' && is_file(__DIR__ . '/index.php')) {
    require __DIR__ . '/index.php';
    return true;
}

require __DIR__ . '/404.php';
return true;
