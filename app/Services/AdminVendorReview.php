<?php

namespace App\Services;

use App\Models\VendorApplicationModel as Application;
use InvalidArgumentException;

class AdminVendorReview extends AdminWrite
{
    public const TRANSITIONS = [
        Application::STATUS_PENDING => [Application::STATUS_IN_REVIEW],
        Application::STATUS_IN_REVIEW => [Application::STATUS_REVISION, Application::STATUS_APPROVED, Application::STATUS_REJECTED],
        Application::STATUS_REVISION => [Application::STATUS_IN_REVIEW],
        Application::STATUS_APPROVED => [],
        Application::STATUS_REJECTED => [],
    ];

    public static function transitions(string $current, string $role): array
    {
        if ($role === 'reviewer') {
            return in_array($current, [Application::STATUS_PENDING, Application::STATUS_IN_REVIEW], true)
                ? [Application::STATUS_APPROVED, Application::STATUS_REJECTED] : [];
        }
        if ($role !== 'super_admin') {
            return [];
        }

        return in_array($current, [Application::STATUS_APPROVED, Application::STATUS_REJECTED], true)
            ? [Application::STATUS_IN_REVIEW] : (self::TRANSITIONS[$current] ?? []);
    }

    public function change(int $id, int $version, string $status, string $publicNote, string $internalNote, array $scope, int $admin): void
    {
        $actor = $this->requirePermission($admin, 'vendor_decide');
        if ($actor['role'] === 'reviewer' && ! in_array($status, [Application::STATUS_APPROVED, Application::STATUS_REJECTED], true)) {
            throw new AdminAccessDenied('Admin Vendor hanya dapat membaca, menyetujui, dan menolak pengajuan.');
        }
        if (mb_strlen($publicNote) > 4000 || mb_strlen($internalNote) > 4000 || ! isset(Application::STATUS_LABELS[$status])) {
            throw new InvalidArgumentException('Status atau panjang catatan tidak valid (maksimal 4.000 karakter).');
        }
        if (in_array($status, [Application::STATUS_REVISION, Application::STATUS_REJECTED], true) && trim($publicNote) === '') {
            throw new InvalidArgumentException('Alasan revisi atau penolakan wajib diisi untuk vendor.');
        }
        $scope = VendorRevision::scope(json_encode($scope));
        if ($status === Application::STATUS_REVISION && ! VendorRevision::hasTargets($scope)) {
            throw new InvalidArgumentException('Pilih minimal satu bagian yang harus direvisi.');
        }
        $this->transaction(function () use ($id, $version, $status, $publicNote, $internalNote, $scope, $admin, $actor): void {
            $old = $this->db->table('vendor_applications')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
            if ($old === null || ! in_array($status, self::transitions($old['status'], $actor['role']), true)) {
                throw new InvalidArgumentException('Perubahan status tidak diizinkan. Muat ulang detail pengajuan.');
            }
            $now = gmdate('Y-m-d H:i:s');
            if (in_array($old['status'], [Application::STATUS_APPROVED, Application::STATUS_REJECTED], true) && trim($publicNote) === '') {
                throw new InvalidArgumentException('Isi alasan membuka kembali peninjauan agar vendor memahami perubahan keputusan.');
            }
            $this->db->table('vendor_applications')->where('id', $id)->where('version', $version)->where('status', $old['status'])->where('deleted_at', null)
                ->update(['status' => $status, 'version' => $version + 1, 'updated_at' => $now]);
            if ($this->db->affectedRows() !== 1) {
                throw new InvalidArgumentException('Pengajuan telah diperbarui admin atau vendor lain. Muat ulang halaman.');
            }
            $this->db->table('application_status_histories')->insert([
                'application_id' => $id, 'admin_id' => $admin, 'actor_type' => 'admin',
                'previous_status' => $old['status'], 'new_status' => $status,
                'public_note' => trim($publicNote) === '' ? null : trim($publicNote),
                'internal_note' => trim($internalNote) === '' ? null : trim($internalNote),
                'revision_targets' => $status === Application::STATUS_REVISION ? json_encode($scope) : null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->audit($admin, 'change_status', 'vendor_application', $id, 'Status ' . $old['registration_number'] . ' menjadi ' . Application::STATUS_LABELS[$status] . '.');
        });
    }
}
