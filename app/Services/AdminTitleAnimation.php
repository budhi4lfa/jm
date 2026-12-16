<?php

namespace App\Services;

use Config\TitleAnimation;
use InvalidArgumentException;
use RuntimeException;

class AdminTitleAnimation extends AdminWrite
{
    public function row(): ?array
    {
        return $this->db->table('homepage_contents')->where('section_key', TitleAnimation::SECTION)->where('item_key', 'main')->get()->getRowArray();
    }

    /** @return array{0: array<string, string>, 1: array<string, string>} */
    public function validate(mixed $input): array
    {
        $data = $errors = [];
        foreach (TitleAnimation::PAGES as $page => [$label]) {
            $effect = is_array($input) ? ($input[$page] ?? null) : null;
            if (is_string($effect) && isset(TitleAnimation::EFFECTS[$effect])) {
                $data[$page] = $effect;
            } else {
                $errors[$page] = 'Pilih animasi yang tersedia untuk halaman ' . $label . '.';
            }
        }

        return [$data, $errors];
    }

    public function save(array $data, int $version, int $admin): void
    {
        $this->transaction(function () use ($data, $version, $admin): void {
            $this->requirePermission($admin, 'content');
            $now = gmdate('Y-m-d H:i:s');
            $old = $this->row();
            $values = ['body' => json_encode($data, JSON_THROW_ON_ERROR), 'updated_at' => $now];
            // The form carries version 0 until the settings are saved for the first time.
            if ((int) ($old['record_version'] ?? 0) !== $version) {
                throw new InvalidArgumentException('Pengaturan telah berubah. Muat ulang halaman sebelum menyimpan.');
            }
            if ($old === null) {
                if (! $this->db->table('homepage_contents')->insert($values + ['section_key' => TitleAnimation::SECTION, 'item_key' => 'main',
                    'title' => 'Animasi judul halaman', 'display_order' => 0, 'is_active' => 1, 'created_at' => $now])) {
                    throw new RuntimeException('Pengaturan gagal disimpan.');
                }
                $id = (int) $this->db->insertID();
            } else {
                $id = (int) $old['id'];
                $this->db->table('homepage_contents')->where('id', $id)->where('record_version', $version)->update($values + ['record_version' => $version + 1]);
                if ($this->db->affectedRows() !== 1) {
                    throw new InvalidArgumentException('Pengaturan telah berubah. Muat ulang halaman sebelum menyimpan.');
                }
            }
            $this->audit($admin, $old === null ? 'create' : 'update', 'homepage_contents', $id, 'Animasi judul halaman disimpan.');
        });
    }
}
