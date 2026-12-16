<?php

namespace App\Services;

use App\Models\VendorApplicationModel;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

class VendorSubmission
{
    public function __construct(
        private readonly BaseConnection $database,
        private readonly VendorFiles $files,
    ) {
    }

    public function submit(#[\SensitiveParameter] array $draft): array
    {
        $applications = new VendorApplicationModel($this->database);
        $hash = hash('sha256', $draft['id']);
        $previous = $applications->receiptBySubmissionKey($hash);
        if ($previous !== null) {
            return $this->receipt($draft, $previous);
        }

        $registration = 'JM-' . strtoupper(bin2hex(random_bytes(12)));
        $batch = bin2hex(random_bytes(16));
        $now = gmdate('Y-m-d H:i:s');
        $timestamps = ['created_at' => $now, 'updated_at' => $now];
        $committing = false;

        if (! $this->database->transBegin()) {
            throw new RuntimeException('Could not start the vendor submission transaction.');
        }

        try {
            $company = VendorForm::companyForStorage($draft['company']);
            $companyId = $this->insert('companies', $company + $timestamps);

            $applicationId = $this->insert('vendor_applications', [
                'company_id' => $companyId,
                'registration_number' => $registration,
                'submission_key_hash' => $hash,
                'revision_code_hash' => password_hash($draft['revision_code'], PASSWORD_DEFAULT),
                'status' => VendorApplicationModel::STATUS_PENDING,
                'submitted_at' => $now,
                'consented_at' => $now,
            ] + $timestamps);

            foreach ($draft['products'] as $product) {
                $photo = $product['photo'];
                $product = VendorForm::productForStorage($product);
                $productId = $this->insert('vendor_products', $product + ['application_id' => $applicationId] + $timestamps);
                $this->saveDocument($draft['id'], $batch, $applicationId, 'product_photo', $photo, $timestamps, $productId);
            }

            foreach ($draft['documents'] as $type => $file) {
                $this->saveDocument($draft['id'], $batch, $applicationId, $type, $file, $timestamps);
            }

            $this->insert('application_status_histories', [
                'application_id' => $applicationId,
                'actor_type' => 'vendor',
                'new_status' => VendorApplicationModel::STATUS_PENDING,
                'public_note' => 'Pengajuan diterima dan menunggu peninjauan.',
            ] + $timestamps);

            if (! $this->database->transStatus()) {
                throw new RuntimeException('Vendor submission transaction failed.');
            }
            $committing = true;
            if (! $this->database->transCommit()) {
                throw new RuntimeException('Could not confirm the vendor submission commit.');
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

            $previous = $applications->receiptBySubmissionKey($hash);
            if ($previous !== null) {
                return $this->receipt($draft, $previous);
            }
            if ($committing) {
                $this->files->discardArchive($batch);
            }

            throw $error;
        }

        return ['id' => $draft['id'], 'registration_number' => $registration, 'revision_code' => $draft['revision_code']];
    }

    private function receipt(#[\SensitiveParameter] array $draft, #[\SensitiveParameter] array $existing): array
    {
        if (! password_verify($draft['revision_code'], $existing['revision_code_hash'])) {
            throw new RuntimeException('Vendor receipt cannot be recovered for this session.');
        }

        return [
            'id' => $draft['id'],
            'registration_number' => $existing['registration_number'],
            'revision_code' => $draft['revision_code'],
        ];
    }

    private function saveDocument(
        string $draft,
        string $batch,
        int $applicationId,
        string $type,
        array $file,
        array $timestamps,
        ?int $productId = null,
    ): void {
        $this->insert('vendor_documents', [
            'application_id' => $applicationId,
            'vendor_product_id' => $productId,
            'document_type' => $type,
            'storage_key' => $this->files->archive($draft, $batch, $file),
            'original_name' => $file['original_name'],
            'mime_type' => $file['mime_type'],
            'size_bytes' => $file['size_bytes'],
        ] + $timestamps);
    }

    private function insert(string $table, array $row): int
    {
        if (! $this->database->table($table)->insert($row)) {
            throw new RuntimeException("Could not insert vendor data into {$table}.");
        }

        return (int) $this->database->insertID();
    }
}
