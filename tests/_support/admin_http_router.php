<?php

// Test-only router, outside public/. Explicit overrides survive Windows PHP's
// differing handling of dotted environment-variable names in CLI and web SAPIs.
$root = dirname(__DIR__, 2);
$database = $root . '/build/admin-http-test.sqlite';
if (getenv('JEMBERMART_HTTP_QA') !== '1' || ! is_file($database)) {
    http_response_code(503);
    exit('Start the isolated HTTP test runner first.');
}
$mode = getenv('JEMBERMART_HTTP_ENV') === 'production' ? 'production' : 'development';
$_SERVER['CI_ENVIRONMENT'] = $_ENV['CI_ENVIRONMENT'] = $mode;
foreach ([
    'database.default.database' => $database, 'database.default.DBDriver' => 'SQLite3', 'database.default.DBPrefix' => 'db_',
    'app.baseURL' => getenv('JEMBERMART_HTTP_BASE'), 'session.savePath' => $root . '/build/admin-http-writable/session',
    'cache.file.storePath' => $root . '/build/admin-http-writable/cache',
    // QA must never send real email, even when .env has SMTP settings.
    'email.fromEmail' => '', 'vendorportal.notifyEmail' => '',
    // Loopback QA uses HTTP. Actual production keeps secure cookies enabled.
    'cookie.secure' => 'false', 'app.forceGlobalSecureRequests' => 'false',
] as $key => $value) {
    $_ENV[$key] = $_SERVER[$key] = $value;
}
if (PHP_SAPI === 'cli-server') {
    $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
    $file = realpath($root . '/public' . $path);
    $public = realpath($root . '/public');
    if ($file !== false && str_starts_with($file, $public . DIRECTORY_SEPARATOR) && is_file($file) && ! str_starts_with(basename($file), '.')) {
        return false;
    }
}
define('FCPATH', $root . '/public/');
chdir(FCPATH);
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
$paths->writableDirectory = $root . '/build/admin-http-writable';
require $paths->systemDirectory . '/Boot.php';
exit(\CodeIgniter\Boot::bootWeb($paths));
