<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

class AdminWrite
{
    /** True once a commit was sent, so a later error no longer proves that nothing was saved. */
    protected bool $committing = false;

    public function __construct(protected readonly BaseConnection $db)
    {
    }

    public function transaction(callable $operation): mixed
    {
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Transaksi tidak dapat dimulai.');
        }
        $this->committing = false;
        try {
            $result = $operation();
            if (! $this->db->transStatus()) {
                throw new RuntimeException('Perubahan gagal disimpan.');
            }
            $this->committing = true;
            if (! $this->db->transCommit()) {
                throw new RuntimeException('Perubahan gagal disimpan.');
            }

            return $result;
        } catch (Throwable $error) {
            $this->db->transRollback();
            $this->db->resetTransStatus();
            throw $error;
        }
    }

    protected function requirePermission(int $id, string $permission): array
    {
        $admin = $this->db->table('admins')->select('id, role')->where('id', $id)->where('is_active', 1)->get()->getRowArray();
        if ($admin === null || ! \App\Models\AdminModel::can($admin, $permission)) {
            throw new AdminAccessDenied('Akses ditolak. Tindakan ini tidak tersedia untuk peran Anda.');
        }

        return $admin;
    }

    public function audit(int $admin, string $action, string $entity, int $id, string $summary): void
    {
        $now = gmdate('Y-m-d H:i:s');
        if (! $this->db->table('admin_activity_logs')->insert([
            'admin_id' => $admin, 'action' => $action, 'entity_type' => $entity, 'entity_id' => $id,
            'summary' => $summary, 'created_at' => $now, 'updated_at' => $now,
        ])) {
            throw new RuntimeException('Aktivitas admin gagal dicatat.');
        }
    }
}
