<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\RawSql;
use CodeIgniter\Database\Seeder;
use InvalidArgumentException;
use RuntimeException;

class BootstrapAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower(trim((string) env('jembermart.admin.email', '')));

        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Isi jembermart.admin.email dengan alamat email admin yang valid.');
        }

        if ($this->db->table('admins')->where('email', $email)->countAllResults() > 0) {
            return;
        }

        $name = trim((string) env('jembermart.admin.name', 'Administrator'));
        $password = (string) env('jembermart.admin.password', '');

        if ($name === '' || mb_strlen($name) > 120) {
            throw new InvalidArgumentException('Nama admin harus berisi 1 sampai 120 karakter.');
        }

        if (mb_strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new InvalidArgumentException('Kata sandi admin harus berisi minimal 12 karakter dan maksimal 72 byte.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $statement = $this->db->table('admins')
            ->updateFields(['id' => new RawSql('`id`')])
            ->setData([
                'name' => $name,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'super_admin',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->getCompiledUpsert();

        if ($this->db->query($statement) === false) {
            throw new RuntimeException('Gagal membuat akun Super Admin.');
        }
    }
}
