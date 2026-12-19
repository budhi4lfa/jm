<?php

namespace App\Controllers\Admin;

use App\Services\SiteTimezone;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Throwable;

class TimeSettings extends Manage
{
    public function index(): ResponseInterface
    {
        $service = service('siteTimezone');
        return $this->form($service->code(), (int) ($service->row()['record_version'] ?? 0));
    }

    public function save(): ResponseInterface
    {
        $selected = $this->request->getPost('timezone');
        $errors = [];
        if (! SiteTimezone::valid($selected)) {
            $errors[] = 'Pilih WIB, WITA, atau WIT.';
        } else {
            try {
                service('siteTimezone')->save($selected, $this->version(), $this->actor());
                session()->setFlashdata('admin_notice', 'Zona waktu website berhasil disimpan: ' . $selected . '.');
                return redirect()->to(url_to('admin.time_settings'), 303);
            } catch (InvalidArgumentException $error) {
                $errors[] = $error->getMessage();
            } catch (Throwable $error) {
                log_message('error', 'Site timezone save failed ({class}).', ['class' => $error::class]);
                $errors[] = 'Pengaturan waktu gagal disimpan. Muat ulang halaman dan coba kembali.';
            }
        }
        return $this->form(SiteTimezone::valid($selected) ? $selected : service('siteTimezone')->code(), $this->version(), $errors, 422);
    }

    private function form(string $selected, int $version, array $errors = [], int $status = 200): ResponseInterface
    {
        return $this->render('Admin/time_settings', compact('selected', 'version', 'errors') + ['pageTitle' => 'Pengaturan Waktu'], $status);
    }
}
