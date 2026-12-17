<?php

namespace App\Controllers\Admin;

use App\Services\AdminAccounts;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Throwable;

class Accounts extends Manage
{
    private const COLUMNS = 'id, name, email, role, is_active, record_version';

    public function index(): ResponseInterface
    {
        return $this->directory();
    }

    private function directory(array $createValues = [], array $createErrors = []): ResponseInterface
    {
        $search = $this->text($this->request->getGet('q'));
        $role = $this->text($this->request->getGet('role'));
        $role = isset(\App\Models\AdminModel::ROLES[$role]) ? $role : '';
        $active = $this->text($this->request->getGet('active'));
        $active = in_array($active, ['0', '1'], true) ? $active : '';
        $query = db_connect()->table('admins')->select(self::COLUMNS);
        if ($search !== '') {
            $query->groupStart()->like('name', $search)->orLike('email', $search)->groupEnd();
        }
        if ($role !== '') {
            $query->where('role', $role);
        }
        if ($active !== '') {
            $query->where('is_active', (int) $active);
        }
        $total = $query->countAllResults(false);
        $page = min(max(1, (int) $this->text($this->request->getGet('page'))), max(1, (int) ceil($total / 15)));
        $rows = $query->orderBy('id')->limit(15, ($page - 1) * 15)->get()->getResultArray();

        $counts = array_fill_keys(array_keys(\App\Models\AdminModel::ROLES), 0);
        foreach (db_connect()->table('admins')->select('role')->selectCount('id', 'quantity')->groupBy('role')->get()->getResultArray() as $group) {
            $counts[$group['role']] = (int) $group['quantity'];
        }

        return $this->render('Admin/accounts', compact('rows', 'search', 'role', 'active', 'total', 'page', 'counts', 'createValues', 'createErrors')
            + ['pageTitle' => 'Akun Admin', 'paginationUrl' => site_url('admin/admin-users')], $createErrors === [] ? 200 : 422);
    }

    public function form(string $id = '0'): ResponseInterface
    {
        $row = (int) $id ? $this->account((int) $id) : [];

        return $this->render('Admin/account_form', compact('row') + ['errors' => [], 'pageTitle' => 'Kelola Akun Admin']);
    }

    public function save(string $id = '0'): ResponseInterface
    {
        $old = (int) $id ? $this->account((int) $id) : null;
        $service = new AdminAccounts(db_connect());
        [$data, $errors] = $service->validate($this->request->getPost(), $old === null);
        $actor = $this->actor();
        if ($errors === []) {
            try {
                $saved = $service->save($data, $old === null ? null : (int) $id, $this->version(), $actor);
                if ($saved === $actor) {
                    session()->remove('jembermart_admin_auth');
                    session()->setFlashdata('admin_notice', 'Akun Anda diperbarui. Silakan masuk kembali.');

                    return redirect()->to(url_to('admin.login'), 303);
                }
                session()->setFlashdata('admin_notice', 'Akun berhasil disimpan. Sesi lama akun yang diubah telah diakhiri.');

                return redirect()->to(site_url('admin/admin-users'), 303);
            } catch (InvalidArgumentException $error) {
                $errors['_form'] = $error->getMessage();
            } catch (Throwable $error) {
                log_message('error', 'Admin account save failed ({class}).', ['class' => $error::class]);
                $errors['_form'] = 'Akun gagal disimpan. Periksa data dan coba kembali.';
            }
        }
        unset($data['password']);
        $row = $data + ($old ?? []);
        $row['record_version'] = $this->version();

        if ($old === null && $this->request->getPost('from_directory') === '1') {
            return $this->directory($row, $errors);
        }

        return $this->render('Admin/account_form', compact('row', 'errors') + ['pageTitle' => 'Kelola Akun Admin'], 422);
    }

    private function account(int $id): array
    {
        return $this->found(db_connect()->table('admins')->select(self::COLUMNS)->where('id', $id)->get()->getRowArray());
    }
}
