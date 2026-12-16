<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class VendorApplicationModel extends Model
{
    public const STATUS_PENDING = 'pending_review';
    public const STATUS_IN_REVIEW = 'in_review';
    public const STATUS_REVISION = 'needs_revision';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Menunggu Review',
        self::STATUS_IN_REVIEW => 'Sedang Ditinjau',
        self::STATUS_REVISION => 'Perlu Revisi',
        self::STATUS_APPROVED => 'Disetujui',
        self::STATUS_REJECTED => 'Ditolak',
    ];

    protected $table = 'vendor_applications';
    protected $allowedFields = [
        'company_id', 'registration_number', 'submission_key_hash', 'revision_code_hash',
        'status', 'version', 'submitted_at', 'consented_at',
    ];
    protected $useTimestamps = true;

    public function receiptBySubmissionKey(string $hash): ?array
    {
        return $this->builder()->select('registration_number, revision_code_hash')
            ->where('submission_key_hash', $hash)->get()->getRowArray();
    }

    public function trackingByCredentials(string $registration, string $email): ?array
    {
        return $this->trackingQuery()->where('a.registration_number', $registration)
            ->where('c.email', $email)->get()->getRowArray();
    }

    public function trackingById(int $id): ?array
    {
        return $this->trackingQuery()->where('a.id', $id)->get()->getRowArray();
    }

    public function publicTimeline(int $id): array
    {
        return $this->db->table('application_status_histories')
            ->select('id, new_status, public_note, created_at')->where('application_id', $id)
            ->orderBy('created_at')->orderBy('id')->get()->getResultArray();
    }

    public function lastRevisionRequest(int $id): ?array
    {
        return $this->db->table('application_status_histories')->select('id, public_note, revision_targets')
            ->where('application_id', $id)->where('actor_type', 'admin')->where('new_status', self::STATUS_REVISION)
            ->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->get()->getRowArray();
    }

    private function trackingQuery(): BaseBuilder
    {
        return $this->db->table('vendor_applications a')
            ->select('a.id, a.company_id, a.registration_number, a.status, a.version, a.access_version, a.submitted_at, c.name AS company_name')
            ->join('companies c', 'c.id = a.company_id')->where('a.deleted_at', null);
    }
}
