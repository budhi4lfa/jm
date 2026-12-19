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
    /** All submissions from one network, including rejected ones. */
    private const ATTEMPTS = 60;
    /** Messages from all visitors together, against a flood from many networks. */
    private const SITE_LIMIT = 100;
    private const SITE_WINDOW = 3600;

    protected $helpers = ['url'];

    public function send(): ResponseInterface
    {
        if (! service('throttler')->check('contact_attempt_' . $this->network(), self::ATTEMPTS, self::WINDOW)) {
            return $this->back(['error' => 'Terlalu banyak percobaan dari jaringan ini. Tunggu beberapa menit, lalu coba kembali.'], 429);
        }
        $service = new ContactMessages(db_connect());
        [$values, $errors] = $service->validate($this->request->getPost());
        if ($this->isBot()) {
            return $this->back(['error' => 'Pesan belum terkirim. Muat ulang halaman, lalu coba kembali.']);
        }
        if ($errors !== []) {
            return $this->back(['error' => 'Pesan belum terkirim. Periksa kolom yang ditandai.', 'errors' => $errors, 'values' => $values]);
        }
        if (! $this->allow()) {
            return $this->back(['error' => 'Terlalu banyak pesan masuk dalam waktu singkat. Tunggu sekitar 10 menit, lalu coba kembali.', 'values' => $values], 429);
        }
        try {
            $service->receive($values);
        } catch (Throwable $error) {
            log_message('error', 'Contact message save failed ({class}).', ['class' => $error::class]);

            return $this->back(['error' => 'Pesan belum dapat dikirim. Silakan coba kembali beberapa saat lagi.', 'values' => $values], 503);
        }

        return $this->back(['sent' => true]);
    }

    private function back(array $result, int $errorStatus = 422): ResponseInterface
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(! empty($result['sent']) ? 200 : $errorStatus)
                ->setHeader('Cache-Control', 'private, no-store')
                ->setJSON(array_intersect_key($result, array_flip(['sent', 'error', 'errors'])) + ['token' => csrf_hash()]);
        }

        session()->setFlashdata('contact_form', $result);

        return redirect()->to(url_to('public.about') . '#kontak', 303);
    }

    /** People never see this field; only automated form fillers complete it. */
    private function isBot(): bool
    {
        $value = $this->request->getPost('situs_tambahan');

        return $value !== null && $value !== '';
    }

    /** At most LIMIT messages per network in any WINDOW, and SITE_LIMIT from everyone in any SITE_WINDOW. */
    private function allow(): bool
    {
        // Requests at the same moment must count one after another.
        $lock = @fopen(WRITEPATH . 'cache/contact_message.lock', 'c');
        if ($lock === false || ! flock($lock, LOCK_EX)) {
            log_message('error', 'Contact message limit could not be locked.');
        }
        try {
            $now = time();
            $limits = ['contact_message_' . $this->network() => [self::LIMIT, self::WINDOW], 'contact_message_site' => [self::SITE_LIMIT, self::SITE_WINDOW]];
            $recent = [];
            foreach ($limits as $key => [$limit, $window]) {
                $sent = cache()->get($key);
                $recent[$key] = array_values(array_filter(is_array($sent) ? $sent : [], static fn ($time): bool => $time > $now - $window));
                if (count($recent[$key]) >= $limit) {
                    return false;
                }
            }
            foreach ($limits as $key => [, $window]) {
                cache()->save($key, [...$recent[$key], $now], $window);
            }

            return true;
        } finally {
            if ($lock !== false) {
                fclose($lock);
            }
        }
    }
}
