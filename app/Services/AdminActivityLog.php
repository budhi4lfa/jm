<?php

namespace App\Services;

use InvalidArgumentException;

class AdminActivityLog extends AdminWrite
{
    /**
     * Deletes every given entry, or none when one is already gone. The deletion itself is recorded.
     *
     * @param list<int> $ids
     */
    public function delete(array $ids, int $actor): void
    {
        $this->transaction(function () use ($ids, $actor): void {
            $this->requirePermission($actor, 'activity');
            if ($ids !== []) {
                $this->db->table('admin_activity_logs')->whereIn('id', $ids)->delete();
            }
            if ($ids === [] || $this->db->affectedRows() !== count($ids)) {
                throw new InvalidArgumentException('Sebagian catatan sudah dihapus. Periksa daftar terbaru, lalu pilih kembali.');
            }
            $now = gmdate('Y-m-d H:i:s');
            if (! $this->db->table('admin_activity_logs')->insert([
                'admin_id' => $actor, 'action' => 'delete_activity', 'entity_type' => 'admin_activity_logs',
                'summary' => count($ids) . ' catatan aktivitas dihapus.', 'created_at' => $now, 'updated_at' => $now,
            ])) {
                throw new \RuntimeException('Aktivitas admin gagal dicatat.');
            }
        });
    }
}
