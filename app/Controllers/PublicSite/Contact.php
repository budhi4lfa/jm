<?php

namespace App\Controllers\PublicSite;

use App\Controllers\BaseController;
use App\Services\ContactMessages;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class Contact extends BaseController
{
    private const LIMIT = 3;
    private const WINDOW = 600;

    protected $helpers = ['url'];

    public function send(): ResponseInterface
    {
        $service = new ContactMessages(db_connect());
        [$values, $errors] = $service->validate($this->request->getPost());
        if ($this->isBot()) {
            return $this->back(['error' => 'Pesan belum terkirim. Muat ulang halaman, lalu coba kembali.']);
        }
        if ($errors !== []) {
            return $this->back(['error' => 'Pesan belum terkirim. Periksa kolom yang ditandai.', 'errors' => $errors, 'values' => $values]);
        }
        if (! $this->allow()) {
            return $this->back(['error' => 'Terlalu banyak pesan dikirim dalam waktu singkat. Tunggu sekitar 10 menit, lalu coba kembali.', 'values' => $values]);
        }
        try {
            $service->receive($values);
        } catch (Throwable $error) {
            log_message('error', 'Contact message save failed ({class}).', ['class' => $error::class]);

            return $this->back(['error' => 'Pesan belum dapat dikirim. Silakan coba kembali beberapa saat lagi.', 'values' => $values]);
        }

        return $this->back(['sent' => true]);
    }

    private function back(array $result): ResponseInterface
    {
        session()->setFlashdata('contact_form', $result);

        return redirect()->to(url_to('public.about') . '#kontak', 303);
    }

    /** People never see this field; only automated form fillers complete it. */
    private function isBot(): bool
    {
        $value = $this->request->getPost('situs_tambahan');

        return $value !== null && $value !== '';
    }

    /** At most LIMIT messages per address in any WINDOW. Only a hash of the address is kept, and only temporarily. */
    private function allow(): bool
    {
        $key = 'contact_message_' . hash('sha256', $this->request->getIPAddress());
        $now = time();
        $sent = cache()->get($key);
        $sent = array_values(array_filter(is_array($sent) ? $sent : [], static fn ($time): bool => $time > $now - self::WINDOW));
        if (count($sent) >= self::LIMIT) {
            return false;
        }
        cache()->save($key, [...$sent, $now], self::WINDOW);

        return true;
    }
}
