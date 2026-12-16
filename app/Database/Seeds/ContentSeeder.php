<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\RawSql;
use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $now = gmdate('Y-m-d H:i:s');

        if (! $this->db->transBegin()) {
            throw new RuntimeException('Gagal memulai transaksi data awal.');
        }

        try {
            foreach (['makanan' => 'Makanan', 'minuman' => 'Minuman', 'lainnya' => 'Lainnya'] as $slug => $name) {
                $this->insertIfMissing('product_categories', [
                    'slug' => $slug,
                    'name' => $name,
                    'is_active' => true,
                ], $now);
            }

            $this->insertIfMissing('company_profiles', [
                'profile_key' => 'main',
                'display_name' => 'Jember Mart',
            ], $now);

            $this->insertIfMissing('homepage_contents', [
                'section_key' => 'hero',
                'item_key' => 'main',
                'title' => 'Jember Mart',
                'body' => 'Lihat promo dan layanan Jember Mart atau ajukan kerja sama sebagai vendor.',
                'cta_label' => 'Lihat layanan',
                'cta_url' => '/layanan',
                'is_active' => true,
            ], $now);

            $this->insertIfMissing('homepage_contents', [
                'section_key' => 'vendor_cta',
                'item_key' => 'main',
                'title' => 'Ajukan kerja sama sebagai vendor',
                'cta_label' => 'Mulai pengajuan',
                'cta_url' => '/pengajuan-vendor',
                'is_active' => true,
            ], $now);

            $category = $this->db->table('product_categories')->where('slug', 'lainnya')->get()->getRowArray();

            $this->insertIfMissing('products', [
                'category_id' => $category['id'],
                'name' => 'Contoh produk',
                'slug' => 'contoh-produk',
                'is_active' => false,
            ], $now);

            $this->insertIfMissing('services', [
                'title' => 'Contoh layanan',
                'slug' => 'contoh-layanan',
                'description' => 'Isi dengan deskripsi layanan sebelum dipublikasikan.',
                'is_active' => false,
            ], $now);

            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Gagal menyimpan data awal.');
            }
        } catch (Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }

    private function insertIfMissing(string $table, array $row, string $now): void
    {
        // On a duplicate seed key, keep all existing values, including timestamps.
        $saved = $this->db->table($table)
            ->updateFields(['id' => new RawSql('`id`')])
            ->upsert($row + ['created_at' => $now, 'updated_at' => $now]);

        if ($saved === false) {
            throw new RuntimeException("Gagal menyiapkan data awal tabel {$table}.");
        }
    }
}
