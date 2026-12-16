<?php

namespace App\Controllers\Admin;

use App\Models\AdminVendorModel;
use App\Models\VendorApplicationModel;
use App\Services\AdminVendorReview;
use App\Services\AdminAccessDenied;
use App\Services\VendorNotifier;
use App\Models\AdminModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Throwable;

class Vendors extends Manage
{
    public function index(): ResponseInterface
    {
        $filters = [];
        foreach (['q', 'status', 'from', 'to'] as $key) {
            $filters[$key] = $this->text($this->request->getGet($key));
        }
        if (! isset(VendorApplicationModel::STATUS_LABELS[$filters['status']])) {
            $filters['status'] = '';
        }
        $errors = [];
        foreach (['from', 'to'] as $key) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $filters[$key]);
            if ($filters[$key] !== '' && ($date === false || $date->format('Y-m-d') !== $filters[$key])) {
                $errors[] = 'Format tanggal tidak valid.';
                $filters[$key] = '';
            }
        }
        if ($filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
            $errors[] = 'Tanggal awal harus sebelum atau sama dengan tanggal akhir.';
        }
        $canManage = AdminModel::can((new \App\Services\AdminSession())->current() ?? [], 'vendor_manage');
        $archived = $canManage && $this->request->getGet('arsip') === '1';
        $listing = model(AdminVendorModel::class)->listing($filters, max(1, (int) $this->text($this->request->getGet('page'))), $archived);

        return $this->render('Admin/vendor_list', $listing + compact('filters', 'errors', 'canManage', 'archived') + ['pageTitle' => 'Pengajuan Vendor']);
    }

    public function detail(string $id): ResponseInterface
    {
        $canManage = AdminModel::can((new \App\Services\AdminSession())->current() ?? [], 'vendor_manage');
        return $this->render('Admin/vendor_detail', $this->found(model(AdminVendorModel::class)->detail((int) $id, $canManage)) + ['pageTitle' => 'Detail Pengajuan Vendor', 'canManage' => $canManage]);
    }

    public function status(string $id): ResponseInterface
    {
        $this->found(model(AdminVendorModel::class)->detail((int) $id));
        $documents = $this->request->getPost('revision_documents');
        $scope = ['company' => $this->request->getPost('revision_company') === '1', 'products' => $this->request->getPost('revision_products') === '1', 'documents' => is_array($documents) ? $documents : []];
        try {
            (new AdminVendorReview(db_connect()))->change((int) $id, $this->version('version'),
                $this->text($this->request->getPost('status')), $this->text($this->request->getPost('public_note'), 4001),
                $this->text($this->request->getPost('internal_note'), 4001), $scope, $this->actor());
            (new VendorNotifier(db_connect()))->statusChanged((int) $id, $this->text($this->request->getPost('public_note'), 4000));
            session()->setFlashdata('admin_notice', 'Status dan riwayat pengajuan berhasil diperbarui.');
        } catch (AdminAccessDenied $error) {
            return $this->response->setStatusCode(403)->setBody('Akses ditolak. Admin Vendor hanya dapat membaca, menyetujui, dan menolak pengajuan.');
        } catch (InvalidArgumentException $error) {
            session()->setFlashdata('admin_error', $error->getMessage());
            session()->setFlashdata('review_input', [
                'status' => $this->text($this->request->getPost('status')),
                'public_note' => $this->text($this->request->getPost('public_note'), 4000),
                'internal_note' => $this->text($this->request->getPost('internal_note'), 4000), 'scope' => $scope,
            ]);
        } catch (Throwable $error) {
            log_message('error', 'Admin vendor review failed ({class}).', ['class' => $error::class]);
            session()->setFlashdata('admin_error', 'Status gagal disimpan. Silakan coba kembali.');
        }

        return redirect()->to(site_url('admin/pengajuan-vendor/detail/' . $id), 303);
    }

    public function document(string $id, string $documentId): ResponseInterface
    {
        $canManage = AdminModel::can((new \App\Services\AdminSession())->current() ?? [], 'vendor_manage');
        $this->found(model(AdminVendorModel::class)->detail((int) $id, $canManage));
        $row = $this->found(db_connect()->table('vendor_documents')->where('id', (int) $documentId)->where('application_id', (int) $id)->get()->getRowArray());
        if (preg_match('~\A[a-f0-9]{32}/[a-f0-9]{32}\.(?:jpg|png|webp|pdf)\z~', $row['storage_key']) !== 1) {
            throw PageNotFoundException::forPageNotFound();
        }
        $root = realpath(WRITEPATH . 'uploads/vendor');
        $path = realpath(WRITEPATH . 'uploads/vendor/' . $row['storage_key']);
        if ($root === false || $path === false || ! str_starts_with($path, $root . DIRECTORY_SEPARATOR) || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $preview = $this->request->getGet('preview') === '1' && in_array($row['mime_type'], ['image/jpeg', 'image/png', 'image/webp'], true)
            && (new \finfo(FILEINFO_MIME_TYPE))->file($path) === $row['mime_type'];
        (new \App\Services\AdminWrite(db_connect()))->audit($this->actor(), $preview ? 'view_document' : 'download_document', 'vendor_application', (int) $id,
            $preview ? 'Melihat foto pengajuan.' : 'Mengunduh dokumen pengajuan.');
        $response = $this->response->download($path, null, true)->setFileName($row['original_name']);
        if ($preview) {
            $response->inline();
        }

        return $response->setHeader('Cache-Control', 'private, no-store')->setHeader('X-Content-Type-Options', 'nosniff')->setHeader('X-Frame-Options', 'DENY');
    }
}
