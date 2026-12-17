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
        [$filters, $errors] = $this->filters();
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
        $query = $this->query($this->filters()[0]);
        $versions = $this->selection();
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

    /** @return array<int, int> */
    private function selection(): array
    {
        $versions = [];
        $posted = $this->request->getPost('messages');
        foreach (array_slice(is_array($posted) ? $posted : [], 0, ContactMessageModel::PER_PAGE, true) as $id => $version) {
            if (is_int($id) && $id > 0 && is_string($version) && preg_match('/\A[0-9]{1,9}\z/', $version) === 1) {
                $versions[$id] = (int) $version;
            }
        }

        return $versions;
    }

    /** @return array{0: array<string, string>, 1: list<string>} */
    private function filters(): array
    {
        $filters = $errors = [];
        foreach (['q', 'status', 'from', 'to'] as $key) {
            $filters[$key] = $this->text($this->request->getGet($key));
        }
        if (! isset(ContactMessageModel::STATUS_LABELS[$filters['status']])) {
            $filters['status'] = '';
        }
        foreach (['from', 'to'] as $key) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $filters[$key]);
            if ($filters[$key] !== '' && ($date === false || $date->format('Y-m-d') !== $filters[$key])) {
                $errors[] = 'Format tanggal tidak valid.';
                $filters[$key] = '';
            }
        }
        if ($filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
            $errors[] = 'Tanggal awal harus sebelum atau sama dengan tanggal akhir.';
        }

        return [$filters, $errors];
    }

    /** Keeps the active filters while messages are deleted. */
    private function query(array $filters): string
    {
        $active = array_filter($filters, static fn (string $value): bool => $value !== '');

        return $active === [] ? '' : '?' . http_build_query($active);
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
