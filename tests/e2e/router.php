<?php

// Router for PHP's built-in web server: serve existing files from public/, send everything else to Shopware.
$publicDir = __DIR__ . '/shop/public';
$path = parse_url($_SERVER['REQUEST_URI'], \PHP_URL_PATH);

if (is_string($path) && $path !== '/' && is_file($publicDir . $path)) {
    return false;
}

// The built-in server does not put the process environment into $_SERVER, so Symfony would prefer .env.local over it
foreach (getenv() as $name => $value) {
    $_SERVER[$name] ??= $value;
}

$_SERVER['SCRIPT_FILENAME'] = $publicDir . '/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';

require $publicDir . '/index.php';
