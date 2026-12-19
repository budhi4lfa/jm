<?php

namespace App\Services;

use App\Models\VendorApplicationModel as Application;
use CodeIgniter\HTTP\IncomingRequest;
use Config\VendorPortal;
use InvalidArgumentException;

class AdminVendorManagement extends AdminWrite
{
    /** Validate uploads in a private staging folder. No application data is changed here. */
    public function prepare(IncomingRequest $request, ?array $old, int $actor): array
    {
        $this->requirePermission($actor, 'vendor_manage');
        $portal = config(VendorPortal::class);
        $files = new VendorFiles($portal);
        $draft = ['id' => bin2hex(random_bytes(16)), 'company' => VendorForm::readFields($request->getPost('company'), VendorForm::COMPANY_FIELDS), 'products' => [], 'documents' => [], 'remove_documents' => []];
        $errors = VendorForm::companyErrors($draft['company']);
        $active = $old === null ? [] : array_column($old['products'], null, 'id');
        $existingDocuments = $old === null ? [] : array_filter($old['documents'], static fn ($file) => $file['retired_at'] === null);
        $input = $request->getPost('products');
        $used = 0;
        $stage = function (string $field, bool $photo) use ($request, $draft, $files, $portal, &$used, &$errors): ?array {
            $upload = $request->getFile($field);
            if ($upload === null || $upload->getError() === UPLOAD_ERR_NO_FILE) {
                return null;
            }
            try {
                $file = $files->stage($draft['id'], $upload, $photo, $portal->maxTotalBytes - $used);
                $used += $file['size_bytes'];
                return $file;
            } catch (InvalidArgumentException $error) {
                $errors[$field] = $error->getMessage();
                return null;
            } catch (\Throwable $error) {
                log_message('error', 'Admin vendor staging failed ({class}).', ['class' => $error::class]);
                $errors[$field] = 'Berkas belum dapat disimpan. Silakan coba lagi.';
                return null;
            }
        };
        $previousCategories = $seen = [];
        if (is_array($input) && count($input) <= $portal->maxProducts) {
            foreach ($input as $slot => $row) {
                if (! preg_match('/\A[0-9]{1,6}\z/', (string) $slot) || ! is_array($row)) {
                    $errors['products'] = 'Susunan produk tidak valid. Muat ulang formulir.';
                    continue;
                }
                $id = isset($row['id']) && is_string($row['id']) && ctype_digit($row['id']) ? (int) $row['id'] : 0;
                if ($id > 0 && (! isset($active[$id]) || isset($seen[$id]))) {
                    $errors['products'] = 'Produk tidak termasuk pengajuan ini atau dikirim dua kali.';
                    continue;
                }
                $seen[$id] = $id > 0;
                $photo = $stage('photos.' . $slot, true);
                $existingPhoto = null;
                foreach ($existingDocuments as $file) {
                    if ($id > 0 && (int) $file['vendor_product_id'] === $id && $file['document_type'] === 'product_photo') {
                        $existingPhoto = $file;
                        break;
                    }
                }
                $draft['products'][$slot] = VendorForm::readFields($row, VendorForm::PRODUCT_FIELDS)
                    + ['id' => $id, 'photo' => $photo ?? $existingPhoto, 'new_photo' => $photo];
                if ($id > 0) {
                    $previousCategories[$slot] = (string) $active[$id]['category_id'];
                }
            }
        }
        $categories = array_map('strval', array_column($this->db->table('product_categories')->select('id')->where('is_active', 1)->get()->getResultArray(), 'id'));
        $errors += VendorForm::productErrors($draft['products'], $categories, $portal->maxProducts, $previousCategories);
        $remove = $request->getPost('remove_documents');
        foreach (VendorPortal::DOCUMENTS as $type => $definition) {
            $draft['documents'][$type] = $stage('documents.' . $type, false);
            $previous = array_filter($existingDocuments, static fn ($file) => $file['document_type'] === $type && $file['vendor_product_id'] === null);
            $removing = is_array($remove) && ($remove[$type] ?? '') === '1';
            if ($definition['required'] && $draft['documents'][$type] === null && ($previous === [] || $removing)) {
                $errors['documents.' . $type] = $definition['label'] . ' wajib tersedia. Unggah berkas sebelum menyimpan.';
            }
            if ($removing && ! $definition['required']) {
                $draft['remove_documents'][] = $type;
            }
        }

        return [$draft, $errors];
    }

    public function save(array $draft, ?int $id, int $version, int $actor): array
    {
        $this->requirePermission($actor, 'vendor_manage');
        $files = new VendorFiles(config(VendorPortal::class));
        $batch = bin2hex(random_bytes(16));
        $revisionCode = strtoupper(bin2hex(random_bytes(16)));
        $saved = null;
        try {
            return $this->transaction(function () use ($draft, $id, $version, $actor, $files, $batch, $revisionCode, &$saved): array {
                $now = gmdate('Y-m-d H:i:s');
                $timestamps = ['created_at' => $now, 'updated_at' => $now];
                $old = null;
                if ($id !== null) {
                    $query = $this->db->table('vendor_applications')->where('id', $id)->where('deleted_at', null)->getCompiledSelect();
                    $old = $this->db->query($query . ($this->db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : ''))->getRowArray();
                    if ($old === null || (int) $old['version'] !== $version) {
                        throw new InvalidArgumentException('Pengajuan telah berubah atau dihapus. Muat ulang halaman sebelum menyimpan.');
                    }
                }
                $company = VendorForm::companyForStorage($draft['company']);
                $newCode = $old === null;
                if ($old === null) {
                    $this->db->table('companies')->insert($company + $timestamps);
                    $companyId = (int) $this->db->insertID();
                    $registration = 'JM-' . strtoupper(bin2hex(random_bytes(12)));
                    $this->db->table('vendor_applications')->insert([
                        'company_id' => $companyId, 'registration_number' => $registration,
                        'submission_key_hash' => hash('sha256', $draft['id']), 'revision_code_hash' => password_hash($revisionCode, PASSWORD_DEFAULT),
                        'status' => Application::STATUS_PENDING, 'submitted_at' => $now, 'consented_at' => $now,
                    ] + $timestamps);
                    $id = (int) $this->db->insertID();
                } else {
                    $previousCompany = $this->db->table('companies')->where('id', $old['company_id'])->get()->getRowArray();
                    // A replaced contact may still know the old code.
                    $newCode = strtolower($previousCompany['email']) !== $company['email'];
                    $this->db->table('companies')->where('id', $old['company_id'])->update($company + ['updated_at' => $now]);
                    $this->db->table('vendor_applications')->where('id', $id)->where('version', $version)->update([
                        'status' => Application::STATUS_PENDING, 'version' => $version + 1, 'updated_at' => $now,
                        'access_version' => (int) $old['access_version'] + ($newCode ? 1 : 0),
                    ] + ($newCode ? ['revision_code_hash' => password_hash($revisionCode, PASSWORD_DEFAULT)] : []));
                    if ($this->db->affectedRows() !== 1) {
                        throw new InvalidArgumentException('Data telah diperbarui. Muat ulang halaman.');
                    }
                }
                $existing = array_column($this->db->table('vendor_products')->where('application_id', $id)->where('removed_at', null)->get()->getResultArray(), null, 'id');
                $kept = [];
                foreach ($draft['products'] as $product) {
                    $productId = (int) $product['id'];
                    $fields = VendorForm::productForStorage($product);
                    if ($productId > 0) {
                        if (! isset($existing[$productId]) || in_array($productId, $kept, true)) {
                            throw new InvalidArgumentException('Produk bukan milik pengajuan ini.');
                        }
                        $this->db->table('vendor_products')->where('id', $productId)->where('application_id', $id)->update($fields + ['updated_at' => $now]);
                    } else {
                        $this->db->table('vendor_products')->insert($fields + ['application_id' => $id] + $timestamps);
                        $productId = (int) $this->db->insertID();
                    }
                    $kept[] = $productId;
                    if ($product['new_photo'] !== null) {
                        $this->replaceDocument($id, $productId, 'product_photo', $draft['id'], $batch, $product['new_photo'], $files, $now);
                    }
                }
                foreach (array_diff(array_keys($existing), $kept) as $removed) {
                    $this->db->table('vendor_products')->where('id', $removed)->where('application_id', $id)->update(['removed_at' => $now, 'updated_at' => $now]);
                    $this->db->table('vendor_documents')->where('application_id', $id)->where('vendor_product_id', $removed)->where('retired_at', null)->update(['retired_at' => $now, 'updated_at' => $now]);
                }
                foreach ($draft['documents'] as $type => $file) {
                    if ($file !== null) {
                        $this->replaceDocument($id, null, $type, $draft['id'], $batch, $file, $files, $now);
                    } elseif (in_array($type, $draft['remove_documents'], true)) {
                        $this->db->table('vendor_documents')->where('application_id', $id)->where('document_type', $type)->where('retired_at', null)->update(['retired_at' => $now, 'updated_at' => $now]);
                    }
                }
                $this->db->table('application_status_histories')->insert([
                    'application_id' => $id, 'admin_id' => $actor, 'actor_type' => 'admin',
                    'previous_status' => $old['status'] ?? null, 'new_status' => Application::STATUS_PENDING,
                    'public_note' => $old === null ? 'Pengajuan dicatat oleh Super Admin berdasarkan data vendor.' : 'Data diperbarui Super Admin dan menunggu peninjauan ulang.',
                ] + $timestamps);
                $this->audit($actor, $old === null ? 'create_vendor' : 'update_vendor', 'vendor_application', $id, 'Data pengajuan vendor ' . ($old === null ? 'ditambahkan.' : 'diperbarui; keputusan perlu ditinjau ulang.'));

                return $saved = ['id' => $id, 'registration_number' => $old['registration_number'] ?? $registration, 'revision_code' => $newCode ? $revisionCode : null];
            });
        } catch (\Throwable $error) {
            // The connection can drop after the database has saved everything. Check before removing the
            // files; when the check itself fails, keep them, because saved data may refer to them.
            if ($this->committing) {
                $stored = $this->db->table('vendor_documents')->select('id')->like('storage_key', $batch . '/', 'after')->limit(1)->get();
                if ($stored === false) {
                    throw $error;
                }
                if ($stored->getRowArray() !== null) {
                    return $saved;
                }
            }
            $files->discardArchive($batch);
            throw $error;
        } finally {
            $files->discardDraft($draft['id']);
        }
    }

    /** Issue a replacement code. The old code and open Cek Status sessions stop working. */
    public function renewRevisionCode(int $id, int $version, int $actor): array
    {
        $this->requirePermission($actor, 'vendor_manage');
        $code = strtoupper(bin2hex(random_bytes(16)));

        return $this->transaction(function () use ($id, $version, $actor, $code): array {
            $row = $this->db->table('vendor_applications')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
            if ($row === null || (int) $row['version'] !== $version) {
                throw new InvalidArgumentException('Pengajuan telah berubah. Muat ulang halaman dan coba lagi.');
            }
            $this->db->table('vendor_applications')->where('id', $id)->where('version', $version)->where('deleted_at', null)->update([
                'revision_code_hash' => password_hash($code, PASSWORD_DEFAULT), 'version' => $version + 1,
                'access_version' => (int) $row['access_version'] + 1, 'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
            if ($this->db->affectedRows() !== 1) {
                throw new InvalidArgumentException('Pengajuan telah diperbarui. Muat ulang halaman.');
            }
            $this->audit($actor, 'renew_revision_code', 'vendor_application', $id, 'Kode revisi ' . $row['registration_number'] . ' dibuat ulang.');

            return ['registration_number' => $row['registration_number'], 'revision_code' => $code];
        });
    }

    public function archive(int $id, int $version, int $actor, bool $restore = false): void
    {
        $this->requirePermission($actor, 'vendor_manage');
        $this->transaction(function () use ($id, $version, $actor, $restore): void {
            $row = $this->db->table('vendor_applications')->where('id', $id)->get()->getRowArray();
            if ($row === null || (int) $row['version'] !== $version || ($row['deleted_at'] === null) === $restore) {
                throw new InvalidArgumentException('Pengajuan telah berubah. Muat ulang daftar dan coba lagi.');
            }
            $now = gmdate('Y-m-d H:i:s');
            $this->db->table('vendor_applications')->where('id', $id)->where('version', $version)->update([
                'deleted_at' => $restore ? null : $now, 'version' => $version + 1, 'access_version' => (int) $row['access_version'] + 1, 'updated_at' => $now,
            ]);
            if ($this->db->affectedRows() !== 1) {
                throw new InvalidArgumentException('Pengajuan telah diperbarui. Muat ulang daftar.');
            }
            $this->audit($actor, $restore ? 'restore_vendor' : 'archive_vendor', 'vendor_application', $id, $restore ? 'Pengajuan vendor dipulihkan.' : 'Pengajuan vendor dihapus dari daftar aktif; data diarsipkan.');
        });
    }

    /**
     * Archives every given application, or none when one of them has changed.
     *
     * @param array<int, int> $versions Version of each application, keyed by application ID.
     */
    public function archiveMany(array $versions, int $actor): void
    {
        $this->transaction(function () use ($versions, $actor): void {
            foreach ($versions as $id => $version) {
                $this->archive($id, $version, $actor);
            }
        });
    }

    private function replaceDocument(int $id, ?int $productId, string $type, string $draft, string $batch, array $file, VendorFiles $files, string $now): void
    {
        $query = $this->db->table('vendor_documents')->where('application_id', $id)->where('vendor_product_id', $productId)->where('document_type', $type)->where('retired_at', null);
        $previous = $query->get()->getRowArray();
        if ($previous !== null) {
            $this->db->table('vendor_documents')->where('id', $previous['id'])->update(['retired_at' => $now, 'updated_at' => $now]);
        }
        $this->db->table('vendor_documents')->insert([
            'application_id' => $id, 'vendor_product_id' => $productId, 'document_type' => $type, 'supersedes_id' => $previous['id'] ?? null,
            'storage_key' => $files->archive($draft, $batch, $file), 'original_name' => $file['original_name'], 'mime_type' => $file['mime_type'],
            'size_bytes' => $file['size_bytes'], 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
}
