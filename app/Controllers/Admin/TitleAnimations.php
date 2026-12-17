<?php

namespace App\Controllers\Admin;

use App\Models\PublicContentModel;
use App\Services\AdminTitleAnimation;
use CodeIgniter\HTTP\ResponseInterface;
use Config\TitleAnimation;
use InvalidArgumentException;
use Throwable;

class TitleAnimations extends Manage
{
    public function index(): ResponseInterface
    {
        $row = (new AdminTitleAnimation(db_connect()))->row();

        return $this->form(TitleAnimation::resolve($row['body'] ?? null), (int) ($row['record_version'] ?? 0));
    }

    public function save(): ResponseInterface
    {
        $service = new AdminTitleAnimation(db_connect());
        [$data, $errors] = $service->validate($this->request->getPost('animation'), $this->request->getPost('words'), $this->titles());
        if ($errors === []) {
            try {
                $service->save($data, $this->version(), $this->actor());
                session()->setFlashdata('admin_notice', 'Animasi judul berhasil disimpan.');

                return redirect()->to(site_url('admin/animasi-judul'), 303);
            } catch (InvalidArgumentException $error) {
                $errors['_form'] = $error->getMessage();
            } catch (Throwable $error) {
                log_message('error', 'Title animation save failed ({class}).', ['class' => $error::class]);
                $errors['_form'] = 'Perubahan gagal disimpan. Coba lagi.';
            }
        }

        return $this->form(TitleAnimation::resolve(json_encode($data)), $this->version(), $errors, 422);
    }

    private function titles(): array
    {
        $content = model(PublicContentModel::class);
        $company = $content->profile()['display_name'] ?? 'Jember Mart';

        return [
            'home' => $content->section('hero')[0]['title'] ?? $company,
            'promos' => 'Promo Aktif',
            'about' => 'Tentang ' . $company,
            'services' => $content->section('services_hero')[0]['title'] ?? 'Layanan Lengkap untuk Mitra Ritel Anda',
        ];
    }

    private function form(array $selected, int $version, array $errors = [], int $status = 200): ResponseInterface
    {
        return $this->render('Admin/title_animations', compact('selected', 'version', 'errors') + [
            'pageTitle' => 'Animasi Judul',
            'titles' => $this->titles(),
            'urls' => ['home' => url_to('public.home'), 'promos' => url_to('public.promos') . '#promo-aktif', 'about' => url_to('public.about'), 'services' => url_to('public.services')],
        ], $status);
    }
}
