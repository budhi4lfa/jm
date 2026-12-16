<?php

// PHP's development server does not read Apache's .htaccess rules.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if (preg_match('~(?:\A|/)\.[^/]*(?:/|\z)~', $path) === 1) {
    http_response_code(404);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    exit('Halaman tidak ditemukan.');
}

return require dirname(__DIR__) . '/vendor/codeigniter4/framework/system/rewrite.php';
