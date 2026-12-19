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
        [$filters, $errors] = $this->filters(VendorApplicationModel::STATUS_LABELS);
        $canManage = AdminModel::can((new \App\Services\AdminSession())->current() ?? [], 'vendor_manage');
        $archived = $canManage && $this->request->getGet('arsip') === '1';
        $listing = model(AdminVendorModel::class)->listing($filters, max(1, (int) $this->text($this->request->getGet('page'))), $archived);

        return $this->render('Admin/vendor_list', $listing + compact('filters', 'errors', 'canManage', 'archived') + ['query' => $this->query($filters), 'pageTitle' => 'Pengajuan Vendor']);
    }

    public function detail(string $id): ResponseInterface
    {
        $canManage = AdminModel::can((new \App\Services\AdminSession())->current() ?? [], 'vendor_manage');
        return $this->render('Admin/vendor_detail', $this->found(model(AdminVendorModel::class)->detail((int) $id, $canManage)) + ['pageTitle' => 'Detail Pengajuan Vendor', 'canManage' => $canManage]);
    }

    public function recap(): ResponseInterface
    {
        $admin = (new \App\Services\AdminSession())->current() ?? [];
        $canManage = AdminModel::can($admin, 'vendor_manage');
        $archived = $this->request->getGet('arsip') === '1';
        if ($archived && ! $canManage) {
            return $this->response->setStatusCode(403)->setContentType('text/plain')->setBody('Akses ditolak. Arsip hanya tersedia untuk Super Admin.');
        }
        try {
            [$filters, $errors] = $this->filters(VendorApplicationModel::STATUS_LABELS);
        } catch (\ValueError) {
            $filters = ['q' => '', 'status' => '', 'from' => '', 'to' => ''];
            $errors = ['Format tanggal tidak valid.'];
        }
        foreach (['q', 'status', 'from', 'to', 'arsip'] as $key) {
            $value = $this->request->getGet($key);
            if ($value !== null && (! is_string($value) || mb_strlen($value) > 80)) {
                $errors[] = 'Filter tidak valid. Pilih kembali status, tanggal, atau sumber data yang tersedia.';
                break;
            }
        }
        $requestedStatus = $this->text($this->request->getGet('status'));
        if ($requestedStatus !== '' && ! isset(VendorApplicationModel::STATUS_LABELS[$requestedStatus])) {
            $errors[] = 'Status tidak valid. Pilih salah satu status yang tersedia.';
        }
        if (! in_array($this->request->getGet('arsip'), [null, '', '0', '1'], true)) {
            $errors[] = 'Sumber data tidak valid.';
        }
        $result = $errors === [] ? model(AdminVendorModel::class)->recap($filters, $archived) : [
            'rows' => [], 'counts' => array_fill_keys(array_keys(VendorApplicationModel::STATUS_LABELS), 0), 'total' => 0,
        ];
        $query = $this->query($filters + ['arsip' => $archived ? '1' : '']);
        if ($errors === []) {
            (new \App\Services\AdminWrite(db_connect()))->audit((int) $admin['id'], 'view_vendor_recap', 'vendor_recap', 0,
                'Membuka rekap pengajuan vendor: ' . $result['total'] . ' pengajuan; '
                . ($archived ? 'Arsip' : 'daftar aktif') . '; status ' . (VendorApplicationModel::STATUS_LABELS[$filters['status']] ?? 'semua')
                . '; tanggal ' . ($filters['from'] ?: 'awal') . ' s.d. ' . ($filters['to'] ?: 'akhir') . ' (' . jm_timezone_code() . ').');
        }

        return $this->render('Admin/vendor_recap', $result + compact('filters', 'errors', 'archived', 'canManage') + [
            'pageTitle' => 'Rekap Pengajuan Vendor', 'reportBackUrl' => url_to('admin.vendors') . $query,
            'reportCanPrint' => $errors === [],
            'profile' => model(\App\Models\PublicContentModel::class)->profile(),
            'printedAt' => new \DateTimeImmutable('now', jm_timezone()),
        ], $errors === [] ? 200 : 422);
    }

    public function report(string $id): ResponseInterface
    {
        $admin = (new \App\Services\AdminSession())->current() ?? [];
        $data = $this->found(model(AdminVendorModel::class)->detail((int) $id, AdminModel::can($admin, 'vendor_manage')));
        $photos = $attachments = [];
        foreach ($data['documents'] as $file) {
            if ($file['retired_at'] !== null) {
                continue;
            }
            if ($file['document_type'] === 'product_photo' && $file['vendor_product_id'] !== null) {
                $photos[(int) $file['vendor_product_id']] ??= $file;
            } elseif ($file['vendor_product_id'] === null && isset(\Config\VendorPortal::DOCUMENTS[$file['document_type']])) {
                $attachments[$file['document_type']] ??= $file;
            }
        }
        // Reports contain the public review record, without internal notes or access credentials.
        $data['histories'] = array_map(static fn (array $history): array => array_intersect_key($history, array_flip([
            'new_status', 'public_note', 'created_at', 'admin_name', 'revision_targets',
        ])), $data['histories']);
        unset($data['documents']);
        (new \App\Services\AdminWrite(db_connect()))->audit((int) $admin['id'], 'view_vendor_report', 'vendor_application', (int) $id,
            'Membuka laporan pengajuan vendor untuk cetak.');

        return $this->render('Admin/vendor_report', $data + compact('photos', 'attachments') + [
            'pageTitle' => 'Laporan Pengajuan Vendor - ' . $data['application']['registration_number'],
            'profile' => model(\App\Models\PublicContentModel::class)->profile(),
            'printedAt' => new \DateTimeImmutable('now', jm_timezone()),
        ]);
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
        $response = \App\Services\VendorFiles::fileResponse($this->response, $path, $row['original_name'], $row['mime_type']);
        if ($preview) {
            $response->inline();
        }

        return $response->setHeader('Cache-Control', 'private, no-store')->setHeader('X-Content-Type-Options', 'nosniff')->setHeader('X-Frame-Options', 'DENY');
    }
}
