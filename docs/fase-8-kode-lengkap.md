# Fase 8 — Kode lengkap

File implementasi fase ini ditampilkan secara lengkap. Fungsi setiap file dijelaskan pada [panduan Fase 8](fase-8-integrasi-keamanan-dan-pengujian.md). Source fase sebelumnya tetap tersedia dalam aplikasi dan paket rilis. Tidak ada kredensial operasional dalam lampiran ini.

## `app/Filters/RequestSafety.php`

```php
<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RequestSafety implements FilterInterface
{
    public const MAX_REQUEST_BYTES = 48 * 1024 * 1024;

    public static function iniBytes(string $value): int
    {
        $value = trim($value);
        $bytes = (float) $value;
        $factor = match (strtolower(substr($value, -1))) { 'g' => 1024 ** 3, 'm' => 1024 ** 2, 'k' => 1024, default => 1 };

        return $bytes > 0 ? (int) min(PHP_INT_MAX, $bytes * $factor) : 0;
    }

    public static function privatePath(RequestInterface $request): bool
    {
        if (! $request instanceof IncomingRequest) {
            return false;
        }
        $path = trim($request->getUri()->getPath(), '/');

        return preg_match('~(?:\A|/)(?:admin|pengajuan-vendor|pengajuan-berhasil|cek-status)(?:/|\z)~', $path) === 1;
    }

    public function before(RequestInterface $request, $arguments = null)
    {
        if (! $request instanceof IncomingRequest || ! in_array($request->getMethod(), ['POST', 'PUT', 'PATCH'], true)) {
            return null;
        }
        $phpLimit = self::iniBytes((string) ini_get('post_max_size'));
        $limit = $phpLimit > 0 ? min($phpLimit, self::MAX_REQUEST_BYTES) : self::MAX_REQUEST_BYTES;
        $length = $request->getHeaderLine('Content-Length');
        if ($length !== '' && ctype_digit($length) && (float) $length > $limit) {
            helper('url');
            $response = service('response')->setStatusCode(413)->setBody(view('errors/html/request_error', [
                'statusCode' => 413, 'title' => 'Unggahan terlalu besar',
                'message' => 'Ukuran seluruh berkas melebihi batas server. Kurangi ukuran berkas, lalu buka kembali formulir. Data yang sudah disimpan sebelumnya tetap tersedia.',
            ]));

            return self::protect($request, $response)->setHeader('Cache-Control', 'private, no-store');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): ResponseInterface
    {
        return self::protect($request, $response);
    }

    public static function protect(RequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $response->setHeader('X-Content-Type-Options', 'nosniff')->setHeader('X-Frame-Options', 'DENY')
            ->setHeader('Referrer-Policy', 'no-referrer')->setHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if (self::privatePath($request)) {
            $response->setHeader('Cache-Control', 'private, no-store')->setHeader('X-Robots-Tag', 'noindex, nofollow');
        }
        if (ENVIRONMENT === 'production') {
            $response->setHeader('Content-Security-Policy', "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; font-src 'self' https://cdn.jsdelivr.net; img-src 'self' data: blob:; connect-src 'self'; frame-src https://www.openstreetmap.org; frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self' mailto:");
        }

        return $response;
    }
}
```

## `app/Debug/PrivateExceptionHandler.php`

```php
<?php

namespace App\Debug;

use App\Filters\RequestSafety;
use CodeIgniter\Debug\ExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class PrivateExceptionHandler implements ExceptionHandlerInterface
{
    public function __construct(private readonly \Config\Exceptions $config)
    {
    }

    public function handle(Throwable $exception, RequestInterface $request, ResponseInterface $response, int $statusCode, int $exitCode): void
    {
        // Even on local development servers, private forms must not echo POST
        // data, cookies, document metadata, or database traces on an error page.
        if ($request instanceof IncomingRequest && (ENVIRONMENT === 'production' || RequestSafety::privatePath($request))) {
            $statusCode = $statusCode >= 400 && $statusCode <= 599 ? $statusCode : 500;
            [$title, $message] = match ($statusCode) {
                403 => ['Permintaan tidak dapat diproses', 'Sesi formulir mungkin telah berakhir atau akses tidak tersedia. Buka kembali halaman dan coba lagi.'],
                404 => ['Halaman tidak ditemukan', 'Halaman atau berkas tidak tersedia untuk akses ini.'],
                429 => ['Terlalu banyak percobaan', 'Tunggu beberapa menit sebelum mencoba kembali.'],
                default => ['Layanan belum tersedia', 'Permintaan belum dapat diselesaikan. Silakan coba kembali beberapa saat lagi.'],
            };
            helper('url');
            $response->setStatusCode($statusCode)->setContentType('text/html')->setBody(view('errors/html/request_error', compact('statusCode', 'title', 'message')));
            RequestSafety::protect($request, $response)->setHeader('Cache-Control', 'private, no-store')->send();
            if (ENVIRONMENT !== 'testing') {
                exit($exitCode);
            }

            return;
        }
        (new ExceptionHandler($this->config))->handle($exception, $request, $response, $statusCode, $exitCode);
    }
}
```

## `app/Commands/CheckInstallation.php`

```php
<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

class CheckInstallation extends BaseCommand
{
    protected $group = 'Jember Mart';
    protected $name = 'app:check';
    protected $description = 'Memeriksa kebutuhan runtime dan instalasi tanpa mengubah data atau menampilkan kredensial.';

    public function run(array $params)
    {
        $failed = false;
        $report = static function (bool $ok, string $label) use (&$failed): void {
            $failed = $failed || ! $ok;
            CLI::write(($ok ? '[OK] ' : '[PERIKSA] ') . $label, $ok ? 'green' : 'yellow');
        };
        $report(PHP_VERSION_ID >= 80200, 'PHP minimal 8.2');
        foreach (['intl', 'mbstring', 'fileinfo', 'mysqli'] as $extension) {
            $report(extension_loaded($extension), 'Ekstensi ' . $extension);
        }
        foreach (['cache', 'logs', 'session', 'uploads'] as $directory) {
            $report(is_dir(WRITEPATH . $directory) && is_writable(WRITEPATH . $directory), 'Direktori writable/' . $directory . ' tersedia dan dapat ditulis');
        }
        $public = realpath(FCPATH);
        $writable = realpath(WRITEPATH);
        $report($public !== false && $writable !== false && ! str_starts_with($writable, $public . DIRECTORY_SEPARATOR), 'Penyimpanan writable berada di luar public/');
        $report(! is_file(FCPATH . '.env'), 'Tidak ada .env di public/');
        if (ENVIRONMENT === 'production') {
            $report(str_starts_with(config('App')->baseURL, 'https://') && config('App')->forceGlobalSecureRequests, 'Produksi menggunakan baseURL HTTPS dan pengalihan HTTPS');
            $report(config('Cookie')->secure && config('Cookie')->httponly, 'Cookie produksi Secure dan HttpOnly');
            $report(! (bool) config('Database')->default['DBDebug'], 'Debug database produksi dinonaktifkan');
        }
        try {
            $db = db_connect();
            $tables = ['admins', 'companies', 'vendor_applications', 'vendor_products', 'vendor_documents', 'application_status_histories',
                'homepage_contents', 'products', 'product_categories', 'promos', 'services', 'company_profiles', 'admin_activity_logs'];
            foreach ($tables as $table) {
                $report($db->tableExists($table), 'Tabel ' . $table);
            }
            if ($db->tableExists('admins')) {
                $report($db->fieldExists('record_version', 'admins'), 'Migration versi record tersedia');
                $report($db->table('admins')->where('role', 'super_admin')->where('is_active', 1)->countAllResults() > 0, 'Super Admin aktif tersedia');
            }
        } catch (Throwable $error) {
            $report(false, 'Koneksi atau struktur database belum siap (periksa konfigurasi dan jalankan migrate)');
        }
        CLI::write('Batas SAPI saat ini: upload=' . ini_get('upload_max_filesize') . ', POST=' . ini_get('post_max_size') . ', files=' . ini_get('max_file_uploads'));
        CLI::write('Untuk web: upload >= 5M, POST >= 48M, max_file_uploads >= 24. Konfigurasi CLI dapat berbeda dari Apache/FPM.');
        CLI::write($failed ? 'Ada pemeriksaan instalasi yang perlu ditindaklanjuti.' : 'Pemeriksaan instalasi selesai.', $failed ? 'yellow' : 'green');

        return $failed ? EXIT_ERROR : EXIT_SUCCESS;
    }
}
```

## `app/Config/Filters.php`

```php
<?php

namespace Config;

use App\Filters\AdminAuthFilter;
use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;

class Filters extends BaseFilters
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>>
     *
     * [filter_name => classname]
     * or [filter_name => [classname1, classname2, ...]]
     */
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'adminAuth'     => AdminAuthFilter::class,
        'requestSafety' => \App\Filters\RequestSafety::class,
    ];

    /**
     * List of special required filters.
     *
     * The filters listed here are special. They are applied before and after
     * other kinds of filters, and always applied even if a route does not exist.
     *
     * Filters set by default provide framework functionality. If removed,
     * those functions will no longer work.
     *
     * @see https://codeigniter.com/user_guide/incoming/filters.html#provided-filters
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            'requestSafety',
            'forcehttps', // Force Global Secure Requests
            'pagecache',  // Web Page Caching
        ],
        'after' => [
            'requestSafety',
            'pagecache',   // Web Page Caching
            'performance', // Performance Metrics
        ],
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array{
     *     before: array<string, array{except: list<string>|string}>|list<string>,
     *     after: array<string, array{except: list<string>|string}>|list<string>
     * }
     */
    public array $globals = [
        'before' => [
            // 'honeypot',
            'csrf',
            // 'invalidchars',
        ],
        'after' => [
            // 'honeypot',
            // 'secureheaders',
            'toolbar' => ['except' => ['pengajuan-vendor', 'pengajuan-vendor/*', 'pengajuan-berhasil', 'cek-status', 'cek-status/*', 'admin', 'admin/*']],
        ],
    ];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'POST' => ['foo', 'bar']
     *
     * If you use this, you should disable auto-routing because auto-routing
     * permits any HTTP method to access a controller. Accessing the controller
     * with a method you don't expect could bypass the filter.
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [];
}
```

## `app/Config/Exceptions.php`

```php
<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Debug\ExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use Psr\Log\LogLevel;
use Throwable;

/**
 * Setup how the exception handler works.
 */
class Exceptions extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * LOG EXCEPTIONS?
     * --------------------------------------------------------------------------
     * If true, then exceptions will be logged
     * through Services::Log.
     *
     * Default: true
     */
    public bool $log = true;

    /**
     * --------------------------------------------------------------------------
     * DO NOT LOG STATUS CODES
     * --------------------------------------------------------------------------
     * Any status codes here will NOT be logged if logging is turned on.
     * By default, only 404 (Page Not Found) exceptions are ignored.
     *
     * @var list<int>
     */
    public array $ignoreCodes = [404];

    /**
     * --------------------------------------------------------------------------
     * Error Views Path
     * --------------------------------------------------------------------------
     * This is the path to the directory that contains the 'cli' and 'html'
     * directories that hold the views used to generate errors.
     *
     * Default: APPPATH.'Views/errors'
     */
    public string $errorViewPath = APPPATH . 'Views/errors';

    /**
     * --------------------------------------------------------------------------
     * HIDE FROM DEBUG TRACE
     * --------------------------------------------------------------------------
     * Any data that you would like to hide from the debug trace.
     * In order to specify 2 levels, use "/" to separate.
     * ex. ['server', 'setup/password', 'secret_token']
     *
     * @var list<string>
     */
    public array $sensitiveDataInTrace = [];

    /**
     * --------------------------------------------------------------------------
     * WHETHER TO THROW AN EXCEPTION ON DEPRECATED ERRORS
     * --------------------------------------------------------------------------
     * If set to `true`, DEPRECATED errors are only logged and no exceptions are
     * thrown. This option also works for user deprecations.
     */
    public bool $logDeprecations = true;

    /**
     * --------------------------------------------------------------------------
     * LOG LEVEL THRESHOLD FOR DEPRECATIONS
     * --------------------------------------------------------------------------
     * If `$logDeprecations` is set to `true`, this sets the log level
     * to which the deprecation will be logged. This should be one of the log
     * levels recognized by PSR-3.
     *
     * The related `Config\Logger::$threshold` should be adjusted, if needed,
     * to capture logging the deprecations.
     */
    public string $deprecationLogLevel = LogLevel::WARNING;

    /*
     * DEFINE THE HANDLERS USED
     * --------------------------------------------------------------------------
     * Given the HTTP status code, returns exception handler that
     * should be used to deal with this error. By default, it will run CodeIgniter's
     * default handler and display the error information in the expected format
     * for CLI, HTTP, or AJAX requests, as determined by is_cli() and the expected
     * response format.
     *
     * Custom handlers can be returned if you want to handle one or more specific
     * error codes yourself like:
     *
     *      if (in_array($statusCode, [400, 404, 500])) {
     *          return new \App\Libraries\MyExceptionHandler();
     *      }
     *      if ($exception instanceOf PageNotFoundException) {
     *          return new \App\Libraries\MyExceptionHandler();
     *      }
     */
    public function handler(int $statusCode, Throwable $exception): ExceptionHandlerInterface
    {
        return new \App\Debug\PrivateExceptionHandler($this);
    }
}
```

## `app/Config/App.php`

```php
<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class App extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * Base Site URL
     * --------------------------------------------------------------------------
     *
     * URL to your CodeIgniter root. Typically, this will be your base URL,
     * WITH a trailing slash:
     *
     * E.g., http://example.com/
     */
    public string $baseURL = 'http://localhost:8080/';

    /**
     * Allowed Hostnames in the Site URL other than the hostname in the baseURL.
     * If you want to accept multiple Hostnames, set this.
     *
     * E.g.,
     * When your site URL ($baseURL) is 'http://example.com/', and your site
     * also accepts 'http://media.example.com/' and 'http://accounts.example.com/':
     *     ['media.example.com', 'accounts.example.com']
     *
     * @var list<string>
     */
    public array $allowedHostnames = [];

    /**
     * --------------------------------------------------------------------------
     * Index File
     * --------------------------------------------------------------------------
     *
     * Typically, this will be your `index.php` file, unless you've renamed it to
     * something else. If you have configured your web server to remove this file
     * from your site URIs, set this variable to an empty string.
     */
    public string $indexPage = '';

    /**
     * --------------------------------------------------------------------------
     * URI PROTOCOL
     * --------------------------------------------------------------------------
     *
     * This item determines which server global should be used to retrieve the
     * URI string. The default setting of 'REQUEST_URI' works for most servers.
     * If your links do not seem to work, try one of the other delicious flavors:
     *
     *  'REQUEST_URI': Uses $_SERVER['REQUEST_URI']
     * 'QUERY_STRING': Uses $_SERVER['QUERY_STRING']
     *    'PATH_INFO': Uses $_SERVER['PATH_INFO']
     *
     * WARNING: If you set this to 'PATH_INFO', URIs will always be URL-decoded!
     */
    public string $uriProtocol = 'REQUEST_URI';

    /*
    |--------------------------------------------------------------------------
    | Allowed URL Characters
    |--------------------------------------------------------------------------
    |
    | This lets you specify which characters are permitted within your URLs.
    | When someone tries to submit a URL with disallowed characters they will
    | get a warning message.
    |
    | As a security measure you are STRONGLY encouraged to restrict URLs to
    | as few characters as possible.
    |
    | By default, only these are allowed: `a-z 0-9~%.:_-`
    |
    | Set an empty string to allow all characters -- but only if you are insane.
    |
    | The configured value is actually a regular expression character group
    | and it will be used as: '/\A[<permittedURIChars>]+\z/iu'
    |
    | DO NOT CHANGE THIS UNLESS YOU FULLY UNDERSTAND THE REPERCUSSIONS!!
    |
    */
    public string $permittedURIChars = 'a-z 0-9~%.:_\-';

    /**
     * --------------------------------------------------------------------------
     * Default Locale
     * --------------------------------------------------------------------------
     *
     * The Locale roughly represents the language and location that your visitor
     * is viewing the site from. It affects the language strings and other
     * strings (like currency markers, numbers, etc), that your program
     * should run under for this request.
     */
    public string $defaultLocale = 'en';

    /**
     * --------------------------------------------------------------------------
     * Negotiate Locale
     * --------------------------------------------------------------------------
     *
     * If true, the current Request object will automatically determine the
     * language to use based on the value of the Accept-Language header.
     *
     * If false, no automatic detection will be performed.
     */
    public bool $negotiateLocale = false;

    /**
     * --------------------------------------------------------------------------
     * Supported Locales
     * --------------------------------------------------------------------------
     *
     * If $negotiateLocale is true, this array lists the locales supported
     * by the application in descending order of priority. If no match is
     * found, the first locale will be used.
     *
     * IncomingRequest::setLocale() also uses this list.
     *
     * @var list<string>
     */
    public array $supportedLocales = ['en'];

    /**
     * --------------------------------------------------------------------------
     * Application Timezone
     * --------------------------------------------------------------------------
     *
     * The default timezone that will be used in your application to display
     * dates with the date helper, and can be retrieved through app_timezone()
     *
     * @see https://www.php.net/manual/en/timezones.php for list of timezones
     *      supported by PHP.
     */
    public string $appTimezone = 'UTC';

    /**
     * --------------------------------------------------------------------------
     * Default Character Set
     * --------------------------------------------------------------------------
     *
     * This determines which character set is used by default in various methods
     * that require a character set to be provided.
     *
     * @see http://php.net/htmlspecialchars for a list of supported charsets.
     */
    public string $charset = 'UTF-8';

    /**
     * --------------------------------------------------------------------------
     * Force Global Secure Requests
     * --------------------------------------------------------------------------
     *
     * If true, this will force every request made to this application to be
     * made via a secure connection (HTTPS). If the incoming request is not
     * secure, the user will be redirected to a secure version of the page
     * and the HTTP Strict Transport Security (HSTS) header will be set.
     */
    public bool $forceGlobalSecureRequests = (ENVIRONMENT === 'production');

    /**
     * --------------------------------------------------------------------------
     * Reverse Proxy IPs
     * --------------------------------------------------------------------------
     *
     * If your server is behind a reverse proxy, you must whitelist the proxy
     * IP addresses from which CodeIgniter should trust headers such as
     * X-Forwarded-For or Client-IP in order to properly identify
     * the visitor's IP address.
     *
     * You need to set a proxy IP address or IP address with subnets and
     * the HTTP header for the client IP address.
     *
     * Here are some examples:
     *     [
     *         '10.0.1.200'     => 'X-Forwarded-For',
     *         '192.168.5.0/24' => 'X-Real-IP',
     *     ]
     *
     * @var array<string, string>
     */
    public array $proxyIPs = [];

    /**
     * --------------------------------------------------------------------------
     * Content Security Policy
     * --------------------------------------------------------------------------
     *
     * Enables the Response's Content Secure Policy to restrict the sources that
     * can be used for images, scripts, CSS files, audio, video, etc. If enabled,
     * the Response object will populate default values for the policy from the
     * `ContentSecurityPolicy.php` file. Controllers can always add to those
     * restrictions at run time.
     *
     * For a better understanding of CSP, see these documents:
     *
     * @see http://www.html5rocks.com/en/tutorials/security/content-security-policy/
     * @see http://www.w3.org/TR/CSP/
     */
    public bool $CSPEnabled = false;
}
```

## `app/Config/Cookie.php`

```php
<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use DateTimeInterface;

class Cookie extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * Cookie Prefix
     * --------------------------------------------------------------------------
     *
     * Set a cookie name prefix if you need to avoid collisions.
     */
    public string $prefix = '';

    /**
     * --------------------------------------------------------------------------
     * Cookie Expires Timestamp
     * --------------------------------------------------------------------------
     *
     * Default expires timestamp for cookies. Setting this to `0` will mean the
     * cookie will not have the `Expires` attribute and will behave as a session
     * cookie.
     *
     * @var DateTimeInterface|int|string
     */
    public $expires = 0;

    /**
     * --------------------------------------------------------------------------
     * Cookie Path
     * --------------------------------------------------------------------------
     *
     * Typically will be a forward slash.
     */
    public string $path = '/';

    /**
     * --------------------------------------------------------------------------
     * Cookie Domain
     * --------------------------------------------------------------------------
     *
     * Set to `.your-domain.com` for site-wide cookies.
     */
    public string $domain = '';

    /**
     * --------------------------------------------------------------------------
     * Cookie Secure
     * --------------------------------------------------------------------------
     *
     * Cookie will only be set if a secure HTTPS connection exists.
     */
    public bool $secure = (ENVIRONMENT === 'production');

    /**
     * --------------------------------------------------------------------------
     * Cookie HTTPOnly
     * --------------------------------------------------------------------------
     *
     * Cookie will only be accessible via HTTP(S) (no JavaScript).
     */
    public bool $httponly = true;

    /**
     * --------------------------------------------------------------------------
     * Cookie SameSite
     * --------------------------------------------------------------------------
     *
     * Configure cookie SameSite setting. Allowed values are:
     * - None
     * - Lax
     * - Strict
     * - ''
     *
     * Alternatively, you can use the constant names:
     * - `Cookie::SAMESITE_NONE`
     * - `Cookie::SAMESITE_LAX`
     * - `Cookie::SAMESITE_STRICT`
     *
     * Defaults to `Lax` for compatibility with modern browsers. Setting `''`
     * (empty string) means default SameSite attribute set by browsers (`Lax`)
     * will be set on cookies. If set to `None`, `$secure` must also be set.
     *
     * @var ''|'Lax'|'None'|'Strict'
     */
    public string $samesite = 'Lax';

    /**
     * --------------------------------------------------------------------------
     * Cookie Raw
     * --------------------------------------------------------------------------
     *
     * This flag allows setting a "raw" cookie, i.e., its name and value are
     * not URL encoded using `rawurlencode()`.
     *
     * If this is set to `true`, cookie names should be compliant of RFC 2616's
     * list of allowed characters.
     *
     * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie#attributes
     * @see https://tools.ietf.org/html/rfc2616#section-2.2
     */
    public bool $raw = false;
}
```

## `app/Config/Security.php`

```php
<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Security extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * CSRF Protection Method
     * --------------------------------------------------------------------------
     *
     * Protection Method for Cross Site Request Forgery protection.
     *
     * @var string 'cookie' or 'session'
     */
    public string $csrfProtection = 'session';

    /**
     * --------------------------------------------------------------------------
     * CSRF Token Randomization
     * --------------------------------------------------------------------------
     *
     * Randomize the CSRF Token for added security.
     */
    public bool $tokenRandomize = false;

    /**
     * --------------------------------------------------------------------------
     * CSRF Token Name
     * --------------------------------------------------------------------------
     *
     * Token name for Cross Site Request Forgery protection.
     */
    public string $tokenName = 'csrf_test_name';

    /**
     * --------------------------------------------------------------------------
     * CSRF Header Name
     * --------------------------------------------------------------------------
     *
     * Header name for Cross Site Request Forgery protection.
     */
    public string $headerName = 'X-CSRF-TOKEN';

    /**
     * --------------------------------------------------------------------------
     * CSRF Cookie Name
     * --------------------------------------------------------------------------
     *
     * Cookie name for Cross Site Request Forgery protection.
     */
    public string $cookieName = 'csrf_cookie_name';

    /**
     * --------------------------------------------------------------------------
     * CSRF Expires
     * --------------------------------------------------------------------------
     *
     * Expiration time for Cross Site Request Forgery protection cookie.
     *
     * Defaults to two hours (in seconds).
     */
    public int $expires = 7200;

    /**
     * --------------------------------------------------------------------------
     * CSRF Regenerate
     * --------------------------------------------------------------------------
     *
     * Regenerate CSRF Token on every submission.
     */
    public bool $regenerate = true;

    /**
     * --------------------------------------------------------------------------
     * CSRF Redirect
     * --------------------------------------------------------------------------
     *
     * Redirect to previous page with error on failure.
     *
     * @see https://codeigniter4.github.io/userguide/libraries/security.html#redirection-on-failure
     */
    // Return the safe 403 page consistently; a redirect can hide a failed save.
    public bool $redirect = false;
}
```

## `app/Services/AdminSession.php`

```php
<?php

namespace App\Services;

use App\Models\AdminActivityModel;
use App\Models\AdminModel;
use Throwable;

class AdminSession
{
    private const KEY = 'jembermart_admin_auth';
    private const DUMMY_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

    public function current(): ?array
    {
        $auth = session()->get(self::KEY);
        $now = time();
        if ($auth === null) {
            return null;
        }

        $admin = $auth['expires'] > $now && $auth['last_activity'] + 1800 > $now
            ? model(AdminModel::class)->identity($auth['id'])
            : null;
        if ($admin === null || (int) $admin['session_version'] !== $auth['version'] || ! AdminModel::can($admin, 'dashboard')) {
            session()->remove(self::KEY);

            return null;
        }

        $auth['last_activity'] = $now;
        session()->set(self::KEY, $auth);

        return $admin;
    }

    public function authenticate(string $email, #[\SensitiveParameter] string $password): bool
    {
        $validEmail = strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        $admin = $validEmail ? model(AdminModel::class)->forLogin($email) : null;
        $validPassword = $password !== '' && strlen($password) <= 72 && ! str_contains($password, "\0");
        $matches = password_verify($validPassword ? $password : '', $admin['password_hash'] ?? self::DUMMY_HASH);

        if (! $matches || ! $validPassword || $admin === null || ! AdminModel::can($admin, 'dashboard')) {
            return false;
        }

        session()->regenerate(true);
        $now = time();
        session()->set(self::KEY, [
            'id' => (int) $admin['id'], 'version' => (int) $admin['session_version'],
            'last_activity' => $now, 'expires' => $now + 28800,
        ]);
        $this->record((int) $admin['id'], 'login', 'Masuk ke panel admin.');

        return true;
    }

    public function logout(): void
    {
        $admin = $this->current();
        session()->remove(self::KEY);
        session()->regenerate(true);
        if ($admin !== null) {
            $this->record((int) $admin['id'], 'logout', 'Keluar dari panel admin.');
        }
    }

    private function record(int $adminId, string $action, string $summary): void
    {
        try {
            $result = model(AdminActivityModel::class)->insert([
                'admin_id' => $adminId, 'action' => $action, 'entity_type' => 'admin_session', 'summary' => $summary,
            ]);
            if ($result === false) {
                log_message('error', 'Admin activity could not be saved.');
            }
        } catch (Throwable $error) {
            log_message('error', 'Admin activity could not be saved ({class}).', ['class' => $error::class]);
        }
    }
}
```

## `app/Services/AdminAccounts.php`

```php
<?php

namespace App\Services;

use App\Models\AdminModel;
use InvalidArgumentException;
use RuntimeException;

class AdminAccounts extends AdminWrite
{
    public function validate(#[\SensitiveParameter] array $input, bool $creating): array
    {
        $data = [];
        foreach (['name', 'email', 'role', 'is_active', 'password', 'password_confirm'] as $field) {
            $value = $input[$field] ?? ($field === 'is_active' ? '0' : '');
            $data[$field] = is_string($value) ? ($field === 'password' || $field === 'password_confirm' ? $value : trim($value)) : '';
        }
        $data['email'] = strtolower($data['email']);
        $rules = [
            'name' => ['label' => 'Nama', 'rules' => 'required|max_length[120]'],
            'email' => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[254]'],
            'role' => ['label' => 'Peran', 'rules' => 'required|in_list[' . implode(',', array_keys(AdminModel::ROLES)) . ']'],
            'is_active' => ['label' => 'Status aktif', 'rules' => 'required|in_list[0,1]'],
        ];
        $validation = service('validation', null, false);
        $validation->setRules($rules)->run($data);
        $errors = $validation->getErrors();
        if ($creating || $data['password'] !== '' || $data['password_confirm'] !== '') {
            if (mb_strlen($data['password']) < 12 || strlen($data['password']) > 72 || str_contains($data['password'], "\0")) {
                $errors['password'] = 'Gunakan kata sandi minimal 12 karakter dan maksimal 72 byte.';
            } elseif ($data['password'] !== $data['password_confirm']) {
                $errors['password_confirm'] = 'Konfirmasi kata sandi tidak sama.';
            }
        }
        unset($data['password_confirm']);

        return [$data, $errors];
    }

    public function save(#[\SensitiveParameter] array $data, ?int $id, int $version, int $actor): int
    {
        return $this->transaction(function () use ($data, $id, $version, $actor): int {
            // Serialize permission changes using active Super Admin rows.
            $builder = $this->db->table('admins')->select('id')->where('role', 'super_admin')->where('is_active', 1)->orderBy('id');
            $sql = $builder->getCompiledSelect();
            if ($this->db->DBDriver === 'MySQLi') {
                $sql .= ' FOR UPDATE';
            }
            $supers = $this->db->query($sql)->getResultArray();
            $old = $id === null ? null : $this->db->table('admins')->where('id', $id)->get()->getRowArray();
            if ($id !== null && $old === null) {
                throw new InvalidArgumentException('Akun tidak ditemukan.');
            }
            if ($this->db->table('admins')->where('email', $data['email'])->where('id !=', $id ?? 0)->countAllResults()) {
                throw new InvalidArgumentException('Email sudah digunakan akun lain.');
            }
            if ($id === $actor && ($data['role'] !== $old['role'] || (int) $data['is_active'] !== 1)) {
                throw new InvalidArgumentException('Peran dan status aktif akun sendiri tidak dapat diubah.');
            }
            if ($old !== null && $old['role'] === 'super_admin' && (int) $old['is_active'] === 1
                && ($data['role'] !== 'super_admin' || (int) $data['is_active'] !== 1) && count($supers) <= 1) {
                throw new InvalidArgumentException('Minimal satu Super Admin aktif harus tersedia.');
            }
            $password = $data['password'];
            unset($data['password']);
            if ($password !== '') {
                $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            }
            $now = gmdate('Y-m-d H:i:s');
            $data['updated_at'] = $now;
            if ($old === null) {
                if (! $this->db->table('admins')->insert($data + ['created_at' => $now])) {
                    throw new RuntimeException('Akun gagal dibuat.');
                }
                $id = (int) $this->db->insertID();
            } else {
                $data['session_version'] = (int) $old['session_version'] + 1;
                $data['record_version'] = $version + 1;
                $this->db->table('admins')->where('id', $id)->where('record_version', $version)->update($data);
                if ($this->db->affectedRows() !== 1) {
                    throw new InvalidArgumentException('Akun telah berubah. Muat ulang halaman sebelum menyimpan.');
                }
            }
            $this->audit($actor, $old === null ? 'create_admin' : 'update_admin', 'admins', $id, $old === null ? 'Akun admin ditambahkan.' : 'Akun admin diperbarui; sesi sebelumnya berakhir.');

            return $id;
        });
    }
}
```

## `app/Services/VendorSubmission.php`

```php
<?php

namespace App\Services;

use App\Models\VendorApplicationModel;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

class VendorSubmission
{
    public function __construct(
        private readonly BaseConnection $database,
        private readonly VendorFiles $files,
    ) {
    }

    public function submit(#[\SensitiveParameter] array $draft): array
    {
        $applications = new VendorApplicationModel($this->database);
        $hash = hash('sha256', $draft['id']);
        $previous = $applications->receiptBySubmissionKey($hash);
        if ($previous !== null) {
            return $this->receipt($draft, $previous);
        }

        $registration = 'JM-' . strtoupper(bin2hex(random_bytes(12)));
        $batch = bin2hex(random_bytes(16));
        $now = gmdate('Y-m-d H:i:s');
        $timestamps = ['created_at' => $now, 'updated_at' => $now];
        $committing = false;

        if (! $this->database->transBegin()) {
            throw new RuntimeException('Could not start the vendor submission transaction.');
        }

        try {
            $company = VendorForm::companyForStorage($draft['company']);
            $companyId = $this->insert('companies', $company + $timestamps);

            $applicationId = $this->insert('vendor_applications', [
                'company_id' => $companyId,
                'registration_number' => $registration,
                'submission_key_hash' => $hash,
                'revision_code_hash' => password_hash($draft['revision_code'], PASSWORD_DEFAULT),
                'status' => VendorApplicationModel::STATUS_PENDING,
                'submitted_at' => $now,
                'consented_at' => $now,
            ] + $timestamps);

            foreach ($draft['products'] as $product) {
                $photo = $product['photo'];
                $product = VendorForm::productForStorage($product);
                $productId = $this->insert('vendor_products', $product + ['application_id' => $applicationId] + $timestamps);
                $this->saveDocument($draft['id'], $batch, $applicationId, 'product_photo', $photo, $timestamps, $productId);
            }

            foreach ($draft['documents'] as $type => $file) {
                $this->saveDocument($draft['id'], $batch, $applicationId, $type, $file, $timestamps);
            }

            $this->insert('application_status_histories', [
                'application_id' => $applicationId,
                'actor_type' => 'vendor',
                'new_status' => VendorApplicationModel::STATUS_PENDING,
                'public_note' => 'Pengajuan diterima dan menunggu peninjauan.',
            ] + $timestamps);

            if (! $this->database->transStatus()) {
                throw new RuntimeException('Vendor submission transaction failed.');
            }
            $committing = true;
            if (! $this->database->transCommit()) {
                throw new RuntimeException('Could not confirm the vendor submission commit.');
            }
        } catch (Throwable $error) {
            try {
                $this->database->transRollback();
                $this->database->resetTransStatus();
            } finally {
                if (! $committing) {
                    $this->files->discardArchive($batch);
                }
            }

            $previous = $applications->receiptBySubmissionKey($hash);
            if ($previous !== null) {
                return $this->receipt($draft, $previous);
            }
            if ($committing) {
                $this->files->discardArchive($batch);
            }

            throw $error;
        }

        return ['id' => $draft['id'], 'registration_number' => $registration, 'revision_code' => $draft['revision_code']];
    }

    private function receipt(#[\SensitiveParameter] array $draft, #[\SensitiveParameter] array $existing): array
    {
        if (! password_verify($draft['revision_code'], $existing['revision_code_hash'])) {
            throw new RuntimeException('Vendor receipt cannot be recovered for this session.');
        }

        return [
            'id' => $draft['id'],
            'registration_number' => $existing['registration_number'],
            'revision_code' => $draft['revision_code'],
        ];
    }

    private function saveDocument(
        string $draft,
        string $batch,
        int $applicationId,
        string $type,
        array $file,
        array $timestamps,
        ?int $productId = null,
    ): void {
        $this->insert('vendor_documents', [
            'application_id' => $applicationId,
            'vendor_product_id' => $productId,
            'document_type' => $type,
            'storage_key' => $this->files->archive($draft, $batch, $file),
            'original_name' => $file['original_name'],
            'mime_type' => $file['mime_type'],
            'size_bytes' => $file['size_bytes'],
        ] + $timestamps);
    }

    private function insert(string $table, array $row): int
    {
        if (! $this->database->table($table)->insert($row)) {
            throw new RuntimeException("Could not insert vendor data into {$table}.");
        }

        return (int) $this->database->insertID();
    }
}
```

## `app/Services/VendorRevision.php`

```php
<?php

namespace App\Services;

use App\Models\VendorApplicationModel;
use CodeIgniter\Database\BaseConnection;
use Config\VendorPortal;
use RuntimeException;
use Throwable;

class VendorRevision
{
    public function __construct(
        private readonly BaseConnection $database,
        private readonly VendorFiles $files,
    ) {
    }

    public static function scope(?string $json): array
    {
        $data = json_decode($json ?? '', true, 8);
        $documents = is_array($data['documents'] ?? null) ? array_filter($data['documents'], 'is_string') : [];

        return [
            'company' => ($data['company'] ?? false) === true,
            'products' => ($data['products'] ?? false) === true,
            'documents' => array_values(array_intersect(array_keys(VendorPortal::DOCUMENTS), $documents)),
        ];
    }

    public static function hasTargets(array $scope): bool
    {
        return $scope['company'] || $scope['products'] || $scope['documents'] !== [];
    }

    public function createDraft(array $application, array $scope): array
    {
        $draft = [
            'id' => bin2hex(random_bytes(16)),
            'application_id' => (int) $application['id'],
            'version' => (int) $application['version'],
            'scope' => $scope,
            'company' => [],
            'products' => [],
            'documents' => [],
            'existing_documents' => [],
        ];

        if ($scope['company']) {
            $company = $this->database->table('companies')->where('id', $application['company_id'])->get()->getRowArray();
            if ($company === null) {
                throw new RuntimeException('The company for this application could not be loaded.');
            }
            $draft['company'] = $this->storedFields($company, VendorForm::COMPANY_FIELDS);
        }

        if ($scope['products']) {
            $products = $this->database->table('vendor_products')->where('application_id', $application['id'])
                ->where('removed_at', null)->orderBy('id')->get()->getResultArray();
            foreach ($products as $product) {
                $draft['products'][$product['id']] = $this->storedFields($product, VendorForm::PRODUCT_FIELDS)
                    + ['original_category_id' => (string) $product['category_id']];
            }
        }

        $documents = $this->database->table('vendor_documents')->select('id, vendor_product_id, document_type, original_name')
            ->where('application_id', $application['id'])->where('retired_at', null)->orderBy('id', 'DESC')->get()->getResultArray();
        foreach ($documents as $file) {
            $type = $file['document_type'];
            $productId = $file['vendor_product_id'];
            if ($type === 'product_photo' && isset($draft['products'][$productId])) {
                $draft['products'][$productId]['existing_photo'] ??= $file;
            } elseif ($productId === null && in_array($type, $scope['documents'], true)) {
                $draft['existing_documents'][$type] ??= $file;
            }
        }

        return $draft;
    }

    public function apply(array $application, #[\SensitiveParameter] array $draft): bool
    {
        $id = (int) $application['id'];
        $now = gmdate('Y-m-d H:i:s');
        $batch = bin2hex(random_bytes(16));
        $committing = false;

        if (! $this->database->transBegin()) {
            throw new RuntimeException('Could not start the revision transaction.');
        }

        try {
            $updated = $this->database->table('vendor_applications')->where('id', $id)
                ->where('version', $draft['version'])->where('status', VendorApplicationModel::STATUS_REVISION)
                ->update(['status' => VendorApplicationModel::STATUS_IN_REVIEW, 'version' => $draft['version'] + 1, 'updated_at' => $now]);
            if (! $updated) {
                throw new RuntimeException('Could not update the application status.');
            }
            if ($this->database->affectedRows() !== 1) {
                $this->database->transRollback();

                return false;
            }

            if ($draft['scope']['company']) {
                $company = VendorForm::companyForStorage($draft['company']);
                unset($company['email']);
                if (! $this->database->table('companies')->where('id', $application['company_id'])->update($company + ['updated_at' => $now])) {
                    throw new RuntimeException('Could not update company data.');
                }
            }

            foreach ($draft['products'] as $productId => $product) {
                $fields = VendorForm::productForStorage($product);
                if (! $this->database->table('vendor_products')->where('id', $productId)->where('application_id', $id)
                    ->where('removed_at', null)->update($fields + ['updated_at' => $now])) {
                    throw new RuntimeException('Could not update the vendor product.');
                }
                if (! empty($product['photo'])) {
                    $this->replaceDocument($id, (int) $productId, 'product_photo', $product['photo'], $product['existing_photo'] ?? null, $draft['id'], $batch, $now);
                }
            }

            foreach ($draft['scope']['documents'] as $type) {
                $this->replaceDocument($id, null, $type, $draft['documents'][$type], $draft['existing_documents'][$type] ?? null, $draft['id'], $batch, $now);
            }

            if (! $this->database->table('application_status_histories')->insert([
                'application_id' => $id,
                'actor_type' => 'vendor',
                'previous_status' => VendorApplicationModel::STATUS_REVISION,
                'new_status' => VendorApplicationModel::STATUS_IN_REVIEW,
                'public_note' => 'Perbaikan telah dikirim dan akan ditinjau kembali.',
                'created_at' => $now,
                'updated_at' => $now,
            ]) || ! $this->database->transStatus()) {
                throw new RuntimeException('Could not save the revision history.');
            }

            $committing = true;
            if (! $this->database->transCommit()) {
                throw new RuntimeException('Could not confirm the revision commit.');
            }
        } catch (Throwable $error) {
            try {
                $this->database->transRollback();
                $this->database->resetTransStatus();
            } finally {
                if (! $committing) {
                    $this->files->discardArchive($batch);
                }
            }

            throw $error;
        }

        return true;
    }

    private function replaceDocument(int $id, ?int $productId, string $type, array $file, ?array $old, string $draft, string $batch, string $now): void
    {
        if ($old !== null) {
            $retired = $this->database->table('vendor_documents')->where('id', $old['id'])
                ->where('application_id', $id)->where('retired_at', null)->update(['retired_at' => $now, 'updated_at' => $now]);
            if (! $retired || $this->database->affectedRows() !== 1) {
                throw new RuntimeException('Could not retire the previous document.');
            }
        }

        if (! $this->database->table('vendor_documents')->insert([
            'application_id' => $id,
            'vendor_product_id' => $productId,
            'supersedes_id' => $old['id'] ?? null,
            'document_type' => $type,
            'storage_key' => $this->files->archive($draft, $batch, $file),
            'original_name' => $file['original_name'],
            'mime_type' => $file['mime_type'],
            'size_bytes' => $file['size_bytes'],
            'created_at' => $now,
            'updated_at' => $now,
        ])) {
            throw new RuntimeException('Could not save the revised document.');
        }
    }

    private function storedFields(array $row, array $fields): array
    {
        return VendorForm::readFields(array_map(static fn ($value): string => (string) $value, array_intersect_key($row, $fields)), $fields);
    }
}
```

## `app/Views/errors/html/request_error.php`

```php
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title><?= esc($title) ?> | Jember Mart</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/public.css'), 'attr') ?>">
</head>
<body><main class="jm-container jm-section">
    <p>Jember Mart · <?= (int) $statusCode ?></p><h1><?= esc($title) ?></h1><p class="hero-lead"><?= esc($message) ?></p>
    <p><a class="text-link" href="<?= esc(site_url('pengajuan-vendor'), 'attr') ?>">Buka pengajuan vendor</a> · <a class="text-link" href="<?= esc(site_url('admin/login'), 'attr') ?>">Masuk admin</a> · <a class="text-link" href="<?= esc(site_url(), 'attr') ?>">Beranda</a></p>
</main></body>
</html>
```

## `public/.user.ini`

```ini
; PHP-FPM / FastCGI. For Apache mod_php set these values in php.ini.
upload_max_filesize = 5M
post_max_size = 48M
max_file_uploads = 24
max_input_vars = 2000
; Set expose_php = Off in the server's php.ini (PHP_INI_SYSTEM).
```

## `public/.htaccess`

```text
# Deny configuration dotfiles even when served by Apache.
<FilesMatch "^\.">
    Require all denied
</FilesMatch>

# Disable directory browsing
Options -Indexes

# ----------------------------------------------------------------------
# Rewrite engine
# ----------------------------------------------------------------------

# Turning on the rewrite engine is necessary for the following rules and features.
# FollowSymLinks must be enabled for this to work.
<IfModule mod_rewrite.c>
	Options +FollowSymlinks
	RewriteEngine On

	# If you installed CodeIgniter in a subfolder, you will need to
	# change the following line to match the subfolder you need.
	# http://httpd.apache.org/docs/current/mod/mod_rewrite.html#rewritebase
	# RewriteBase /

	# Redirect Trailing Slashes...
	RewriteCond %{REQUEST_FILENAME} !-d
	RewriteCond %{REQUEST_URI} (.+)/$
	RewriteRule ^ %1 [L,R=301]

	# Rewrite "www.example.com -> example.com"
	RewriteCond %{HTTPS} !=on
	RewriteCond %{HTTP_HOST} ^www\.(.+)$ [NC]
	RewriteRule ^ http://%1%{REQUEST_URI} [R=301,L]

	# Checks to see if the user is attempting to access a valid file,
	# such as an image or css document, if this isn't true it sends the
	# request to the front controller, index.php
	RewriteCond %{REQUEST_FILENAME} !-f
	RewriteCond %{REQUEST_FILENAME} !-d
	RewriteRule ^([\s\S]*)$ index.php/$1 [L,NC,QSA]

	# Ensure Authorization header is passed along
	RewriteCond %{HTTP:Authorization} .
	RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
</IfModule>

<IfModule !mod_rewrite.c>
	# If we don't have mod_rewrite installed, all 404's
	# can be sent to index.php, and everything works as normal.
	ErrorDocument 404 index.php
</IfModule>

# Disable server signature start
ServerSignature Off
# Disable server signature end
```

## `public/assets/js/admin.js`

```javascript
const passwordToggle = document.querySelector('[data-password-toggle]');
const password = document.querySelector('#admin-password');

if (passwordToggle && password) {
    passwordToggle.hidden = false;
    passwordToggle.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        passwordToggle.textContent = show ? 'Sembunyikan' : 'Tampilkan';
        passwordToggle.setAttribute('aria-pressed', String(show));
    });
}

const adminMenu = document.querySelector('[data-admin-menu]');
const sidebar = document.querySelector('#admin-sidebar');

document.querySelectorAll('[data-admin-submit]').forEach((form) => {
    const submitButtons = [...form.querySelectorAll('button[type="submit"]')];
    const captions = submitButtons.map((button) => button.textContent);
    form.addEventListener('submit', (event) => {
        if (form.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }
        form.setAttribute('aria-busy', 'true');
        submitButtons.forEach((button) => {
            button.disabled = true;
            button.textContent = 'Menyimpan…';
        });
    });
    window.addEventListener('pageshow', () => {
        form.removeAttribute('aria-busy');
        submitButtons.forEach((button, index) => {
            button.disabled = false;
            button.textContent = captions[index];
        });
    });
});

document.querySelectorAll('[data-image-input]').forEach((input) => {
    let previewUrl;
    input.addEventListener('change', () => {
        const preview = input.parentElement.querySelector('[data-image-preview]');
        const file = input.files[0];
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        preview.hidden = true;
        input.setCustomValidity('');
        if (!file) return;
        if (file.size > 3 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            input.setCustomValidity('Pilih JPG, PNG, atau WebP maksimal 3 MB.');
            input.reportValidity();
            return;
        }
        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.hidden = false;
    });
});

const reviewStatus = document.querySelector('[data-review-status]');
if (reviewStatus) {
    const updateReview = () => {
        const targets = document.querySelector('[data-revision-targets]');
        targets.hidden = reviewStatus.value !== 'needs_revision';
        targets.disabled = targets.hidden;
        document.querySelector('#public-note').required = ['needs_revision', 'rejected'].includes(reviewStatus.value);
    };
    reviewStatus.addEventListener('change', updateReview);
    updateReview();
}

const newPassword = document.querySelector('#new-password');
const confirmPassword = document.querySelector('#password-confirm');
if (newPassword && confirmPassword) {
    const checkPassword = () => confirmPassword.setCustomValidity(newPassword.value === confirmPassword.value ? '' : 'Konfirmasi kata sandi tidak sama.');
    newPassword.addEventListener('input', checkPassword);
    confirmPassword.addEventListener('input', checkPassword);
}

if (adminMenu && sidebar) {
    const mobile = window.matchMedia('(max-width: 800px)');
    const updateMenu = (open) => {
        adminMenu.hidden = !mobile.matches;
        adminMenu.setAttribute('aria-expanded', String(open));
        sidebar.hidden = mobile.matches && !open;
    };

    updateMenu(false);
    mobile.addEventListener('change', () => updateMenu(false));
    adminMenu.addEventListener('click', () => updateMenu(sidebar.hidden));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && mobile.matches && !sidebar.hidden) {
            updateMenu(false);
            adminMenu.focus();
        }
    });
}
```

## `scripts/start-local.ps1`

```powershell
param(
    [ValidateRange(1024, 65535)]
    [int] $Port = 8080,
    [string] $PhpPath,
    [string] $MysqlPath,
    [switch] $BootstrapAdmin
)

$ErrorActionPreference = 'Stop'
$projectPath = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path

if (-not $PhpPath) {
    $phpCommand = Get-Command php -CommandType Application -ErrorAction SilentlyContinue
    $PhpPath = if ($phpCommand) { $phpCommand.Source } else { 'C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe' }
}
if (-not (Test-Path -LiteralPath $PhpPath -PathType Leaf)) {
    throw 'PHP belum ditemukan. Jalankan dari terminal Laragon atau isi -PhpPath.'
}
& $PhpPath -r 'exit(PHP_VERSION_ID >= 80200 ? 0 : 1);'
if ($LASTEXITCODE -ne 0) { throw 'Pilih PHP 8.2 atau lebih baru di Laragon atau isi -PhpPath.' }

function Invoke-Spark {
    & $PhpPath spark @args
    if ($LASTEXITCODE -ne 0) { throw "Perintah Spark gagal dengan kode $LASTEXITCODE." }
}

Push-Location -LiteralPath $projectPath
try {
    if (-not (Test-Path -LiteralPath '.env' -PathType Leaf)) {
        if (-not $MysqlPath) {
            $mysqlCommand = Get-Command mysql -CommandType Application -ErrorAction SilentlyContinue
            $MysqlPath = if ($mysqlCommand) {
                $mysqlCommand.Source
            } else {
                Get-ChildItem -LiteralPath 'C:\laragon\bin\mysql' -Directory -ErrorAction SilentlyContinue |
                    ForEach-Object { Join-Path $_.FullName 'bin\mysql.exe' } |
                    Where-Object { Test-Path -LiteralPath $_ -PathType Leaf } |
                    Select-Object -First 1
            }
        }
        if (-not $MysqlPath -or -not (Test-Path -LiteralPath $MysqlPath -PathType Leaf)) {
            throw 'Klien MySQL belum ditemukan. Jalankan dari terminal Laragon atau isi -MysqlPath.'
        }
        & $MysqlPath --no-defaults --protocol=TCP --host=127.0.0.1 --port=3306 --user=root --execute='CREATE DATABASE IF NOT EXISTS jembermart CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;'
        if ($LASTEXITCODE -ne 0) {
            throw 'Aktifkan MySQL Laragon. Jika akun database memakai kata sandi atau port lain, buat database dan isi .env sesuai panduan Fase 2.'
        }
        Copy-Item -LiteralPath 'env' -Destination '.env'
    }

    Invoke-Spark migrate
    Invoke-Spark db:seed ContentSeeder

    if ($BootstrapAdmin) {
        $adminEmail = Read-Host 'Email Super Admin awal'
        $adminPassword = Read-Host 'Kata sandi (minimal 12 karakter)' -AsSecureString
        $secretPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($adminPassword)
        $oldEmail = [Environment]::GetEnvironmentVariable('jembermart.admin.email', 'Process')
        $oldPassword = [Environment]::GetEnvironmentVariable('jembermart.admin.password', 'Process')
        try {
            [Environment]::SetEnvironmentVariable('jembermart.admin.email', $adminEmail, 'Process')
            [Environment]::SetEnvironmentVariable('jembermart.admin.password', [Runtime.InteropServices.Marshal]::PtrToStringBSTR($secretPointer), 'Process')
            Invoke-Spark db:seed BootstrapAdminSeeder
        } finally {
            [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($secretPointer)
            $adminPassword.Dispose()
            [Environment]::SetEnvironmentVariable('jembermart.admin.email', $oldEmail, 'Process')
            [Environment]::SetEnvironmentVariable('jembermart.admin.password', $oldPassword, 'Process')
        }
    }

    $previousUrl = [Environment]::GetEnvironmentVariable('app.baseURL', 'Process')
    try {
        [Environment]::SetEnvironmentVariable('app.baseURL', "http://127.0.0.1:$Port/", 'Process')
        Write-Host "Website: http://127.0.0.1:$Port/"
        Write-Host "Login admin: http://127.0.0.1:$Port/admin/login"
        & $PhpPath -d variables_order=EGPCS -d upload_max_filesize=5M -d post_max_size=48M -d max_file_uploads=24 -d max_input_vars=2000 -d display_errors=0 -d display_startup_errors=0 -d expose_php=0 -S "127.0.0.1:$Port" -t public scripts/local-router.php
        if ($LASTEXITCODE -ne 0) { throw 'Server lokal gagal dijalankan. Pastikan port belum digunakan.' }
    } finally {
        [Environment]::SetEnvironmentVariable('app.baseURL', $previousUrl, 'Process')
    }
} finally {
    Pop-Location
}
```

## `scripts/local-router.php`

```php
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
```

## `scripts/test-admin-http.py`

```python
"""Run real HTTP/multipart tests against an isolated SQLite database on loopback.

Requires Python stdlib and PHP 8.2+ with sqlite3 available. Never changes .env.
Use --keep-server for browser QA; Ctrl+C stops it and removes disposable files.
"""
import argparse
import http.cookiejar
import html
import os
from pathlib import Path
import re
import shutil
import socket
import sqlite3
import subprocess
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser()
parser.add_argument('--php', default=r'C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe')
parser.add_argument('--port', type=int, default=8087)
parser.add_argument('--keep-server', action='store_true')
parser.add_argument('--production', action='store_true', help='Verify production error pages and CSP on isolated loopback QA.')
parser.add_argument('--cleanup', action='store_true', help='Remove leftover disposable files after an interrupted test run (stop its server first).')
args = parser.parse_args()
base = f'http://127.0.0.1:{args.port}/'
database = ROOT / 'build/admin-http-test.sqlite'
qa_writable = ROOT / 'build/admin-http-writable'
upload_root = qa_writable / 'uploads/media'
vendor_dir = qa_writable / 'uploads/vendor' / ('a' * 32)
vendor_file = vendor_dir / ('b' * 32 + '.png')
session_dir = qa_writable / 'session'
def cleanup():
    # Read exact media keys owned by this test database; never infer ownership
    # from changes in the shared upload directory while the test is running.
    if database.is_file():
        with sqlite3.connect(f'file:{database.as_posix()}?mode=ro', uri=True) as connection:
            if connection.execute("SELECT name FROM sqlite_master WHERE name='db_promos'").fetchone():
                for (key,) in connection.execute('SELECT banner_key FROM db_promos'):
                    if re.fullmatch(r'[a-f0-9]{32}\.(jpg|png|webp)', key or ''):
                        (upload_root / key).unlink(missing_ok=True)
        connection.close()
    vendor_file.unlink(missing_ok=True)
    if vendor_dir.exists() and not any(vendor_dir.iterdir()):
        vendor_dir.rmdir()
    database.unlink(missing_ok=True)
    (ROOT / 'build/admin-http-stop').unlink(missing_ok=True)
    # This exact disposable directory is the only recursive cleanup target.
    resolved = qa_writable.resolve()
    assert resolved == (ROOT / 'build/admin-http-writable').resolve() and ROOT.resolve() in resolved.parents
    if resolved.exists():
        shutil.rmtree(resolved)

if args.cleanup:
    with socket.socket() as probe:
        probe.bind(('127.0.0.1', args.port))
    cleanup()
    print('Disposable HTTP test files removed.')
    raise SystemExit(0)
database.parent.mkdir(exist_ok=True)
session_dir.mkdir(parents=True, exist_ok=True)
for folder in ['cache', 'logs', 'debugbar', 'uploads']:
    (qa_writable / folder).mkdir(exist_ok=True)
if database.exists() or vendor_file.exists():
    raise SystemExit('Disposable test path exists. Finish the previous test run before retrying.')
with socket.socket() as probe:
    probe.bind(('127.0.0.1', args.port))
env = os.environ.copy()
env.update({
    'CI_ENVIRONMENT': 'testing', 'database.tests.database': str(database),
    'database.tests.DBDriver': 'SQLite3', 'app.baseURL': base,
    'database.default.database': str(database), 'database.default.DBDriver': 'SQLite3', 'database.default.DBPrefix': 'db_',
    'session.savePath': str(session_dir),
})
flags = subprocess.CREATE_NO_WINDOW if os.name == 'nt' else 0
php = [args.php, '-d', 'extension=sqlite3', '-d', 'variables_order=EGPCS', '-d', 'upload_max_filesize=5M', '-d', 'post_max_size=48M', '-d', 'max_file_uploads=24', '-d', 'display_errors=0', '-d', 'display_startup_errors=0', '-d', 'expose_php=0']
server = None
log_file = open(ROOT / 'build/admin-http-server.log', 'w', encoding='utf-8')
jar = http.cookiejar.CookieJar()
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
anonymous = urllib.request.build_opener()

def request(path, data=None, headers=None, opener=client):
    req = urllib.request.Request(base + path, data=data, headers=headers or {})
    try:
        response = opener.open(req, timeout=10)
    except urllib.error.HTTPError as error:
        response = error
    body = response.read()
    return response.status, body, response.headers, response.url

def form(path, opener=client):
    status, body, _, _ = request(path, opener=opener)
    assert status == 200, (path, status)
    token = re.search(rb'name="csrf_test_name" value="([^"]+)"', body)
    assert token, path
    return {'csrf_test_name': token.group(1).decode()}

def post(path, fields, files=None, opener=client):
    if files is None:
        return request(path, urllib.parse.urlencode(fields).encode(), opener=opener)
    boundary = 'JemberMartHttpTestBoundary'
    parts = []
    for key, value in fields.items():
        parts += [f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode()]
    for key, (name, mime, content) in files.items():
        parts += [f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"; filename="{name}"\r\nContent-Type: {mime}\r\n\r\n'.encode(), content, b'\r\n']
    parts += [f'--{boundary}--\r\n'.encode()]
    return request(path, b''.join(parts), {'Content-Type': f'multipart/form-data; boundary={boundary}'}, opener=opener)

def hidden(body, name):
    found = re.search(rb'name="' + re.escape(name.encode()) + rb'" value="([^"]+)"', body)
    assert found, name
    return found.group(1).decode()

def database_row(query, values=()):
    with sqlite3.connect(database) as connection:
        connection.row_factory = sqlite3.Row
        result = connection.execute(query, values).fetchone()
    connection.close()
    return result

def vendor_journey():
    vendor = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    fields = form('pengajuan-vendor', vendor)
    status, body, _, url = post('pengajuan-vendor/mulai', fields, opener=vendor)
    assert status == 200 and url.endswith('/tahap/1')
    draft = hidden(body, 'draft_id')
    assert request('pengajuan-vendor/tahap/4', opener=vendor)[3].endswith('/tahap/1')
    assert post('pengajuan-vendor/tahap/1', form('pengajuan-vendor/tahap/1', vendor) | {'draft_id': draft}, opener=vendor)[0] == 422
    company = {'name': 'Usaha Integrasi <script>alert(1)</script>', 'business_type': 'Pangan', 'legal_form': 'CV', 'nib': '', 'npwp': '', 'address': 'Alamat uji awal', 'province': 'Jawa Timur', 'regency': 'Jember', 'district': 'Kaliwates', 'postal_code': '68131', 'contact_name': 'Kontak Integrasi', 'contact_title': 'Pemilik', 'phone': '081234567890', 'email': 'integrasi@example.test'}
    company_fields = {f'company[{key}]': value for key, value in company.items()}
    assert post('pengajuan-vendor/tahap/1', form('pengajuan-vendor/tahap/1', vendor) | company_fields | {'draft_id': draft}, opener=vendor)[3].endswith('/tahap/2')
    category = database_row("SELECT id FROM db_product_categories WHERE slug='makanan'")['id']
    def product(slot):
        values = {'name': f'Produk Integrasi {slot}', 'category_id': str(category), 'description': 'Deskripsi produk uji', 'brand': 'Merek Uji', 'offer_price': '12500.50', 'unit': 'pak', 'supply_capacity': '100 pak / bulan', 'additional_info': ''}
        return {f'products[{slot}][{key}]': value for key, value in values.items()}
    photo = vendor_file.read_bytes()
    status, body, _, _ = post('pengajuan-vendor/tahap/2', form('pengajuan-vendor/tahap/2', vendor) | product(0) | {'draft_id': draft, 'intent': 'add'}, {'products[0][photo]': ('produk0.png', 'image/png', photo)}, vendor)
    assert status == 200 and 'products[1][name]' in html.unescape(body.decode()), (status, re.findall(rb'class="vendor-(?:alert|error)"[^>]*>(.*?)<', body, re.S))
    staged = re.search(r'href="([^"]*/pengajuan-vendor/berkas/[a-f0-9]+)"', html.unescape(body.decode()))
    assert staged
    assert request(staged.group(1).removeprefix(base), opener=anonymous)[0] == 404
    fields = form('pengajuan-vendor/tahap/2', vendor) | product(0) | product(1) | {'draft_id': draft}
    assert post('pengajuan-vendor/tahap/2', fields, {'products[1][photo]': ('produk1.png', 'image/png', photo)}, vendor)[3].endswith('/tahap/3')
    assert post('pengajuan-vendor/tahap/3', form('pengajuan-vendor/tahap/3', vendor) | {'draft_id': draft, 'intent': 'back'}, opener=vendor)[3].endswith('/tahap/2')
    assert post('pengajuan-vendor/tahap/2', form('pengajuan-vendor/tahap/2', vendor) | product(0) | product(1) | {'draft_id': draft}, opener=vendor)[3].endswith('/tahap/3')
    assert post('pengajuan-vendor/tahap/3', form('pengajuan-vendor/tahap/3', vendor) | {'draft_id': draft}, opener=vendor)[0] == 422
    assert post('pengajuan-vendor/tahap/3', form('pengajuan-vendor/tahap/3', vendor) | {'draft_id': draft}, {'documents[ktp]': ('identitas-uji.png', 'image/png', photo)}, vendor)[3].endswith('/tahap/4')
    assert post('pengajuan-vendor/submit', form('pengajuan-vendor/tahap/4', vendor) | {'draft_id': draft}, opener=vendor)[0] == 422
    status, body, headers, url = post('pengajuan-vendor/submit', form('pengajuan-vendor/tahap/4', vendor) | {'draft_id': draft, 'consent': '1'}, opener=vendor)
    assert status == 200 and url.endswith('pengajuan-berhasil') and 'no-store' in headers['Cache-Control']
    registration = re.search(rb'id="registration-number">(JM-[A-F0-9]{24})', body).group(1).decode()
    revision_code = re.search(rb'id="revision-code">([A-F0-9]{32})', body).group(1).decode()
    assert post('pengajuan-vendor/submit', form('cek-status', vendor) | {'draft_id': draft, 'consent': '1'}, opener=vendor)[3].endswith('pengajuan-berhasil')
    row = database_row('SELECT id FROM db_vendor_applications WHERE registration_number=?', (registration,))
    app_id = row['id']
    assert database_row('SELECT COUNT(*) n FROM db_vendor_applications')['n'] == 2
    assert database_row('SELECT COUNT(*) n FROM db_vendor_products WHERE application_id=?', (app_id,))['n'] == 2
    assert post('cek-status', form('cek-status', vendor) | {'registration_number': registration, 'email': 'wrong@example.test'}, opener=vendor)[0] == 422
    assert post('cek-status', form('cek-status', vendor) | {'registration_number': registration, 'email': company['email']}, opener=vendor)[0] == 200
    detail = f'admin/pengajuan-vendor/detail/{app_id}'
    assert post(detail + '/status', form(detail) | {'version': '1', 'status': 'in_review'})[0] == 200
    assert post(detail + '/status', form(detail) | {'version': '2', 'status': 'needs_revision', 'public_note': 'Perbaiki alamat dan identitas', 'internal_note': 'INTERNAL_ONLY_9281', 'revision_company': '1', 'revision_documents[]': 'ktp'})[0] == 200
    assert b'INTERNAL_ONLY_9281' not in request('cek-status', opener=vendor)[1]
    assert post('cek-status/revisi', form('cek-status/revisi', vendor) | {'revision_code': '0' * 32}, opener=vendor)[0] == 422
    status, body, _, _ = post('cek-status/revisi', form('cek-status/revisi', vendor) | {'revision_code': revision_code}, opener=vendor)
    assert status == 200
    revision_draft = hidden(body, 'draft_id')
    company_fields['company[address]'] = 'Alamat hasil revisi'
    company_fields['company[email]'] = 'tampered@example.test'
    fields = form('cek-status/revisi', vendor) | company_fields | {'draft_id': revision_draft}
    assert post('cek-status/revisi/kirim', fields, {'documents[ktp]': ('identitas-revisi.png', 'image/png', photo)}, vendor)[0] == 200
    row = database_row('SELECT c.address,c.email,a.version,a.status FROM db_vendor_applications a JOIN db_companies c ON c.id=a.company_id WHERE a.id=?', (app_id,))
    assert row['version'] == 4 and row['status'] == 'in_review' and row['address'] == 'Alamat hasil revisi' and row['email'] == company['email']
    assert post(detail + '/status', form(detail) | {'version': '4', 'status': 'approved', 'public_note': 'Pengajuan disetujui'})[0] == 200
    status, body, _, _ = request('cek-status', opener=vendor)
    assert status == 200 and b'Disetujui' in body and b'INTERNAL_ONLY_9281' not in body and b'<script>alert(1)</script>' not in body
    assert database_row('SELECT COUNT(*) n FROM db_application_status_histories WHERE application_id=?', (app_id,))['n'] == 5
    assert database_row("SELECT COUNT(*) n FROM db_vendor_documents WHERE application_id=? AND document_type='ktp' AND retired_at IS NOT NULL", (app_id,))['n'] == 1
    print('PASS: full vendor journey: two products, back/forward, required files, consent, duplicate submit, tracking, scoped revision, approval, and private history.', flush=True)

def oversized_request():
    # A second disposable server uses a 1 MiB PHP limit so a real parser-limit
    # test needs only 2 MiB of transfer. The application ceiling is unit-tested.
    port = args.port + 1
    with socket.socket() as probe:
        probe.bind(('127.0.0.1', port))
    other_base = f'http://127.0.0.1:{port}/'
    other_env = server_env | {'JEMBERMART_HTTP_BASE': other_base}
    limited = subprocess.Popen(php + ['-d', 'post_max_size=1M', '-S', f'127.0.0.1:{port}', '-t', 'public', 'tests/_support/admin_http_router.php'], cwd=ROOT, env=other_env, stdout=log_file, stderr=log_file, creationflags=flags)
    try:
        for _ in range(60):
            try:
                urllib.request.urlopen(other_base + 'pengajuan-vendor', timeout=2).close()
                break
            except OSError:
                time.sleep(.1)
        req = urllib.request.Request(other_base + 'pengajuan-vendor/mulai', data=b'0' * (2 * 1024 * 1024), headers={'Content-Type': 'application/x-www-form-urlencoded'})
        try:
            urllib.request.urlopen(req, timeout=20)
            raise AssertionError('Oversize body was accepted')
        except urllib.error.HTTPError as error:
            assert error.code == 413 and b'Ukuran seluruh berkas' in error.read()
    finally:
        limited.terminate()
        limited.wait(timeout=10)

try:
    subprocess.run(php + ['tests/_support/admin_http_fixture.php'], cwd=ROOT, env=env, check=True, creationflags=flags)
    vendor_dir.mkdir(parents=True, exist_ok=True)
    vendor_file.write_bytes((ROOT / 'public/assets/images/jember-mart-icon.png').read_bytes())
    server_env = env | {'CI_ENVIRONMENT': 'development', 'JEMBERMART_HTTP_QA': '1', 'JEMBERMART_HTTP_BASE': base, 'JEMBERMART_HTTP_ENV': 'production' if args.production else 'development'}
    server = subprocess.Popen(php + ['-S', f'127.0.0.1:{args.port}', '-t', 'public', 'tests/_support/admin_http_router.php'], cwd=ROOT, env=server_env, stdout=log_file, stderr=log_file, creationflags=flags)
    for _ in range(60):
        try:
            if request('admin/login')[0] == 200:
                break
        except (OSError, urllib.error.URLError):
            time.sleep(.1)
    fields = form('admin/login') | {'email': 'http-test@example.test', 'password': 'DisposableTest!123'}
    session_before_login = [cookie.value for cookie in jar if cookie.name == 'ci_session']
    status, body, _, url = post('admin/login', fields)
    assert status == 200 and url.endswith('admin/dashboard'), (status, url)
    session_after_login = [cookie.value for cookie in jar if cookie.name == 'ci_session']
    assert session_before_login and session_after_login and session_before_login != session_after_login
    print('PASS: real login and dashboard.', flush=True)
    # Authenticated download and anonymous denial, using a harmless synthetic photo.
    doc = 'admin/pengajuan-vendor/detail/1/dokumen/1'
    status, content, headers, _ = request(doc)
    assert status == 200 and content == vendor_file.read_bytes()
    assert 'no-store' in headers.get('Cache-Control', '')
    assert request(doc, opener=anonymous)[3].endswith('admin/login')
    assert request('admin/pengajuan-vendor/detail/999/dokumen/1')[0] == 404
    print('PASS: private document authorization, ownership, and no-store.', flush=True)
    # Multipart upload, real move_uploaded_file(), and publication through media route.
    fields = form('admin/promo/tambah') | {'title': 'Promo Pengujian Lokal', 'slug': 'promo-pengujian-lokal', 'description': 'Konten sintetis pengujian.', 'starts_at': '2026-01-01T00:00', 'ends_at': '2030-01-01T00:00', 'is_active': '1', 'record_version': '1'}
    status, body, _, url = post('admin/promo/tambah', fields, {'banner_key': ('banner.png', 'image/png', vendor_file.read_bytes())})
    assert status == 200 and url.endswith('admin/promo'), (status, url)
    with sqlite3.connect(database) as connection:
        media = connection.execute("SELECT banner_key FROM db_promos WHERE slug='promo-pengujian-lokal'").fetchone()[0]
    connection.close()
    assert b'Promo Pengujian Lokal' in body and re.fullmatch(r'[a-f0-9]{32}\.png', media)
    assert request(f'media/promo/{media}', opener=anonymous)[0] == 200
    assert request('promo/promo-pengujian-lokal', opener=anonymous)[0] == 200
    # MIME spoofing and oversize uploads are rejected with a field error.
    fields = form('admin/layanan/tambah') | {'title': 'Tolak unggahan', 'slug': 'tolak-unggahan', 'description': 'Uji', 'display_order': '0', 'is_active': '1', 'record_version': '1'}
    assert post('admin/layanan/tambah', fields, {'image_key': ('fake.png', 'image/png', b'<?php echo 1;')})[0] == 422
    fields = form('admin/layanan/tambah') | {k: v for k, v in fields.items() if k != 'csrf_test_name'}
    assert post('admin/layanan/tambah', fields, {'image_key': ('large.png', 'image/png', vendor_file.read_bytes() + b'0' * (3 * 1024 * 1024))})[0] == 422
    print('PASS: multipart image publishing; MIME spoofing and oversize rejected.', flush=True)
    # Inactive media cannot be fetched publicly, but remains available in CMS.
    fields = form('admin/promo/edit/1') | {'title': 'Promo Pengujian Lokal', 'slug': 'promo-pengujian-lokal', 'description': 'Konten sintetis pengujian.', 'starts_at': '2026-01-01T00:00', 'ends_at': '2030-01-01T00:00', 'record_version': '1'}
    assert post('admin/promo/edit/1', fields)[0] == 200
    assert request(f'media/promo/{media}', opener=anonymous)[0] == 404
    assert request('admin/promo/gambar/1/banner_key')[0] == 200
    assert post('admin/layanan/tambah', {'title': 'Tanpa CSRF'})[0] == 403
    print('PASS: inactive media privacy and real HTTP CSRF denial.', flush=True)
    vendor_journey()
    # Error responses must not echo credentials or cookies, even in development.
    status, body, headers, _ = post('admin/login', {'email': 'http-test@example.test', 'password': 'DO_NOT_ECHO_4321'})
    assert status == 403 and b'DO_NOT_ECHO_4321' not in body and b'SYSTEMPATH' not in body
    assert headers['X-Content-Type-Options'] == 'nosniff' and 'no-store' in headers['Cache-Control']
    assert request('', opener=anonymous)[2]['X-Frame-Options'] == 'DENY'
    assert request('.user.ini', opener=anonymous)[0] == 404
    if args.production:
        assert "script-src 'self'" in headers['Content-Security-Policy']
    oversized_request()
    print('PASS: safe error pages, response security headers, and oversized request handling.', flush=True)
    attempts = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    for _ in range(6):
        assert post('admin/login', form('admin/login', attempts) | {'email': 'missing@example.test', 'password': 'WrongPassword!123'}, opener=attempts)[0] == 401
    status, _, headers, _ = post('admin/login', form('admin/login', attempts) | {'email': 'missing@example.test', 'password': 'WrongPassword!123'}, opener=attempts)
    assert status == 429 and headers['Retry-After'] == '300'
    print('PASS: login rotates the session ID; repeated failed logins are throttled.', flush=True)
    if args.keep_server:
        # Preserve only the isolated test session for browser layout QA.
        print(f'QA_READY {base} (test login: http-test@example.test / DisposableTest!123)', flush=True)
        while not (ROOT / 'build/admin-http-stop').exists():
            time.sleep(1)
except Exception:
    for log in (qa_writable / 'logs').glob('*.log'):
        shutil.copyfile(log, ROOT / 'build/admin-http-last-error.log')
    raise
finally:
    if server:
        server.terminate()
        server.wait(timeout=10)
    log_file.close()
    cleanup()
```

## `scripts/test-mysql.php`

```php
<?php

// Integration checks use a random, disposable MySQL schema. Existing schema,
// accounts, uploads, and .env are never changed by this runner.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
$root = dirname(__DIR__);
chdir($root);
require $root . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
$config = config(\Config\Database::class);
$settings = $config->default;
if ($settings['DBDriver'] !== 'MySQLi') {
    throw new RuntimeException('Local MySQL configuration is required.');
}
$settings['database'] = '';
$settings['DBPrefix'] = '';
$control = \Config\Database::connect($settings, false);
$schema = 'jembermart_qa_' . bin2hex(random_bytes(6));
$created = false;
$db = $other = null;
$checks = 0;
$check = static function (bool $result, string $label) use (&$checks): void {
    if (! $result) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    $checks++;
};

try {
    if (! $control->query('CREATE DATABASE `' . $schema . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci')) {
        throw new RuntimeException('Could not create the disposable schema.');
    }
    $created = true;
    $settings['database'] = $schema;
    $settings['DBPrefix'] = 'qa_';
    $config->tests = $settings;
    $db = \Config\Database::connect($settings, false);
    $runner = service('migrations', null, $db, false)->setNamespace('App');
    $check($runner->latest(), 'all application migrations');
    $check($db->fieldExists('record_version', 'admins'), 'record versions');
    $seed = new \App\Database\Seeds\ContentSeeder($config, $db);
    $seed->run();
    $seed->run();
    $check($db->table('product_categories')->countAllResults() === 3, 'idempotent categories');
    $check($db->table('homepage_contents')->countAllResults() === 2, 'idempotent homepage');
    $now = gmdate('Y-m-d H:i:s');
    $db->table('admins')->insert(['name' => 'QA Super', 'email' => 'qa@example.test', 'role' => 'super_admin', 'is_active' => 1,
        'password_hash' => password_hash('DisposableTest!123', PASSWORD_DEFAULT), 'created_at' => $now, 'updated_at' => $now]);
    $admin = (int) $db->insertID();
    $accounts = new \App\Services\AdminAccounts($db);
    $secondData = ['name' => 'QA Second', 'email' => 'second@example.test', 'role' => 'super_admin', 'is_active' => '1', 'password' => 'DisposableTest!456'];
    $second = $accounts->save($secondData, null, 1, $admin);
    $check(password_verify('DisposableTest!456', $db->table('admins')->where('id', $second)->get()->getRowArray()['password_hash']), 'password hashing');
    $secondData['role'] = 'reviewer';
    $secondData['password'] = '';
    $accounts->save($secondData, $second, 1, $admin);
    $check((int) $db->table('admins')->where('id', $second)->get()->getRowArray()['session_version'] === 2, 'session revocation');
    try {
        $accounts->save(['name' => 'QA Super', 'email' => 'qa@example.test', 'role' => 'reviewer', 'is_active' => '1', 'password' => ''], $admin, 1, $second);
        throw new RuntimeException('Last Super Admin changed');
    } catch (InvalidArgumentException) {
        $check(true, 'last active Super Admin protection');
    }
    $db->table('companies')->insert(['name' => 'QA Company', 'business_type' => 'Pangan', 'legal_form' => 'CV', 'address' => 'Alamat Uji',
        'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates', 'postal_code' => '68131', 'contact_name' => 'QA',
        'contact_title' => 'Pemilik', 'phone' => '081234567890', 'email' => 'company@example.test', 'created_at' => $now, 'updated_at' => $now]);
    $company = $db->insertID();
    $db->table('vendor_applications')->insert(['company_id' => $company, 'registration_number' => 'JM-' . str_repeat('B', 24),
        'submission_key_hash' => hash('sha256', $schema), 'revision_code_hash' => password_hash('qa', PASSWORD_DEFAULT),
        'status' => 'pending_review', 'submitted_at' => $now, 'consented_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
    $application = (int) $db->insertID();
    $review = new \App\Services\AdminVendorReview($db);
    try {
        $review->change($application, 1, 'in_review', '', '', [], 999999);
        throw new RuntimeException('Invalid actor accepted');
    } catch (\CodeIgniter\Database\Exceptions\DatabaseException|RuntimeException $error) {
        $row = $db->table('vendor_applications')->where('id', $application)->get()->getRowArray();
        $check($row['status'] === 'pending_review' && (int) $row['version'] === 1, 'status rollback on history FK failure');
    }
    $review->change($application, 1, 'in_review', 'Ditinjau', '', [], $admin);
    try {
        $review->change($application, 1, 'approved', '', '', [], $admin);
        throw new RuntimeException('Stale form accepted');
    } catch (InvalidArgumentException) {
        $check(true, 'optimistic locking');
    }
    $review->change($application, 2, 'needs_revision', 'Perbaiki alamat', 'Internal', ['company' => true], $admin);
    $model = new \App\Models\VendorApplicationModel($db);
    $scope = \App\Services\VendorRevision::scope($model->lastRevisionRequest($application)['revision_targets']);
    $check($scope['company'], 'MySQL JSON revision scope');
    $check(! str_contains(json_encode($model->publicTimeline($application)), 'Internal'), 'public/internal note separation');
    $content = new \App\Services\AdminContent($db);
    $id = $content->save('layanan', ['title' => 'QA service', 'slug' => 'qa-service', 'description' => 'QA', 'is_active' => 1], null, 1, $admin);
    $check(count((new \App\Models\PublicContentModel($db))->services()) === 1, 'content publication');
    $content->delete('layanan', $id, 1, $admin);
    $check((new \App\Models\PublicContentModel($db))->services() === [], 'content delete');
    // Verify real InnoDB row locks using a second independent connection.
    $other = \Config\Database::connect($settings, false);
    $other->query('SET SESSION innodb_lock_wait_timeout = 1');
    $db->transBegin();
    $db->query('SELECT id FROM ' . $db->prefixTable('admins') . ' WHERE id = ? FOR UPDATE', [$admin]);
    try {
        $other->table('admins')->where('id', $admin)->update(['name' => 'Must wait']);
        throw new RuntimeException('Concurrent write bypassed lock');
    } catch (\CodeIgniter\Database\Exceptions\DatabaseException $error) {
        $check(str_contains($error->getMessage(), 'Lock wait timeout'), 'InnoDB row lock across connections');
    } finally {
        $db->transRollback();
    }
    fwrite(STDOUT, "PASS: {$checks} MySQL integration checks.\n");
} finally {
    $other?->close();
    $db?->close();
    if ($created && preg_match('/\Ajembermart_qa_[a-f0-9]{12}\z/', $schema) === 1) {
        $control->query('DROP DATABASE `' . $schema . '`');
        fwrite(STDOUT, "Disposable MySQL schema removed.\n");
    }
    $control->close();
}
```

## `tests/_support/admin_http_fixture.php`

```php
<?php

// Fixture for scripts/test-admin-http.py. Refuse to touch the configured local database.
$root = dirname(__DIR__, 2);
$database = getenv('database.tests.database');
if (getenv('CI_ENVIRONMENT') !== 'testing' || $database === false
    || str_replace('\\', '/', $database) !== str_replace('\\', '/', $root . '/build/admin-http-test.sqlite')) {
    throw new RuntimeException('Use the isolated HTTP test runner.');
}
foreach (getenv() as $key => $value) {
    if (str_starts_with($key, 'database.') || str_starts_with($key, 'app.') || str_starts_with($key, 'session.')) {
        $_ENV[$key] = $_SERVER[$key] = $value;
    }
}
define('WRITEPATH', $root . '/build/admin-http-writable/');
require $root . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
$db = db_connect('tests');
if ($db->DBDriver !== 'SQLite3' || str_replace('\\', '/', $db->database) !== str_replace('\\', '/', $database)) {
    throw new RuntimeException('Database isolation failed.');
}
service('migrations', null, $db, false)->setNamespace('App')->latest();
\Config\Database::seeder('tests')->call(\App\Database\Seeds\ContentSeeder::class);
$now = gmdate('Y-m-d H:i:s');
$db->table('admins')->insert([
    'name' => 'Admin Pengujian', 'email' => 'http-test@example.test',
    'password_hash' => password_hash('DisposableTest!123', PASSWORD_DEFAULT),
    'role' => 'super_admin', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
]);
// A sample application exercises private document access and the review form.
$db->table('companies')->insert([
    'name' => 'Perusahaan Uji Lokal', 'business_type' => 'Makanan', 'legal_form' => 'CV', 'address' => 'Alamat pengujian',
    'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates', 'postal_code' => '68131',
    'contact_name' => 'Kontak Uji', 'contact_title' => 'Pemilik', 'phone' => '081234567890', 'email' => 'vendor-test@example.test',
    'created_at' => $now, 'updated_at' => $now,
]);
$companyId = $db->insertID();
$db->table('vendor_applications')->insert([
    'company_id' => $companyId, 'registration_number' => 'JM-' . str_repeat('A', 24),
    'submission_key_hash' => hash('sha256', 'http-test'), 'revision_code_hash' => password_hash('test-revision', PASSWORD_DEFAULT),
    'status' => 'in_review', 'submitted_at' => $now, 'consented_at' => $now, 'created_at' => $now, 'updated_at' => $now,
]);
$application = $db->insertID();
$category = $db->table('product_categories')->where('slug', 'makanan')->get()->getRowArray();
$db->table('vendor_products')->insert([
    'application_id' => $application, 'category_id' => $category['id'], 'name' => 'Produk Uji', 'description' => 'Contoh produk untuk pengujian lokal.',
    'brand' => 'Merek Uji', 'offer_price' => '15000', 'unit' => 'pak', 'supply_capacity' => '100 pak per bulan',
    'created_at' => $now, 'updated_at' => $now,
]);
$product = $db->insertID();
$db->table('vendor_documents')->insert([
    'application_id' => $application, 'vendor_product_id' => $product, 'document_type' => 'product_photo',
    'storage_key' => str_repeat('a', 32) . '/' . str_repeat('b', 32) . '.png', 'original_name' => 'foto-produk-uji.png',
    'mime_type' => 'image/png', 'size_bytes' => filesize($root . '/public/assets/images/jember-mart-icon.png'),
    'created_at' => $now, 'updated_at' => $now,
]);
echo "HTTP fixture ready.\n";
```

## `tests/_support/admin_http_router.php`

```php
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
```

## `tests/unit/RequestSafetyTest.php`

```php
<?php

use App\Filters\RequestSafety;
use CodeIgniter\Test\CIUnitTestCase;

final class RequestSafetyTest extends CIUnitTestCase
{
    public function testPhpLimitsAndUnlimitedValues(): void
    {
        foreach (['48M' => 48 * 1024 * 1024, '5m' => 5 * 1024 * 1024, '2G' => 2 * 1024 ** 3, '512K' => 512 * 1024, '0' => 0, '-1' => 0, '1024' => 1024] as $value => $expected) {
            $this->assertSame($expected, RequestSafety::iniBytes((string) $value));
        }
    }

    public function testOversizedBodyIsRejectedBeforeCsrfOrDatabase(): void
    {
        $request = service('request');
        $request->setMethod('POST');
        $request->setHeader('Content-Length', (string) (RequestSafety::MAX_REQUEST_BYTES + 1));
        $response = (new RequestSafety())->before($request);
        $this->assertSame(413, $response->getStatusCode());
        $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
        $this->assertStringContainsString('Unggahan terlalu besar', $response->getBody());
    }

    public function testPrivatePathsAndResponseHeaders(): void
    {
        foreach (['/admin/login', '/cek-status', '/pengajuan-vendor/tahap/1', '/pengajuan-berhasil'] as $path) {
            $request = new \CodeIgniter\HTTP\IncomingRequest(new \Config\App(), new \CodeIgniter\HTTP\URI('http://example.com' . $path), null, new \CodeIgniter\HTTP\UserAgent());
            $this->assertTrue(RequestSafety::privatePath($request));
            $response = RequestSafety::protect($request, service('response', null, false));
            $this->assertSame('DENY', $response->getHeaderLine('X-Frame-Options'));
            $this->assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
            $this->assertStringContainsString('noindex', $response->getHeaderLine('X-Robots-Tag'));
            $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
        }
    }
}
```

## `tests/feature/AdminManagementTest.php`

```php
<?php

use App\Database\Seeds\ContentSeeder;
use App\Models\AdminVendorModel;
use App\Models\PublicContentModel;
use App\Models\VendorApplicationModel;
use App\Services\AdminAccounts;
use App\Services\AdminContent;
use App\Services\AdminVendorReview;
use App\Services\VendorFiles;
use App\Services\VendorRevision;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\VendorPortal;

final class AdminManagementTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;

    private int $super;
    private int $reviewer;
    private int $editor;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        $now = gmdate('Y-m-d H:i:s');
        foreach (['super_admin' => 'super', 'reviewer' => 'reviewer', 'content_editor' => 'editor'] as $role => $property) {
            $this->db->table('admins')->insert([
                'name' => $property, 'email' => $property . '@example.test',
                'password_hash' => password_hash('TestPassword!123', PASSWORD_DEFAULT, ['cost' => 4]),
                'role' => $role, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->{$property} = (int) $this->db->insertID();
        }
    }

    private function auth(int $id, array $extra = []): self
    {
        return $this->withSession($extra + ['jembermart_admin_auth' => [
            'id' => $id, 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600,
        ]]);
    }

    private function submitAs(int $admin, string $url, array $data): \CodeIgniter\Test\TestResponse
    {
        $hash = csrf_hash();

        return $this->auth($admin, [csrf_token() => $hash])->post($url, $data + [csrf_token() => $hash]);
    }

    private function application(string $status = 'pending_review'): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('companies')->insert([
            'name' => 'Usaha Uji <script>alert(1)</script>', 'business_type' => 'Pangan', 'legal_form' => 'CV',
            'address' => 'Alamat uji', 'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates', 'postal_code' => '68131',
            'contact_name' => 'Kontak Uji', 'contact_title' => 'Pemilik', 'phone' => '081234567890', 'email' => 'vendor@example.test',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $company = $this->db->insertID();
        $this->db->table('vendor_applications')->insert([
            'company_id' => $company, 'registration_number' => 'JM-' . strtoupper(bin2hex(random_bytes(12))),
            'submission_key_hash' => hash('sha256', random_bytes(32)), 'revision_code_hash' => password_hash('code', PASSWORD_DEFAULT, ['cost' => 4]),
            'status' => $status, 'submitted_at' => $now, 'consented_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    public function testEveryAdminModuleRendersWithRealDatabase(): void
    {
        $id = $this->application();
        foreach (['dashboard', 'pengajuan-vendor', 'pengajuan-vendor/detail/' . $id, 'admin-users', 'admin-users/tambah', 'admin-users/edit/' . $this->reviewer] as $path) {
            $this->auth($this->super)->get('admin/' . $path)->assertStatus(200);
        }
        foreach (\Config\AdminContent::RESOURCES as $resource => $definition) {
            $this->auth($this->super)->get('admin/' . $resource)->assertStatus(200);
            $result = $this->auth($this->super)->get('admin/' . $resource . '/tambah');
            $result->assertStatus($resource === 'tentang' ? 303 : 200);
            $row = $this->db->table($definition['table'])->get()->getRowArray();
            if ($row !== null) {
                $this->auth($this->super)->get('admin/' . $resource . '/edit/' . $row['id'])->assertStatus(200);
                if ($resource !== 'tentang') {
                    $this->auth($this->super)->get('admin/' . $resource . '/hapus/' . $row['id'])->assertStatus(200);
                }
            }
        }
        $body = $this->auth($this->reviewer)->get('admin/pengajuan-vendor/detail/' . $id)->getBody();
        $this->assertStringContainsString('&lt;script&gt;', $body);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $body);
    }

    public function testRoleFiltersProtectReadWriteAndDocumentRoutes(): void
    {
        $id = $this->application();
        $this->withSession([])->get('admin/pengajuan-vendor')->assertRedirectTo(url_to('admin.login'));
        foreach (['homepage', 'promo', 'produk', 'kategori', 'layanan', 'tentang', 'admin-users'] as $path) {
            $this->auth($this->reviewer)->get('admin/' . $path)->assertStatus(403);
            $this->submitAs($this->reviewer, 'admin/' . $path . '/tambah', [])->assertStatus(403);
        }
        $this->auth($this->editor)->get('admin/pengajuan-vendor')->assertStatus(403);
        $this->auth($this->editor)->get('admin/pengajuan-vendor/detail/' . $id . '/dokumen/1')->assertStatus(403);
        $this->submitAs($this->editor, 'admin/pengajuan-vendor/detail/' . $id . '/status', ['version' => '1', 'status' => 'in_review'])->assertStatus(403);
        $this->auth($this->editor)->get('admin/admin-users')->assertStatus(403);
    }

    public function testCsrfBlocksWritesWithoutToken(): void
    {
        $this->assertSame(1, $this->db->table('services')->countAllResults());
        $this->expectException(\CodeIgniter\Security\Exceptions\SecurityException::class);
        $this->auth($this->editor)->post('admin/layanan/tambah', ['title' => 'Tanpa token']);
    }

    public function testContentCrudPublishesAndRemovesPublicService(): void
    {
        $input = ['title' => 'Layanan Uji', 'slug' => 'layanan-uji', 'description' => 'Deskripsi uji', 'icon_name' => 'bi-shop', 'display_order' => '2', 'is_active' => '1', 'record_version' => '1'];
        $this->submitAs($this->editor, 'admin/layanan/tambah', $input)->assertStatus(303);
        $row = $this->db->table('services')->where('slug', 'layanan-uji')->get()->getRowArray();
        $this->assertNotNull($row);
        $this->assertCount(1, (new PublicContentModel($this->db))->services());
        $this->withSession([])->get('layanan')->assertSee('Layanan Uji');
        $input['title'] = 'Layanan Diperbarui';
        $input['is_active'] = '0';
        $this->submitAs($this->editor, 'admin/layanan/edit/' . $row['id'], $input)->assertStatus(303);
        $this->assertSame([], (new PublicContentModel($this->db))->services());
        $this->submitAs($this->editor, 'admin/layanan/hapus/' . $row['id'], ['record_version' => '2'])->assertStatus(303);
        $this->assertNull($this->db->table('services')->where('id', $row['id'])->get()->getRowArray());
        $this->assertSame(3, $this->db->table('admin_activity_logs')->where('entity_type', 'services')->countAllResults());
    }

    public function testContentValidationRejectsUnsafeLinksDuplicatesAndInvalidDates(): void
    {
        $service = new AdminContent($this->db);
        [, $errors] = $service->validate('homepage', ['section_key' => 'hero', 'item_key' => 'main', 'title' => 'Hero', 'display_order' => '0', 'cta_label' => 'Klik', 'cta_url' => 'javascript:alert(1)'], null);
        $this->assertArrayHasKey('cta_url', $errors);
        $this->assertArrayHasKey('item_key', $errors);
        [, $errors] = $service->validate('promo', ['title' => 'Promo', 'slug' => 'promo', 'description' => 'Uji', 'starts_at' => '2026-11-13T12:00', 'ends_at' => '2026-11-12T12:00'], null);
        $this->assertArrayHasKey('ends_at', $errors);
        $this->submitAs($this->editor, 'admin/promo/tambah', ['title' => 'Promo'])->assertStatus(422);
        $this->submitAs($this->editor, 'admin/produk/tambah', ['name' => ['invalid']])->assertStatus(422);
    }

    public function testStaleContentUpdateAndReferencedCategoryDeleteAreRejected(): void
    {
        $row = $this->db->table('services')->get()->getRowArray();
        $service = new AdminContent($this->db);
        $service->save('layanan', ['title' => 'Versi terbaru'], $row, 1, $this->editor);
        try {
            $service->save('layanan', ['title' => 'Versi lama'], $row, 1, $this->editor);
            $this->fail('Stale update accepted');
        } catch (InvalidArgumentException) {
            $this->assertSame('Versi terbaru', $this->db->table('services')->where('id', $row['id'])->get()->getRowArray()['title']);
        }
        $category = $this->db->table('product_categories')->where('slug', 'lainnya')->get()->getRowArray();
        $this->expectException(InvalidArgumentException::class);
        $service->delete('kategori', (int) $category['id'], 1, $this->editor);
    }

    public function testReviewRevisionAndVendorResubmissionShareHistory(): void
    {
        $id = $this->application();
        $review = new AdminVendorReview($this->db);
        $review->change($id, 1, 'in_review', 'Mulai ditinjau', 'Rahasia internal', [], $this->reviewer);
        $review->change($id, 2, 'needs_revision', 'Perbaiki alamat', 'Catatan internal rahasia', ['company' => true], $this->reviewer);
        $application = (new VendorApplicationModel($this->db))->trackingById($id);
        $request = (new VendorApplicationModel($this->db))->lastRevisionRequest($id);
        $scope = VendorRevision::scope($request['revision_targets']);
        $this->assertTrue($scope['company']);
        $revision = new VendorRevision($this->db, new VendorFiles(new VendorPortal()));
        $draft = $revision->createDraft($application, $scope);
        $draft['company']['address'] = 'Alamat diperbaiki';
        $this->assertTrue($revision->apply($application, $draft));
        $record = $this->db->table('vendor_applications')->where('id', $id)->get()->getRowArray();
        $this->assertSame('in_review', $record['status']);
        $this->assertSame(4, (int) $record['version']);
        $review->change($id, 4, 'approved', 'Selamat bergabung', '', [], $this->reviewer);
        $timeline = (new VendorApplicationModel($this->db))->publicTimeline($id);
        $this->assertCount(4, $timeline);
        $this->assertStringNotContainsString('internal', json_encode($timeline));
        $this->auth($this->reviewer)->get('admin/pengajuan-vendor/detail/' . $id)->assertSee('Catatan internal rahasia');
        $this->withSession(['vendor_tracking_access' => ['application_id' => $id, 'expires_at' => time() + 300]])->get('cek-status')->assertDontSee('Catatan internal rahasia');
    }

    public function testReviewRejectsInvalidTransitionsAndStaleVersions(): void
    {
        $id = $this->application();
        $review = new AdminVendorReview($this->db);
        foreach ([[1, 'approved', 'Ok', []], [1, 'needs_revision', '', []]] as [$version, $status, $note, $scope]) {
            try {
                $review->change($id, $version, $status, $note, '', $scope, $this->reviewer);
                $this->fail('Invalid transition accepted');
            } catch (InvalidArgumentException) {
                $this->assertSame(0, $this->db->table('application_status_histories')->countAllResults());
            }
        }
        $review->change($id, 1, 'in_review', '', '', [], $this->reviewer);
        try {
            $review->change($id, 1, 'rejected', 'Alasan', '', [], $this->reviewer);
            $this->fail('Stale version accepted');
        } catch (InvalidArgumentException) {
            $this->assertSame(1, $this->db->table('application_status_histories')->countAllResults());
            $this->assertSame(1, $this->db->table('admin_activity_logs')->where('entity_type', 'vendor_application')->countAllResults());
        }
    }

    public function testReviewPostAndWibDateFilters(): void
    {
        $id = $this->application();
        $this->submitAs($this->reviewer, 'admin/pengajuan-vendor/detail/' . $id . '/status', ['version' => '1', 'status' => 'in_review'])->assertStatus(303);
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
        $model = new AdminVendorModel($this->db);
        $this->assertSame(1, $model->listing(['q' => 'Usaha Uji', 'status' => 'in_review', 'from' => $today, 'to' => $today], 1)['total']);
        $this->assertSame(0, $model->listing(['q' => '', 'status' => 'approved', 'from' => '', 'to' => ''], 1)['total']);
    }

    public function testAccountsHashPasswordsInvalidateSessionsAndPreventSelfLockout(): void
    {
        $service = new AdminAccounts($this->db);
        [$data, $errors] = $service->validate(['name' => 'Baru', 'email' => 'BARU@example.test', 'role' => 'reviewer', 'is_active' => '1', 'password' => 'NewPassword!123', 'password_confirm' => 'NewPassword!123'], true);
        $this->assertSame([], $errors);
        $id = $service->save($data, null, 1, $this->super);
        $row = $this->db->table('admins')->where('id', $id)->get()->getRowArray();
        $this->assertTrue(password_verify('NewPassword!123', $row['password_hash']));
        $this->assertSame('baru@example.test', $row['email']);
        $data['password'] = '';
        $data['is_active'] = '0';
        $service->save($data, $id, 1, $this->super);
        $this->auth($id)->get('admin/dashboard')->assertStatus(303);
        $self = ['name' => 'super', 'email' => 'super@example.test', 'role' => 'reviewer', 'is_active' => '1', 'password' => ''];
        $this->expectException(InvalidArgumentException::class);
        $service->save($self, $this->super, 1, $this->super);
    }

    public function testAccountValidationAndPostNeverEchoPasswords(): void
    {
        $invalid = $this->submitAs($this->super, 'admin/admin-users/tambah', ['name' => 'Uji', 'email' => 'bad', 'role' => 'unknown', 'password' => 'secret-visible']);
        $invalid->assertStatus(422);
        $invalid->assertDontSee('secret-visible');
        $result = $this->submitAs($this->super, 'admin/admin-users/tambah', ['name' => 'Uji', 'email' => 'new@example.test', 'role' => 'reviewer', 'is_active' => '1', 'password' => 'ValidPassword!12', 'password_confirm' => 'ValidPassword!12']);
        $result->assertStatus(303);
        $this->assertSame(1, $this->db->table('admins')->where('email', 'new@example.test')->countAllResults());
        $this->auth($this->super)->get('admin/admin-users')->assertDontSee('password_hash');
    }

    public function testCmsHomepageCategoryProductAndProfileRoundTrip(): void
    {
        $service = new AdminContent($this->db);
        $resources = [
            'homepage' => ['section_key' => 'strength', 'item_key' => 'uji', 'title' => 'Keunggulan uji', 'body' => 'Konten uji', 'display_order' => '1', 'is_active' => '1'],
            'kategori' => ['name' => 'Kategori uji', 'slug' => 'kategori-uji', 'display_order' => '1', 'is_active' => '1'],
        ];
        $ids = [];
        foreach ($resources as $resource => $input) {
            [$data, $errors] = $service->validate($resource, $input, null);
            $this->assertSame([], $errors);
            $ids[$resource] = $service->save($resource, $data, null, 1, $this->editor);
        }
        $input = ['category_id' => (string) $ids['kategori'], 'name' => 'Produk uji', 'slug' => 'produk-uji', 'description' => 'Uji', 'display_order' => '1', 'is_active' => '1', 'is_featured' => '1'];
        [$data, $errors] = $service->validate('produk', $input, null);
        $this->assertSame([], $errors);
        $productId = $service->save('produk', $data, null, 1, $this->editor);
        $public = new PublicContentModel($this->db);
        $this->assertSame('Keunggulan uji', $public->section('strength')[0]['title']);
        $this->assertSame('Produk uji', $public->products()[0]['name']);
        $profile = $this->db->table('company_profiles')->where('profile_key', 'main')->get()->getRowArray();
        [$data, $errors] = $service->validate('tentang', ['display_name' => 'Nama Uji', 'latitude' => '-8.172357', 'longitude' => '113.700302', 'contact_email' => 'info@example.test'], $profile);
        $this->assertSame([], $errors);
        $service->save('tentang', $data, $profile, 1, $this->editor);
        $this->assertSame('Nama Uji', $public->profile()['display_name']);
        $service->delete('produk', $productId, 1, $this->editor);
        $service->delete('kategori', $ids['kategori'], 1, $this->editor);
        $service->delete('homepage', $ids['homepage'], 1, $this->editor);
        $this->assertSame([], $public->products());
        $this->assertSame([], $public->section('strength'));
    }

    public function testPromoDateConversionAndExpiredPublication(): void
    {
        $service = new AdminContent($this->db);
        [$data, $errors] = $service->validate('promo', ['title' => 'Promo lama', 'slug' => 'promo-lama', 'description' => 'Uji', 'starts_at' => '2020-01-01T07:00', 'ends_at' => '2020-01-02T07:00', 'is_active' => '1'], null);
        $this->assertSame([], $errors);
        $this->assertSame('2020-01-01 00:00:00', $data['starts_at']);
        $id = $service->save('promo', $data + ['banner_key' => 'example.png'], null, 1, $this->editor);
        $this->assertSame([], (new PublicContentModel($this->db))->promos());
        $this->auth($this->editor)->get('admin/promo/edit/' . $id)->assertSee('2020-01-01T07:00');
        $service->delete('promo', $id, 1, $this->editor);
    }

    public function testPaginationSearchAndActiveFilters(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        for ($i = 1; $i <= 18; $i++) {
            $this->db->table('services')->insert(['title' => 'Uji ' . $i, 'slug' => 'uji-' . $i, 'description' => 'Uji', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }
        $model = new \App\Models\AdminContentModel($this->db);
        $first = $model->listing('layanan', 'Uji ', '1', 1);
        $second = $model->listing('layanan', 'Uji ', '1', 2);
        $this->assertSame(18, $first['total']);
        $this->assertCount(15, $first['rows']);
        $this->assertCount(3, $second['rows']);
        $this->assertSame(1, $model->listing('layanan', '', '0', 1)['total']);
        $this->auth($this->editor)->get('admin/layanan?page=2&active=1&q=Uji')->assertSee('Halaman 2 dari 2');
    }

    public function testAccountUpdatesRevokeAnAlreadyAuthenticatedSession(): void
    {
        $this->auth($this->reviewer)->get('admin/dashboard')->assertStatus(200);
        $service = new AdminAccounts($this->db);
        $data = ['name' => 'Peninjau Baru', 'email' => 'reviewer@example.test', 'role' => 'content_editor', 'is_active' => '1', 'password' => 'UpdatedPassword!123'];
        $service->save($data, $this->reviewer, 1, $this->super);
        $this->auth($this->reviewer)->get('admin/dashboard')->assertRedirectTo(url_to('admin.login'));
        $row = $this->db->table('admins')->where('id', $this->reviewer)->get()->getRowArray();
        $this->assertSame(2, (int) $row['session_version']);
        $this->assertTrue(password_verify('UpdatedPassword!123', $row['password_hash']));
        $this->expectException(InvalidArgumentException::class);
        $service->save($data, $this->reviewer, 1, $this->super);
    }

    public function testLastSuperAdminCannotBeDisabledByAnotherActor(): void
    {
        $service = new AdminAccounts($this->db);
        $this->expectException(InvalidArgumentException::class);
        $service->save(['name' => 'super', 'email' => 'super@example.test', 'role' => 'super_admin', 'is_active' => '0', 'password' => ''], $this->super, 1, $this->reviewer);
    }

    public function testRejectedApplicationRequiresReasonAndCannotBeReopened(): void
    {
        $id = $this->application('in_review');
        $service = new AdminVendorReview($this->db);
        try {
            $service->change($id, 1, 'rejected', '', '', [], $this->reviewer);
            $this->fail('Rejection without reason accepted');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, $this->db->table('application_status_histories')->countAllResults());
        }
        $service->change($id, 1, 'rejected', 'Belum memenuhi persyaratan', '', [], $this->reviewer);
        $this->expectException(InvalidArgumentException::class);
        $service->change($id, 2, 'in_review', '', '', [], $this->reviewer);
    }

    public function testReviewRollsBackStatusWhenHistoryCannotBeWritten(): void
    {
        $id = $this->application();
        try {
            (new AdminVendorReview($this->db))->change($id, 1, 'in_review', '', '', [], 999999);
            $this->fail('Invalid actor must fail the transaction');
        } catch (\CodeIgniter\Database\Exceptions\DatabaseException|RuntimeException) {
            $row = $this->db->table('vendor_applications')->where('id', $id)->get()->getRowArray();
            $this->assertSame('pending_review', $row['status']);
            $this->assertSame(1, (int) $row['version']);
            $this->assertSame(0, $this->db->table('application_status_histories')->where('application_id', $id)->countAllResults());
        }
    }

    public function testIdleAndAbsoluteSessionExpiry(): void
    {
        foreach ([['last_activity' => time() - 1801, 'expires' => time() + 3600], ['last_activity' => time(), 'expires' => time() - 1]] as $times) {
            $this->withSession(['jembermart_admin_auth' => ['id' => $this->super, 'version' => 1] + $times])
                ->get('admin/dashboard')->assertRedirectTo(url_to('admin.login'));
        }
    }

    public function testLoginAndDisabledAccountAuthentication(): void
    {
        $auth = new \App\Services\AdminSession();
        $this->assertFalse($auth->authenticate('super@example.test', 'WrongPassword!123'));
        $this->assertTrue($auth->authenticate('super@example.test', 'TestPassword!123'));
        $this->assertSame($this->super, (int) $auth->current()['id']);
        $this->db->table('admins')->where('id', $this->super)->update(['is_active' => 0]);
        $this->assertNull($auth->current());
        $this->assertFalse($auth->authenticate('super@example.test', 'TestPassword!123'));
    }
}
```

## `env.production`

```text
# Copy to .env ONLY on the production server; fill every placeholder first.
CI_ENVIRONMENT = production
app.baseURL = 'https://your-domain.example/'
app.appTimezone = UTC
app.forceGlobalSecureRequests = true
cookie.secure = true
cookie.httponly = true
cookie.samesite = Lax

database.default.hostname = 127.0.0.1
database.default.database = jembermart
database.default.username = jembermart_app
database.default.password = 'REPLACE_WITH_PRIVATE_DATABASE_PASSWORD'
database.default.DBDriver = MySQLi
database.default.port = 3306
database.default.DBDebug = false

logger.threshold = 4
# If behind a TLS reverse proxy, configure only its trusted IPs in Config\App.
# Do not keep the one-time bootstrap admin password in .env.
```

