<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class AdminContent extends BaseConfig
{
    public static function imageRequirements(string $resource, string $field = 'image_key', string $section = ''): array
    {
        [$width, $height, $recommended] = match (true) {
            $field === 'logo_key' => [512, 128, 'Logo tajam dengan sisi panjang minimal 512 piksel'],
            $resource === 'kategori' => [800, 800, 'Disarankan gambar persegi 1000 × 1000 piksel'],
            in_array($resource, ['produk', 'produk-promo'], true) => [1000, 1000, 'Disarankan gambar persegi 1200 × 1200 piksel'],
            $resource === 'homepage' && $section === 'strength' => [800, 800, 'Disarankan gambar persegi 1000 × 1000 piksel'],
            $resource === 'layanan' => [1000, 720, 'Disarankan 1280 × 960 piksel'],
            default => [1280, 720, 'Disarankan Full HD 1920 × 1080 piksel'],
        };
        return compact('width', 'height', 'recommended');
    }

    public static function path(string $resource): string
    {
        return match ($resource) {
            'kategori', 'produk' => 'homepage/' . $resource,
            'latar-produk' => 'homepage/latar-produk',
            'cabang' => 'tentang/cabang',
            'banner-promo' => 'promo/banner-carousel',
            'produk-promo' => 'promo/produk',
            'pengaturan-carousel' => 'promo/banner-carousel/pengaturan',
            default => $resource,
        };
    }

    // Label, input type, validation rules. Only these fields reach the database.
    public const RESOURCES = [
        'pengaturan-carousel' => ['table' => 'promo_carousel_settings', 'label' => 'Pengaturan Carousel', 'name' => 'autoplay', 'fields' => [
            'autoplay' => ['Geser otomatis', 'checkbox', 'required|in_list[0,1]'],
            'interval_seconds' => ['Durasi umum per slide (detik)', 'number', 'required|integer|greater_than_equal_to[3]|less_than_equal_to[15]'],
        ]],
        'banner-promo' => ['table' => 'promo_slides', 'label' => 'Banner Carousel', 'name' => 'title', 'fields' => [
            'title' => ['Judul slide', 'text', 'required|max_length[180]'],
            'description' => ['Deskripsi singkat', 'textarea', 'permit_empty|max_length[12000]'],
            'text_animation' => ['Animasi teks', 'text', 'required|in_list[none,fade-up,words,blur,typewriter,marker]'],
            'duration_seconds' => ['Durasi slide (detik)', 'number', 'permit_empty|integer|greater_than_equal_to[3]|less_than_equal_to[15]'],
            'image_key' => ['Gambar utama', 'image', ''],
            'image_alt' => ['Teks alternatif gambar', 'text', 'permit_empty|max_length[255]'],
            'background_mode' => ['Background slide', 'text', 'required|in_list[auto,gradient,photo]'],
            'gradient_start' => ['Warna awal', 'text', 'permit_empty|regex_match[/\A#[0-9a-fA-F]{6}\z/]'],
            'gradient_end' => ['Warna akhir', 'text', 'permit_empty|regex_match[/\A#[0-9a-fA-F]{6}\z/]'],
            'gradient_angle' => ['Arah gradien', 'number', 'required|integer|greater_than_equal_to[0]|less_than_equal_to[360]'],
            'background_key' => ['Foto background', 'image', ''],
            'text_position' => ['Posisi teks', 'text', 'required|in_list[left,right]'],
            'button_label' => ['Label tombol', 'text', 'required|max_length[100]'],
            'button_target' => ['Tujuan tombol', 'text', 'required|in_list[list,promo]'],
            'promo_id' => ['Promo tujuan', 'number', 'permit_empty|is_natural_no_zero'],
            'display_order' => ['Urutan tampil', 'number', 'required|integer|greater_than_equal_to[0]|less_than_equal_to[99999]'],
            'is_active' => ['Tampilkan slide', 'checkbox', 'required|in_list[0,1]'],
        ]],
        'latar-produk' => ['table' => 'homepage_product_backgrounds', 'label' => 'Background Bagian Produk', 'name' => 'background_mode', 'fields' => [
            'background_mode' => ['Tampilan background', 'text', 'required|in_list[auto,color,photo]'],
            'background_color' => ['Warna background', 'text', 'permit_empty|regex_match[/\A#[0-9a-fA-F]{6}\z/]'],
            'image_key' => ['Foto background bagian Produk', 'image', ''],
        ]],
        'homepage' => ['table' => 'homepage_contents', 'label' => 'Homepage', 'name' => 'title', 'fields' => [
            'section_key' => ['Bagian halaman', 'section', 'required|in_list[hero,vendor_cta,strength,promo_hero,services_hero]'],
            'item_key' => ['Kunci item', 'text', 'required|max_length[50]|regex_match[/\A[a-z0-9_-]+\z/]'],
            'title' => ['Judul', 'text', 'required|max_length[180]'],
            'body' => ['Deskripsi', 'textarea', 'permit_empty|max_length[12000]'],
            'image_key' => ['Gambar', 'image', ''],
            'cta_label' => ['Teks tombol', 'text', 'permit_empty|max_length[100]'],
            'cta_url' => ['Tujuan tombol', 'text', 'permit_empty|max_length[255]'],
            'display_order' => ['Urutan tampilan', 'number', 'required|integer|greater_than_equal_to[0]|less_than_equal_to[99999]'],
            'is_active' => ['Aktif', 'checkbox', 'required|in_list[0,1]'],
        ]],
        'kategori' => ['table' => 'product_categories', 'label' => 'Kategori Produk', 'name' => 'name', 'fields' => [
            'name' => ['Nama kategori', 'text', 'required|max_length[100]'],
            'slug' => ['Slug', 'text', 'required|max_length[120]|regex_match[/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/]'],
            'image_key' => ['Gambar kategori', 'image', ''],
            'display_order' => ['Urutan tampilan', 'number', 'required|integer|greater_than_equal_to[0]|less_than_equal_to[99999]'],
            'is_active' => ['Aktif', 'checkbox', 'required|in_list[0,1]'],
        ]],
        'produk' => ['table' => 'products', 'label' => 'Produk Unggulan', 'name' => 'name', 'fields' => [
            'category_id' => ['Kategori', 'category', 'required|is_natural_no_zero'],
            'name' => ['Nama produk', 'text', 'required|max_length[180]'],
            'slug' => ['Slug', 'text', 'required|max_length[180]|regex_match[/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/]'],
            'description' => ['Deskripsi', 'textarea', 'permit_empty|max_length[12000]'],
            'image_key' => ['Foto produk', 'image', ''],
            'is_featured' => ['Tampilkan sebagai produk unggulan', 'checkbox', 'required|in_list[0,1]'],
            'display_order' => ['Urutan tampilan', 'number', 'required|integer|greater_than_equal_to[0]|less_than_equal_to[99999]'],
            'is_active' => ['Aktif', 'checkbox', 'required|in_list[0,1]'],
        ]],
        'promo' => ['table' => 'promos', 'label' => 'Promo', 'name' => 'title', 'fields' => [
            'title' => ['Judul promo', 'text', 'required|max_length[180]'],
            'slug' => ['Slug', 'text', 'required|max_length[180]|regex_match[/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/]'],
            'description' => ['Deskripsi', 'textarea', 'required|max_length[12000]'],
            'category_id' => ['Kategori promo', 'category', 'permit_empty|is_natural_no_zero'],
            'banner_key' => ['Banner promo', 'image', ''],
            'card_background_mode' => ['Latar kartu promo', 'text', 'required|in_list[auto,color,photo]'],
            'card_background_color' => ['Warna latar kartu', 'text', 'permit_empty|regex_match[/\A#[0-9a-fA-F]{6}\z/]'],
            'card_background_key' => ['Foto latar kartu', 'image', ''],
            'starts_at' => ['Tanggal dan jam mulai promo (WIB)', 'datetime-local', 'required|valid_date[Y-m-d\TH:i]'],
            'ends_at' => ['Tanggal dan jam berakhir promo (WIB)', 'datetime-local', 'required|valid_date[Y-m-d\TH:i]'],
            'is_active' => ['Aktif selama periode promo', 'checkbox', 'required|in_list[0,1]'],
        ]],
        'produk-promo' => ['table' => 'promo_products', 'label' => 'Produk Promo', 'name' => 'name', 'fields' => [
            'name' => ['Nama produk', 'text', 'required|max_length[180]'],
            'category_id' => ['Kategori', 'category', 'required|is_natural_no_zero'],
            'unit' => ['Ukuran atau kemasan (opsional)', 'text', 'permit_empty|max_length[60]'],
            'image_key' => ['Foto produk', 'image', ''],
            'normal_price' => ['Harga normal (Rp)', 'price', 'required'],
            'promo_price' => ['Harga promo (Rp)', 'price', 'required'],
            'starts_at' => ['Tanggal dan jam mulai harga promo (WIB)', 'datetime-local', 'required|valid_date[Y-m-d\TH:i]'],
            'ends_at' => ['Tanggal dan jam berakhir harga promo (WIB)', 'datetime-local', 'required|valid_date[Y-m-d\TH:i]'],
            'display_order' => ['Urutan tampilan', 'number', 'required|integer|greater_than_equal_to[0]|less_than_equal_to[99999]'],
            'is_active' => ['Aktif selama periode promo', 'checkbox', 'required|in_list[0,1]'],
        ]],
        'layanan' => ['table' => 'services', 'label' => 'Layanan', 'name' => 'title', 'fields' => [
            'title' => ['Nama layanan', 'text', 'required|max_length[180]'],
            'slug' => ['Slug', 'text', 'required|max_length[180]|regex_match[/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/]'],
            'description' => ['Deskripsi', 'textarea', 'required|max_length[12000]'],
            'icon_name' => ['Ikon layanan', 'text', 'permit_empty|max_length[60]|regex_match[/\Abi-[a-z0-9-]+\z/]'],
            'image_key' => ['Gambar layanan', 'image', ''],
            'display_order' => ['Urutan tampilan', 'number', 'required|integer|greater_than_equal_to[0]|less_than_equal_to[99999]'],
            'is_active' => ['Aktif', 'checkbox', 'required|in_list[0,1]'],
        ]],
        'cabang' => ['table' => 'company_branches', 'label' => 'Lokasi Cabang', 'name' => 'name', 'fields' => [
            'name' => ['Nama cabang', 'text', 'required|max_length[180]'],
            'address' => ['Alamat lengkap cabang', 'textarea', 'required|max_length[2000]'],
            'latitude' => ['Angka pertama titik lokasi', 'text', 'permit_empty|decimal|greater_than_equal_to[-90]|less_than_equal_to[90]'],
            'longitude' => ['Angka kedua titik lokasi', 'text', 'permit_empty|decimal|greater_than_equal_to[-180]|less_than_equal_to[180]'],
            'contact_phone' => ['Telepon cabang (opsional)', 'tel', 'permit_empty|max_length[25]|regex_match[/\A[+0-9 ()-]{6,25}\z/]'],
            'opening_hours' => ['Jam operasional (opsional)', 'text', 'permit_empty|max_length[255]'],
            'display_order' => ['Urutan tampilan', 'number', 'required|integer|greater_than_equal_to[0]|less_than_equal_to[99999]'],
            'is_active' => ['Tampilkan cabang di website', 'checkbox', 'required|in_list[0,1]'],
        ]],
        'tentang' => ['table' => 'company_profiles', 'label' => 'Tentang Kami', 'name' => 'display_name', 'fields' => [
            'display_name' => ['Nama perusahaan', 'text', 'required|max_length[120]'],
            'description' => ['Deskripsi perusahaan', 'textarea', 'permit_empty|max_length[12000]'],
            'hero_background_mode' => ['Background pembuka', 'text', 'required|in_list[auto,gradient,photo]'],
            'hero_gradient_start' => ['Warna awal gradien', 'text', 'permit_empty|regex_match[/\A#[0-9a-fA-F]{6}\z/]'],
            'hero_gradient_end' => ['Warna akhir gradien', 'text', 'permit_empty|regex_match[/\A#[0-9a-fA-F]{6}\z/]'],
            'hero_gradient_angle' => ['Arah gradien', 'number', 'required|integer|greater_than_equal_to[0]|less_than_equal_to[360]'],
            'hero_background_key' => ['Foto background pembuka', 'image', ''],
            'history' => ['Sejarah', 'textarea', 'permit_empty|max_length[12000]'],
            'vision' => ['Visi', 'textarea', 'permit_empty|max_length[12000]'],
            'mission' => ['Misi', 'textarea', 'permit_empty|max_length[12000]'],
            'values_text' => ['Nilai perusahaan', 'textarea', 'permit_empty|max_length[12000]'],
            'address' => ['Alamat', 'textarea', 'permit_empty|max_length[2000]'],
            'contact_phone' => ['Telepon', 'tel', 'permit_empty|max_length[25]|regex_match[/\A[+0-9 ()-]{6,25}\z/]'],
            'contact_email' => ['Email', 'email', 'permit_empty|valid_email|max_length[254]'],
            'latitude' => ['Angka pertama titik lokasi', 'text', 'permit_empty|decimal|greater_than_equal_to[-90]|less_than_equal_to[90]'],
            'longitude' => ['Angka kedua titik lokasi', 'text', 'permit_empty|decimal|greater_than_equal_to[-180]|less_than_equal_to[180]'],
            'logo_key' => ['Logo', 'image', ''],
            'about_image_key' => ['Foto perusahaan', 'image', ''],
        ]],
    ];
}
