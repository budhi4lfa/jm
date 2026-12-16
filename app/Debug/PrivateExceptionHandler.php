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
