<?php

namespace App\Controllers\Admin;

use App\Models\ContactMessageModel;
use App\Services\AdminAccessDenied;
use App\Services\ContactMessages;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Throwable;

class Messages extends Manage
{
    public function index(): ResponseInterface
    {
        [$filters, $errors] = $this->filters(ContactMessageModel::STATUS_LABELS);
        $listing = model(ContactMessageModel::class)->listing($filters, (int) $this->text($this->request->getGet('page')));

        return $this->render('Admin/message_list', $listing + compact('filters', 'errors') + ['query' => $this->query($filters), 'pageTitle' => 'Pesan Masuk']);
    }

    public function detail(string $id): ResponseInterface
    {
        (new ContactMessages(db_connect()))->markOpened((int) $id);

        return $this->render('Admin/message_detail', ['row' => $this->message($id), 'pageTitle' => 'Detail Pesan']);
    }

    public function status(string $id): ResponseInterface
    {
        $this->message($id);
        $status = $this->text($this->request->getPost('status'));
        $saved = $this->attempt(fn (ContactMessages $service) => $service->changeStatus((int) $id, $status, $this->version(), $this->actor()), 'Status pesan berhasil diperbarui.');

        // Opening the detail page again would mark an unread message as read.
        return redirect()->to(site_url('admin/pesan-masuk' . ($saved && $status === ContactMessageModel::STATUS_UNREAD ? '' : '/' . (int) $id)), 303);
    }

    public function confirm(string $id): ResponseInterface
    {
        return $this->render('Admin/message_delete', ['row' => $this->message($id), 'pageTitle' => 'Hapus Pesan']);
    }

    public function delete(string $id): ResponseInterface
    {
        $this->message($id);
        $this->attempt(fn (ContactMessages $service) => $service->delete([(int) $id => $this->version()], $this->actor()), 'Pesan berhasil dihapus.');

        return redirect()->to(site_url('admin/pesan-masuk'), 303);
    }

    /** The list posts the selection here first; only the confirmation page sends the confirm field. */
    public function deleteSelected(): ResponseInterface
    {
        $query = $this->query($this->filters(ContactMessageModel::STATUS_LABELS)[0]);
        $versions = $this->selection('messages');
        $rows = model(ContactMessageModel::class)->records(array_keys($versions));
        if ($versions === []) {
            session()->setFlashdata('admin_error', 'Pilih minimal satu pesan yang ingin dihapus.');
        } elseif ($this->request->getPost('confirm') === '1') {
            $this->attempt(fn (ContactMessages $service) => $service->delete($versions, $this->actor()), count($versions) . ' pesan berhasil dihapus.');
        } elseif (count($rows) !== count($versions)) {
            session()->setFlashdata('admin_error', 'Sebagian pesan sudah dihapus. Periksa daftar terbaru, lalu pilih kembali.');
        } else {
            return $this->render('Admin/message_delete_selected', compact('rows', 'versions', 'query') + ['pageTitle' => 'Hapus Pesan']);
        }

        return redirect()->to(site_url('admin/pesan-masuk') . $query, 303);
    }

    private function message(string $id): array
    {
        return $this->found(model(ContactMessageModel::class)->record((int) $id));
    }

    private function attempt(callable $operation, string $notice): bool
    {
        try {
            $operation(new ContactMessages(db_connect()));
            session()->setFlashdata('admin_notice', $notice);

            return true;
        } catch (AdminAccessDenied | InvalidArgumentException $error) {
            session()->setFlashdata('admin_error', $error->getMessage());
        } catch (Throwable $error) {
            log_message('error', 'Admin contact message change failed ({class}).', ['class' => $error::class]);
            session()->setFlashdata('admin_error', 'Perubahan gagal disimpan. Silakan coba kembali.');
        }

        return false;
    }
}
