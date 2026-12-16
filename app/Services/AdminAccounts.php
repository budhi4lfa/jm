<?php

namespace App\Services;

use App\Models\AdminModel;
use InvalidArgumentException;
use RuntimeException;

class AdminAccounts extends AdminWrite
{
    public function validate(#[\SensitiveParameter] array $input, bool $creating): array
    {
        $data = [];
        foreach (['name', 'email', 'role', 'is_active', 'password', 'password_confirm'] as $field) {
            $value = $input[$field] ?? ($field === 'is_active' ? '0' : '');
            $data[$field] = is_string($value) ? ($field === 'password' || $field === 'password_confirm' ? $value : trim($value)) : '';
        }
        $data['email'] = strtolower($data['email']);
        $rules = [
            'name' => ['label' => 'Nama', 'rules' => 'required|max_length[120]'],
            'email' => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[254]'],
            'role' => ['label' => 'Peran', 'rules' => 'required|in_list[' . implode(',', array_keys(AdminModel::ROLES)) . ']'],
            'is_active' => ['label' => 'Status aktif', 'rules' => 'required|in_list[0,1]'],
        ];
        $validation = service('validation', null, false);
        $messages = [
            'required' => '{field} wajib diisi.', 'max_length' => '{field} maksimal {param} karakter.',
            'valid_email' => 'Masukkan alamat email yang benar.', 'in_list' => 'Pilih {field} yang tersedia.',
        ];
        $validation->setRules($rules, array_fill_keys(array_keys($rules), $messages))->run($data);
        $errors = $validation->getErrors();
        if ($creating || $data['password'] !== '' || $data['password_confirm'] !== '') {
            if (mb_strlen($data['password']) < 12 || strlen($data['password']) > 72 || str_contains($data['password'], "\0")) {
                $errors['password'] = 'Gunakan kata sandi minimal 12 karakter dan maksimal 72 byte.';
            } elseif ($data['password'] !== $data['password_confirm']) {
                $errors['password_confirm'] = 'Konfirmasi kata sandi tidak sama.';
            }
        }
        unset($data['password_confirm']);

        return [$data, $errors];
    }

    public function save(#[\SensitiveParameter] array $data, ?int $id, int $version, int $actor): int
    {
        return $this->transaction(function () use ($data, $id, $version, $actor): int {
            // Serialize permission changes using active Super Admin rows.
            $builder = $this->db->table('admins')->select('id')->where('role', 'super_admin')->where('is_active', 1)->orderBy('id');
            $sql = $builder->getCompiledSelect();
            if ($this->db->DBDriver === 'MySQLi') {
                $sql .= ' FOR UPDATE';
            }
            $supers = $this->db->query($sql)->getResultArray();
            $old = $id === null ? null : $this->db->table('admins')->where('id', $id)->get()->getRowArray();
            if ($id !== null && $old === null) {
                throw new InvalidArgumentException('Akun tidak ditemukan.');
            }
            if ($this->db->table('admins')->where('email', $data['email'])->where('id !=', $id ?? 0)->countAllResults()) {
                throw new InvalidArgumentException('Email sudah digunakan akun lain.');
            }
            if ($id === $actor && ($data['role'] !== $old['role'] || (int) $data['is_active'] !== 1)) {
                throw new InvalidArgumentException('Peran dan status aktif akun sendiri tidak dapat diubah.');
            }
            if ($old !== null && $old['role'] === 'super_admin' && (int) $old['is_active'] === 1
                && ($data['role'] !== 'super_admin' || (int) $data['is_active'] !== 1) && count($supers) <= 1) {
                throw new InvalidArgumentException('Minimal satu Super Admin aktif harus tersedia.');
            }
            $password = $data['password'];
            unset($data['password']);
            if ($password !== '') {
                $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            }
            $now = gmdate('Y-m-d H:i:s');
            $data['updated_at'] = $now;
            if ($old === null) {
                if (! $this->db->table('admins')->insert($data + ['created_at' => $now])) {
                    throw new RuntimeException('Akun gagal dibuat.');
                }
                $id = (int) $this->db->insertID();
            } else {
                $data['session_version'] = (int) $old['session_version'] + 1;
                $data['record_version'] = $version + 1;
                $this->db->table('admins')->where('id', $id)->where('record_version', $version)->update($data);
                if ($this->db->affectedRows() !== 1) {
                    throw new InvalidArgumentException('Akun telah berubah. Muat ulang halaman sebelum menyimpan.');
                }
            }
            $this->audit($actor, $old === null ? 'create_admin' : 'update_admin', 'admins', $id, $old === null ? 'Akun admin ditambahkan.' : 'Akun admin diperbarui; sesi sebelumnya berakhir.');

            return $id;
        });
    }
}
