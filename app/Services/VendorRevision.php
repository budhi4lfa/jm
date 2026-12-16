<?php

namespace App\Services;

use App\Models\VendorApplicationModel;
use CodeIgniter\Database\BaseConnection;
use Config\VendorPortal;
use RuntimeException;
use Throwable;

class VendorRevision
{
    public function __construct(
        private readonly BaseConnection $database,
        private readonly VendorFiles $files,
    ) {
    }

    public static function scope(?string $json): array
    {
        $data = json_decode($json ?? '', true, 8);
        $documents = is_array($data['documents'] ?? null) ? array_filter($data['documents'], 'is_string') : [];

        return [
            'company' => ($data['company'] ?? false) === true,
            'products' => ($data['products'] ?? false) === true,
            'documents' => array_values(array_intersect(array_keys(VendorPortal::DOCUMENTS), $documents)),
        ];
    }

    public static function hasTargets(array $scope): bool
    {
        return $scope['company'] || $scope['products'] || $scope['documents'] !== [];
    }

    public function createDraft(array $application, array $scope): array
    {
        $draft = [
            'id' => bin2hex(random_bytes(16)),
            'application_id' => (int) $application['id'],
            'version' => (int) $application['version'],
            'scope' => $scope,
            'company' => [],
            'products' => [],
            'documents' => [],
            'existing_documents' => [],
        ];

        if ($scope['company']) {
            $company = $this->database->table('companies')->where('id', $application['company_id'])->get()->getRowArray();
            if ($company === null) {
                throw new RuntimeException('The company for this application could not be loaded.');
            }
            $draft['company'] = $this->storedFields($company, VendorForm::COMPANY_FIELDS);
        }

        if ($scope['products']) {
            $products = $this->database->table('vendor_products')->where('application_id', $application['id'])
                ->where('removed_at', null)->orderBy('id')->get()->getResultArray();
            foreach ($products as $product) {
                $draft['products'][$product['id']] = $this->storedFields($product, VendorForm::PRODUCT_FIELDS)
                    + ['original_category_id' => (string) $product['category_id']];
            }
        }

        $documents = $this->database->table('vendor_documents')->select('id, vendor_product_id, document_type, original_name')
            ->where('application_id', $application['id'])->where('retired_at', null)->orderBy('id', 'DESC')->get()->getResultArray();
        foreach ($documents as $file) {
            $type = $file['document_type'];
            $productId = $file['vendor_product_id'];
            if ($type === 'product_photo' && isset($draft['products'][$productId])) {
                $draft['products'][$productId]['existing_photo'] ??= $file;
            } elseif ($productId === null && in_array($type, $scope['documents'], true)) {
                $draft['existing_documents'][$type] ??= $file;
            }
        }

        return $draft;
    }

    public function apply(array $application, #[\SensitiveParameter] array $draft): bool
    {
        $id = (int) $application['id'];
        $now = gmdate('Y-m-d H:i:s');
        $batch = bin2hex(random_bytes(16));
        $committing = false;

        if (! $this->database->transBegin()) {
            throw new RuntimeException('Could not start the revision transaction.');
        }

        try {
            $updated = $this->database->table('vendor_applications')->where('id', $id)
                ->where('version', $draft['version'])->where('status', VendorApplicationModel::STATUS_REVISION)->where('deleted_at', null)
                ->update(['status' => VendorApplicationModel::STATUS_IN_REVIEW, 'version' => $draft['version'] + 1, 'updated_at' => $now]);
            if (! $updated) {
                throw new RuntimeException('Could not update the application status.');
            }
            if ($this->database->affectedRows() !== 1) {
                $this->database->transRollback();

                return false;
            }

            if ($draft['scope']['company']) {
                $company = VendorForm::companyForStorage($draft['company']);
                unset($company['email']);
                if (! $this->database->table('companies')->where('id', $application['company_id'])->update($company + ['updated_at' => $now])) {
                    throw new RuntimeException('Could not update company data.');
                }
            }

            foreach ($draft['products'] as $productId => $product) {
                $fields = VendorForm::productForStorage($product);
                if (! $this->database->table('vendor_products')->where('id', $productId)->where('application_id', $id)
                    ->where('removed_at', null)->update($fields + ['updated_at' => $now])) {
                    throw new RuntimeException('Could not update the vendor product.');
                }
                if (! empty($product['photo'])) {
                    $this->replaceDocument($id, (int) $productId, 'product_photo', $product['photo'], $product['existing_photo'] ?? null, $draft['id'], $batch, $now);
                }
            }

            foreach ($draft['scope']['documents'] as $type) {
                $this->replaceDocument($id, null, $type, $draft['documents'][$type], $draft['existing_documents'][$type] ?? null, $draft['id'], $batch, $now);
            }

            if (! $this->database->table('application_status_histories')->insert([
                'application_id' => $id,
                'actor_type' => 'vendor',
                'previous_status' => VendorApplicationModel::STATUS_REVISION,
                'new_status' => VendorApplicationModel::STATUS_IN_REVIEW,
                'public_note' => 'Perbaikan telah dikirim dan akan ditinjau kembali.',
                'created_at' => $now,
                'updated_at' => $now,
            ]) || ! $this->database->transStatus()) {
                throw new RuntimeException('Could not save the revision history.');
            }

            $committing = true;
            if (! $this->database->transCommit()) {
                throw new RuntimeException('Could not confirm the revision commit.');
            }
        } catch (Throwable $error) {
            try {
                $this->database->transRollback();
                $this->database->resetTransStatus();
            } finally {
                if (! $committing) {
                    $this->files->discardArchive($batch);
                }
            }

            throw $error;
        }

        return true;
    }

    private function replaceDocument(int $id, ?int $productId, string $type, array $file, ?array $old, string $draft, string $batch, string $now): void
    {
        if ($old !== null) {
            $retired = $this->database->table('vendor_documents')->where('id', $old['id'])
                ->where('application_id', $id)->where('retired_at', null)->update(['retired_at' => $now, 'updated_at' => $now]);
            if (! $retired || $this->database->affectedRows() !== 1) {
                throw new RuntimeException('Could not retire the previous document.');
            }
        }

        if (! $this->database->table('vendor_documents')->insert([
            'application_id' => $id,
            'vendor_product_id' => $productId,
            'supersedes_id' => $old['id'] ?? null,
            'document_type' => $type,
            'storage_key' => $this->files->archive($draft, $batch, $file),
            'original_name' => $file['original_name'],
            'mime_type' => $file['mime_type'],
            'size_bytes' => $file['size_bytes'],
            'created_at' => $now,
            'updated_at' => $now,
        ])) {
            throw new RuntimeException('Could not save the revised document.');
        }
    }

    private function storedFields(array $row, array $fields): array
    {
        return VendorForm::readFields(array_map(static fn ($value): string => (string) $value, array_intersect_key($row, $fields)), $fields);
    }
}
