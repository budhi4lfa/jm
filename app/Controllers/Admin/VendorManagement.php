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
        return $this->edit($old, $old['company'] ?? [], $products ?: [[]]);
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
        return $this->edit($old, $draft['company'], $draft['products'], $errors, 422);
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

    private function edit(?array $old, array $company, array $products, array $errors = [], int $status = 200): ResponseInterface
    {
        return $this->render('Admin/vendor_form', [
            'pageTitle' => $old === null ? 'Tambah Pengajuan Vendor' : 'Edit Pengajuan Vendor',
            'existing' => $old, 'company' => $company, 'products' => $products, 'errors' => $errors,
            'categories' => db_connect()->table('product_categories')->select('id, name, is_active')->orderBy('name')->get()->getResultArray(),
        ], $status);
    }
}
