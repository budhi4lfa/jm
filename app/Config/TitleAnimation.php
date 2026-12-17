<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class TitleAnimation extends BaseConfig
{
    // Stored as one row in homepage_contents, so no extra table is needed.
    public const SECTION = 'title_animation';
    public const DEFAULT = 'fade-marker';

    // Only these effects show the red marker.
    public const MARKER_EFFECTS = ['fade-marker', 'marker'];

    public const EFFECTS = [
        'fade-marker' => ['Fade up + marker merah', 'Judul naik perlahan, lalu kata pilihan disapu warna merah.'],
        'marker' => ['Marker highlight', 'Judul langsung tampil dan kata pilihan disapu warna merah.'],
        'fade-up' => ['Fade up', 'Judul muncul halus dari bawah, tanpa warna tambahan.'],
        'words' => ['Word stagger (per kata)', 'Kata muncul bergantian dari kiri ke kanan.'],
        'blur' => ['Blur in', 'Judul berubah dari buram menjadi jelas.'],
        'reveal' => ['Reveal (tirai)', 'Judul terbuka dari kiri ke kanan seperti tirai.'],
        'typewriter' => ['Typewriter', 'Huruf muncul satu per satu seperti diketik.'],
        'none' => ['Tanpa animasi', 'Judul langsung tampil apa adanya.'],
    ];

    // Page => label, recommended effect, reason, word that gets the marker (else the last word).
    public const PAGES = [
        'home' => ['Beranda', 'fade-marker', 'Kesan pertama yang menonjolkan nama Jember Mart.', 'Mart'],
        'promos' => ['Promo (judul Promo Aktif)', 'marker', 'Sapuan merah menarik perhatian ke promo yang berlaku.', ''],
        'about' => ['Tentang Kami', 'blur', 'Tenang dan cocok untuk profil perusahaan.', ''],
        'services' => ['Layanan', 'words', 'Judulnya panjang, jadi lebih mudah dibaca kata demi kata.', 'Layanan'],
    ];

    /** Saved JSON as page => effect, plus the marked words per page. Anything missing or unknown uses the default. */
    public static function resolve(?string $json): array
    {
        $saved = json_decode($json ?? '', true);
        $result = [];
        foreach (array_keys(self::PAGES) as $page) {
            $effect = is_array($saved) ? ($saved[$page] ?? null) : null;
            $result[$page] = is_string($effect) && isset(self::EFFECTS[$effect]) ? $effect : self::DEFAULT;
            $words = is_array($saved) && is_array($saved['words'] ?? null) ? ($saved['words'][$page] ?? null) : null;
            $words = is_array($words) ? array_values(array_filter($words, static fn (mixed $word): bool => is_string($word) && $word !== '')) : [];
            $result['words'][$page] = $words !== [] ? $words : [self::PAGES[$page][3]];
        }

        return $result;
    }
}
