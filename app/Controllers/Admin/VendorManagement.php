<?php

namespace App\Controllers\Admin;

use App\Models\AdminVendorModel;
use App\Services\AdminVendorManagement;
use App\Services\VendorFiles;
use Config\VendorPortal;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Throwable;

class VendorManagement extends Manage
{
    public function form(string $id = '0'): ResponseInterface
    {
        $old = (int) $id > 0 ? $this->found(model(AdminVendorModel::class)->detail((int) $id)) : null;
        $products = [];
        foreach ($old['products'] ?? [] as $slot => $product) {
            $products[$slot] = $product;
        }
        return $this->edit($old, $old['company'] ?? [], $products ?: [[]], (int) ($old['application']['version'] ?? 1));
    }

    public function save(string $id = '0'): ResponseInterface
    {
        $old = (int) $id > 0 ? $this->found(model(AdminVendorModel::class)->detail((int) $id)) : null;
        $service = new AdminVendorManagement(db_connect());
        [$draft, $errors] = $service->prepare($this->request, $old, $this->actor());
        if ($errors === []) {
            try {
                $receipt = $service->save($draft, $old === null ? null : (int) $id, $this->version('version'), $this->actor());
                session()->setFlashdata('admin_notice', 'Pengajuan berhasil disimpan dan menunggu peninjauan.');
                if ($receipt['revision_code'] !== null) {
                    session()->setFlashdata('manual_vendor_receipt', $receipt);
                }
                return redirect()->to(url_to('admin.vendor.detail', $receipt['id']), 303);
            } catch (InvalidArgumentException $error) {
                $errors['_form'] = $error->getMessage();
            } catch (Throwable $error) {
                log_message('error', 'Admin vendor save failed ({class}).', ['class' => $error::class]);
                $errors['_form'] = 'Pengajuan belum dapat disimpan. Muat ulang halaman dan coba kembali.';
            }
        }
        (new VendorFiles(config(VendorPortal::class)))->discardDraft($draft['id']);
        return $this->edit($old, $draft['company'], $draft['products'], $this->version('version'), $errors, 422);
    }

    public function confirm(string $id): ResponseInterface
    {
        return $this->render('Admin/vendor_delete', $this->found(model(AdminVendorModel::class)->detail((int) $id)) + ['pageTitle' => 'Hapus Pengajuan Vendor']);
    }

    public function archive(string $id): ResponseInterface
    {
        return $this->archiveAction((int) $id, false);
    }

    public function restore(string $id): ResponseInterface
    {
        return $this->archiveAction((int) $id, true);
    }

    public function renewCode(string $id): ResponseInterface
    {
        try {
            $receipt = (new AdminVendorManagement(db_connect()))->renewRevisionCode((int) $id, $this->version('version'), $this->actor());
            session()->setFlashdata('manual_vendor_receipt', $receipt);
            session()->setFlashdata('admin_notice', 'Kode revisi baru berhasil dibuat. Kode lama tidak berlaku lagi.');
        } catch (InvalidArgumentException $error) {
            session()->setFlashdata('admin_error', $error->getMessage());
        } catch (Throwable $error) {
            log_message('error', 'Admin revision code renewal failed ({class}).', ['class' => $error::class]);
            session()->setFlashdata('admin_error', 'Kode revisi belum dapat dibuat. Coba kembali.');
        }

        return redirect()->to(url_to('admin.vendor.detail', $id), 303);
    }

    private function archiveAction(int $id, bool $restore): ResponseInterface
    {
        try {
            (new AdminVendorManagement(db_connect()))->archive($id, $this->version('version'), $this->actor(), $restore);
            session()->setFlashdata('admin_notice', $restore ? 'Pengajuan berhasil dipulihkan.' : 'Pengajuan dihapus dari daftar aktif. Anda dapat memulihkannya melalui Arsip.');
        } catch (InvalidArgumentException $error) {
            session()->setFlashdata('admin_error', $error->getMessage());
        } catch (Throwable $error) {
            log_message('error', 'Admin vendor archive failed ({class}).', ['class' => $error::class]);
            session()->setFlashdata('admin_error', 'Pengajuan belum dapat diperbarui. Coba kembali.');
        }
        return redirect()->to(url_to('admin.vendors') . ($restore ? '' : '?arsip=1'), 303);
    }

    // $version is the version the admin opened. It is never refreshed on a failed save,
    // so a second click cannot overwrite changes made by someone else.
    private function edit(?array $old, array $company, array $products, int $version, array $errors = [], int $status = 200): ResponseInterface
    {
        return $this->render('Admin/vendor_form', [
            'pageTitle' => $old === null ? 'Tambah Pengajuan Vendor' : 'Edit Pengajuan Vendor',
            'existing' => $old, 'company' => $company, 'products' => $products, 'version' => $version, 'errors' => $errors,
            'categories' => db_connect()->table('product_categories')->select('id, name, is_active')->orderBy('name')->get()->getResultArray(),
        ], $status);
    }
}
