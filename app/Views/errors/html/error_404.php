<?php
// Development only: production shows the same page through PrivateExceptionHandler.
$statusCode = 404;
$title = 'Halaman tidak ditemukan';
$message = ENVIRONMENT !== 'production' && ! empty($message) ? $message : 'Halaman atau berkas tidak tersedia untuk akses ini.';
require __DIR__ . '/request_error.php';
