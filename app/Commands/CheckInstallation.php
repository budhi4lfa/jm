<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

class CheckInstallation extends BaseCommand
{
    protected $group = 'Jember Mart';
    protected $name = 'app:check';
    protected $description = 'Memeriksa kebutuhan runtime dan instalasi tanpa mengubah data atau menampilkan kredensial.';

    public function run(array $params)
    {
        $failed = false;
        $report = static function (bool $ok, string $label) use (&$failed): void {
            $failed = $failed || ! $ok;
            CLI::write(($ok ? '[OK] ' : '[PERIKSA] ') . $label, $ok ? 'green' : 'yellow');
        };
        $report(PHP_VERSION_ID >= 80200, 'PHP minimal 8.2');
        foreach (['intl', 'mbstring', 'fileinfo', 'mysqli'] as $extension) {
            $report(extension_loaded($extension), 'Ekstensi ' . $extension);
        }
        foreach (['cache', 'logs', 'session', 'uploads'] as $directory) {
            $report(is_dir(WRITEPATH . $directory) && is_writable(WRITEPATH . $directory), 'Direktori writable/' . $directory . ' tersedia dan dapat ditulis');
        }
        $public = realpath(FCPATH);
        $writable = realpath(WRITEPATH);
        $report($public !== false && $writable !== false && ! str_starts_with($writable, $public . DIRECTORY_SEPARATOR), 'Penyimpanan writable berada di luar public/');
        $report(! is_file(FCPATH . '.env'), 'Tidak ada .env di public/');
        $portal = config('VendorPortal');
        $stored = (new \App\Services\VendorFiles($portal))->storedBytes();
        $report($stored < $portal->maxStorageBytes * 0.8, sprintf('Berkas vendor memakai %.1f MB dari batas %.1f MB', $stored / 1048576, $portal->maxStorageBytes / 1048576));
        $scanner = new \App\Services\VirusScanner(config('VendorPortal')->clamavAddress);
        if ($scanner->enabled()) {
            $report($scanner->ping(), 'Pemindai virus ClamAV merespons');
        } else {
            CLI::write('[INFO] Pemindaian virus dokumen vendor belum aktif (vendorportal.clamavAddress kosong).');
        }
        if (ENVIRONMENT === 'production') {
            $report(str_starts_with(config('App')->baseURL, 'https://') && config('App')->forceGlobalSecureRequests, 'Produksi menggunakan baseURL HTTPS dan pengalihan HTTPS');
            $report(config('Cookie')->secure && config('Cookie')->httponly, 'Cookie produksi Secure dan HttpOnly');
            $report(! (bool) config('Database')->default['DBDebug'], 'Debug database produksi dinonaktifkan');
        } else {
            $host = trim((string) parse_url(config('App')->baseURL, PHP_URL_HOST), '[]');
            $report(preg_match('/(\A|\.)(localhost|test)\z|\A127\.|\A::1\z/i', $host) === 1, 'Mode ' . ENVIRONMENT . ' hanya untuk komputer lokal. Di hosting, set CI_ENVIRONMENT = production di .env server');
        }
        try {
            $db = db_connect();
            $tables = ['admins', 'companies', 'vendor_applications', 'vendor_products', 'vendor_documents', 'application_status_histories',
                'homepage_contents', 'products', 'product_categories', 'promos', 'services', 'company_profiles', 'company_branches', 'admin_activity_logs'];
            foreach ($tables as $table) {
                $report($db->tableExists($table), 'Tabel ' . $table);
            }
            if ($db->tableExists('admins')) {
                $report($db->fieldExists('record_version', 'admins'), 'Migration versi record tersedia');
                $report($db->table('admins')->where('role', 'super_admin')->where('is_active', 1)->countAllResults() > 0, 'Super Admin aktif tersedia');
            }
            if ($db->tableExists('vendor_applications')) {
                $report($db->fieldExists('deleted_at', 'vendor_applications') && $db->fieldExists('access_version', 'vendor_applications'), 'Migration arsip dan akses pengajuan vendor tersedia');
            }
        } catch (Throwable $error) {
            $report(false, 'Koneksi atau struktur database belum siap (periksa konfigurasi dan jalankan migrate)');
        }
        CLI::write('Batas SAPI saat ini: upload=' . ini_get('upload_max_filesize') . ', POST=' . ini_get('post_max_size') . ', files=' . ini_get('max_file_uploads'));
        CLI::write('Untuk web: upload >= 5M, POST >= 48M, max_file_uploads >= 24. Konfigurasi CLI dapat berbeda dari Apache/FPM.');
        CLI::write($failed ? 'Ada pemeriksaan instalasi yang perlu ditindaklanjuti.' : 'Pemeriksaan instalasi selesai.', $failed ? 'yellow' : 'green');

        return $failed ? EXIT_ERROR : EXIT_SUCCESS;
    }
}
