<?php

namespace App\Services;

use Config\SectionTitles;
use InvalidArgumentException;
use RuntimeException;

class AdminSectionTitles extends AdminWrite
{
    public function row(): ?array
    {
        return $this->db->table('homepage_contents')->where('section_key', SectionTitles::SECTION)->where('item_key', 'main')->get()->getRowArray();
    }

    /** @return array{0: array<string, string>, 1: array<string, string>} */
    public function validate(array $input): array
    {
        $data = $errors = [];
        foreach (SectionTitles::FIELDS as $key => [, $label, $default, $max]) {
            $value = is_string($input[$key] ?? null) ? trim(preg_replace('/\s+/u', ' ', mb_scrub($input[$key], 'UTF-8'))) : '';
            if (mb_strlen($value) > $max) {
                $errors[$key] = $label . ' maksimal ' . $max . ' karakter.';
            }
            // Blank or default text is not stored, so the page keeps following the built-in text.
            if ($value !== '' && $value !== $default) {
                $data[$key] = $value;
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
            $values = ['body' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT), 'updated_at' => $now];
            // The form carries version 0 until the titles are saved for the first time.
            if ((int) ($old['record_version'] ?? 0) !== $version) {
                throw new InvalidArgumentException('Judul bagian telah diubah admin lain. Muat ulang halaman sebelum menyimpan.');
            }
            if ($old === null) {
                if (! $this->db->table('homepage_contents')->insert($values + ['section_key' => SectionTitles::SECTION, 'item_key' => 'main',
                    'title' => 'Judul bagian halaman', 'display_order' => 0, 'is_active' => 1, 'created_at' => $now])) {
                    throw new RuntimeException('Judul bagian gagal disimpan.');
                }
                $id = (int) $this->db->insertID();
            } else {
                $id = (int) $old['id'];
                $this->db->table('homepage_contents')->where('id', $id)->where('record_version', $version)->update($values + ['record_version' => $version + 1]);
                if ($this->db->affectedRows() !== 1) {
                    throw new InvalidArgumentException('Judul bagian telah diubah admin lain. Muat ulang halaman sebelum menyimpan.');
                }
            }
            $this->audit($admin, $old === null ? 'create' : 'update', 'homepage_contents', $id, 'Judul bagian halaman disimpan.');
        });
    }
}
