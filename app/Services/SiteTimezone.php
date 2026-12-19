<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use RuntimeException;

class SiteTimezone extends AdminWrite
{
    public const SECTION = 'site_timezone';
    public const ZONES = [
        'WIB' => ['Asia/Jakarta', 'UTC+7', 'Indonesia Barat'],
        'WITA' => ['Asia/Makassar', 'UTC+8', 'Indonesia Tengah'],
        'WIT' => ['Asia/Jayapura', 'UTC+9', 'Indonesia Timur'],
    ];

    private ?string $selected = null;

    public static function valid(mixed $code): bool
    {
        return is_string($code) && isset(self::ZONES[$code]);
    }

    public function row(): ?array
    {
        return $this->db->table('homepage_contents')->where('section_key', self::SECTION)->where('item_key', 'main')->get()->getRowArray();
    }

    public function code(): string
    {
        if ($this->selected === null) {
            $data = json_decode($this->row()['body'] ?? '', true);
            $code = is_array($data) ? ($data['timezone'] ?? null) : null;
            $this->selected = self::valid($code) ? $code : 'WIB';
        }
        return $this->selected;
    }

    public function zone(): DateTimeZone
    {
        return new DateTimeZone(self::ZONES[$this->code()][0]);
    }

    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', $this->zone());
    }

    public function formatUtc(string $utc, string $pattern = 'd/m/Y H:i', bool $label = true): string
    {
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone($this->zone())->format($pattern)
            . ($label ? ' ' . $this->code() : '');
    }

    public function save(mixed $code, int $version, int $admin): void
    {
        if (! self::valid($code)) {
            throw new InvalidArgumentException('Pilih WIB, WITA, atau WIT.');
        }
        $this->transaction(function () use ($code, $version, $admin): void {
            $this->requirePermission($admin, 'settings');
            $old = $this->row();
            if ((int) ($old['record_version'] ?? 0) !== $version) {
                throw new InvalidArgumentException('Pengaturan waktu telah berubah. Muat ulang halaman sebelum menyimpan.');
            }
            $now = gmdate('Y-m-d H:i:s');
            $data = ['body' => json_encode(['timezone' => $code], JSON_THROW_ON_ERROR), 'updated_at' => $now];
            if ($old === null) {
                if (! $this->db->table('homepage_contents')->insert($data + [
                    'section_key' => self::SECTION, 'item_key' => 'main', 'title' => 'Pengaturan zona waktu website',
                    'display_order' => 0, 'is_active' => 1, 'created_at' => $now,
                ])) {
                    throw new RuntimeException('Pengaturan waktu gagal disimpan.');
                }
                $id = (int) $this->db->insertID();
            } else {
                $id = (int) $old['id'];
                $this->db->table('homepage_contents')->where('id', $id)->where('record_version', $version)
                    ->update($data + ['record_version' => $version + 1]);
                if ($this->db->affectedRows() !== 1) {
                    throw new InvalidArgumentException('Pengaturan waktu telah berubah. Muat ulang halaman sebelum menyimpan.');
                }
            }
            $this->audit($admin, 'update_timezone', 'homepage_contents', $id, 'Zona waktu website disimpan: ' . $code . '.');
        });
        $this->selected = null;
        \Config\Services::resetSingle('siteTimezone');
    }
}
