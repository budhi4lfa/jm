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

        return preg_match('~(?:\A|/)(?:admin|pengajuan-vendor|pengajuan-berhasil|cek-status|layanan)(?:/|\z)~', $path) === 1;
    }

    /** Landing pages without personal data. These may appear in search results. */
    public static function searchablePath(IncomingRequest $request): bool
    {
        return preg_match('~(?:\A|/)(?<!admin/)(?:layanan|pengajuan-vendor)\z~', trim($request->getUri()->getPath(), '/')) === 1;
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
        $preview = $request instanceof IncomingRequest && preg_match('~(?:\A|/)admin/(?:homepage/preview|preview/(?:tentang|layanan|promo(?:/[0-9]+)?)|promo/banner-carousel/preview/[0-9]+)/?\z~', $request->getUri()->getPath()) === 1
            && $response->getStatusCode() === 200;
        // Content editors open inside the admin's own side panel ("Edit bagian ini"), so only this site may frame them.
        $preview = $preview || ($request instanceof IncomingRequest && in_array($response->getStatusCode(), [200, 422], true)
            && preg_match('~(?:\A|/)admin/(?:homepage|promo|tentang|layanan)(?:/|\z)~', $request->getUri()->getPath()) === 1);
        $response->setHeader('X-Content-Type-Options', 'nosniff')->setHeader('X-Frame-Options', $preview ? 'SAMEORIGIN' : 'DENY')
            ->setHeader('Referrer-Policy', 'no-referrer')->setHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if (self::privatePath($request)) {
            $response->setHeader('Cache-Control', 'private, no-store');
            if (! self::searchablePath($request) || $response->getStatusCode() !== 200) {
                $response->setHeader('X-Robots-Tag', 'noindex, nofollow');
            }
        }
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }
        if (ENVIRONMENT === 'production') {
            if ($request instanceof IncomingRequest && $request->isSecure()) {
                $response->setHeader('Strict-Transport-Security', 'max-age=31536000');
            }
            $ancestors = $preview ? "'self'" : "'none'";
            $response->setHeader('Content-Security-Policy', "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; font-src 'self' https://cdn.jsdelivr.net; img-src 'self' data: blob:; connect-src 'self'; frame-src 'self' https://www.openstreetmap.org https://www.google.com; frame-ancestors {$ancestors}; object-src 'none'; base-uri 'self'; form-action 'self'");
        }

        return $response;
    }
}
