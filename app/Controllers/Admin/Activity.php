<?php

namespace App\Controllers\Admin;

use App\Models\AdminActivityModel;
use App\Services\AdminActivityLog;
use App\Services\AdminSession;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Throwable;

class Activity extends Manage
{
    public function index(): ResponseInterface
    {
        $model = model(AdminActivityModel::class);
        [$filters, $errors] = $this->filters();
        $total = $model->total($filters);
        $page = min(max(1, (int) $this->text($this->request->getGet('page'))), max(1, (int) ceil($total / 15)));
        $rows = $model->recent((new AdminSession())->current() ?? [], 15, ($page - 1) * 15, $filters);

        return $this->render('Admin/activity', compact('rows', 'total', 'page', 'filters', 'errors') + ['query' => $this->query($filters), 'pageTitle' => 'Aktivitas Admin']);
    }

    /** The list posts the selection here first; only the confirmation page sends the confirm field. */
    public function deleteSelected(): ResponseInterface
    {
        $query = $this->query($this->filters()[0]);
        $back = url_to('admin.activity') . $query;
        $versions = $this->selection('activities');
        $rows = model(AdminActivityModel::class)->records(array_keys($versions));
        if ($versions === []) {
            session()->setFlashdata('admin_error', 'Pilih minimal satu catatan aktivitas yang ingin dihapus.');
        } elseif (count($rows) !== count($versions)) {
            session()->setFlashdata('admin_error', 'Sebagian catatan sudah dihapus. Periksa daftar terbaru, lalu pilih kembali.');
        } elseif ($this->request->getPost('confirm') !== '1') {
            $zone = new \DateTimeZone('Asia/Jakarta');
            return $this->render('Admin/delete_selected', compact('versions', 'back') + [
                'pageTitle' => 'Hapus Aktivitas Admin', 'field' => 'activities', 'noun' => 'catatan aktivitas',
                'action' => site_url('admin/aktivitas/hapus') . $query,
                'explanation' => 'Catatan aktivitas dihapus permanen dan tidak dapat dikembalikan. Penghapusan ini akan dicatat sebagai aktivitas baru.',
                'submitLabel' => 'Ya, hapus ' . count($versions) . ' catatan',
                'items' => array_map(static fn (array $row): array => [$row['summary'] ?? $row['action'], $row['admin_name'] . ' · '
                    . (new \DateTimeImmutable($row['created_at'], new \DateTimeZone('UTC')))->setTimezone($zone)->format('d/m/Y H:i') . ' WIB'], $rows),
            ]);
        } else {
            try {
                (new AdminActivityLog(db_connect()))->delete(array_keys($versions), $this->actor());
                session()->setFlashdata('admin_notice', count($versions) . ' catatan aktivitas berhasil dihapus.');
            } catch (InvalidArgumentException $error) {
                session()->setFlashdata('admin_error', $error->getMessage());
            } catch (Throwable $error) {
                log_message('error', 'Admin activity delete failed ({class}).', ['class' => $error::class]);
                session()->setFlashdata('admin_error', 'Catatan aktivitas gagal dihapus. Silakan coba kembali.');
            }
        }

        return redirect()->to($back, 303);
    }
}
