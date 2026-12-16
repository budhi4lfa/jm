<?php

namespace App\Filters;

use App\Models\AdminModel;
use App\Services\AdminSession;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $admin = (new AdminSession())->current();
        if ($admin === null) {
            return $this->protect(redirect()->to(url_to('admin.login'), 303));
        }
        if (! AdminModel::can($admin, $arguments[0] ?? 'dashboard')) {
            return $this->protect(service('response')->setStatusCode(403)->setContentType('text/plain')->setBody('Akses ditolak.'));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): ResponseInterface
    {
        return RequestSafety::protect($request, $this->protect($response));
    }

    private function protect(ResponseInterface $response): ResponseInterface
    {
        return $response->removeHeader('Cache-Control')->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Frame-Options', 'DENY');
    }
}
