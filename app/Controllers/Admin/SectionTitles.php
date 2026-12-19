<?php

namespace App\Controllers\Admin;

use App\Services\AdminSectionTitles;
use CodeIgniter\HTTP\ResponseInterface;
use Config\SectionTitles as Titles;
use InvalidArgumentException;
use Throwable;

class SectionTitles extends Manage
{
    public function index(): ResponseInterface
    {
        $row = (new AdminSectionTitles(db_connect()))->row();

        return $this->form(Titles::saved($row['body'] ?? null), (int) ($row['record_version'] ?? 0));
    }

    public function save(): ResponseInterface
    {
        $service = new AdminSectionTitles(db_connect());
        $input = $this->request->getPost(array_keys(Titles::FIELDS));
        [$data, $errors] = $service->validate(is_array($input) ? $input : []);
        if ($errors === []) {
            try {
                $service->save($data, $this->version(), $this->actor());
                session()->setFlashdata('admin_notice', 'Judul bagian berhasil disimpan.');

                return redirect()->to(site_url('admin/homepage/judul-bagian'), 303);
            } catch (InvalidArgumentException $error) {
                $errors['_form'] = $error->getMessage();
            } catch (Throwable $error) {
                log_message('error', 'Section titles save failed ({class}).', ['class' => $error::class]);
                $errors['_form'] = 'Perubahan gagal disimpan. Coba lagi.';
            }
        }
        $submitted = array_map(static fn ($value): string => is_string($value) ? $value : '', is_array($input) ? array_filter($input, static fn ($value): bool => $value !== null) : []);

        return $this->form($submitted, $this->version(), $errors, 422);
    }

    private function form(array $values, int $version, array $errors = [], int $status = 200): ResponseInterface
    {
        return $this->render('Admin/section_titles', compact('values', 'version', 'errors') + [
            'pageTitle' => 'Judul Bagian', 'resource' => 'judul-bagian',
        ], $status);
    }
}
