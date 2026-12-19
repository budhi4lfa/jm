<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\AdminSession;
use CodeIgniter\HTTP\ResponseInterface;

class Login extends BaseController
{
    protected $helpers = ['form', 'url'];

    public function index(): ResponseInterface
    {
        return (new AdminSession())->current() === null ? $this->page() : $this->goTo('admin.dashboard');
    }

    public function authenticate(): ResponseInterface
    {
        $auth = new AdminSession();
        if ($auth->current() !== null) {
            return $this->goTo('admin.dashboard');
        }

        $email = $this->request->getPost('email');
        $email = is_string($email) ? strtolower(mb_substr(trim(mb_scrub($email, 'UTF-8')), 0, 255)) : '';
        $password = $this->request->getPost('password');
        if (! $this->allowLogin($email)) {
            return $this->page($email, 'Terlalu banyak percobaan masuk. Coba kembali dalam beberapa menit.', 429)
                ->setHeader('Retry-After', '300');
        }

        if (! $auth->authenticate($email, is_string($password) ? $password : '')) {
            return $this->page($email, 'Email atau kata sandi tidak sesuai.', 401);
        }

        session()->remove('jembermart_admin_attempts');
        cache()->save($this->knownKey($email), 1, 30 * DAY);

        return $this->goTo('admin.dashboard');
    }

    public function logout(): ResponseInterface
    {
        (new AdminSession())->logout();
        session()->setFlashdata('admin_notice', 'Anda sudah keluar dari panel admin.');

        return $this->goTo('admin.login');
    }

    private function allowLogin(string $email): bool
    {
        $attempts = session()->get('jembermart_admin_attempts') ?? ['count' => 0, 'expires' => 0];
        if ($attempts['expires'] <= time()) {
            $attempts = ['count' => 0, 'expires' => time() + 300];
        }
        if ($attempts['count'] >= 12) {
            return false;
        }
        $attempts['count']++;
        session()->set('jembermart_admin_attempts', $attempts);

        $network = $this->network();

        return $this->throttle('admin_ip_' . $network, 20, 300)
            && $this->throttle('admin_login_' . hash('sha256', $network . '|' . $email), 6, 300)
            // Guesses spread over many addresses share this limit. An address that signed in to this account
            // in the last 30 days skips it, so outsiders cannot lock the owner out.
            && (cache()->get($this->knownKey($email)) !== null
                || $this->throttle('admin_account_' . hash('sha256', $email), 30, 900));
    }

    private function knownKey(string $email): string
    {
        return 'admin_known_' . hash('sha256', $this->network() . '|' . $email);
    }

    private function page(string $email = '', ?string $error = null, int $status = 200): ResponseInterface
    {
        return $this->privateResponse($this->response)->setStatusCode($status)
            ->setBody(view('Admin/login', ['email' => $email, 'error' => $error, 'formPage' => $error === null ? null : url_to('admin.login')], ['saveData' => false]));
    }

    private function goTo(string $route): ResponseInterface
    {
        return $this->privateResponse(redirect()->to(url_to($route), 303));
    }

    private function privateResponse(ResponseInterface $response): ResponseInterface
    {
        return $response->removeHeader('Cache-Control')->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Frame-Options', 'DENY');
    }
}
