# Fase 7 — Kode lengkap

Lampiran kode lengkap file yang dibuat atau diubah pada fase ini. Fungsi setiap kelompok dijelaskan dalam [panduan Fase 7](fase-7-crud-dan-manajemen-vendor.md). File pendukung fase sebelumnya tersedia dalam paket source.

## `app/Config/AdminContent.php`

```php
<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class AdminContent extends BaseConfig
{
    // Label, input type, validation rules. Only these fields reach the database.
    public const RESOURCES = [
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
            'banner_key' => ['Banner promo', 'image', ''],
            'starts_at' => ['Mulai (WIB)', 'datetime-local', 'required|valid_date[Y-m-d\TH:i]'],
            'ends_at' => ['Selesai (WIB)', 'datetime-local', 'required|valid_date[Y-m-d\TH:i]'],
            'is_active' => ['Aktif selama periode promo', 'checkbox', 'required|in_list[0,1]'],
        ]],
        'layanan' => ['table' => 'services', 'label' => 'Layanan', 'name' => 'title', 'fields' => [
            'title' => ['Nama layanan', 'text', 'required|max_length[180]'],
            'slug' => ['Slug', 'text', 'required|max_length[180]|regex_match[/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/]'],
            'description' => ['Deskripsi', 'textarea', 'required|max_length[12000]'],
            'icon_name' => ['Ikon Bootstrap (contoh: bi-shop)', 'text', 'permit_empty|max_length[60]|regex_match[/\Abi-[a-z0-9-]+\z/]'],
            'image_key' => ['Gambar layanan', 'image', ''],
            'display_order' => ['Urutan tampilan', 'number', 'required|integer|greater_than_equal_to[0]|less_than_equal_to[99999]'],
            'is_active' => ['Aktif', 'checkbox', 'required|in_list[0,1]'],
        ]],
        'tentang' => ['table' => 'company_profiles', 'label' => 'Tentang Kami', 'name' => 'display_name', 'fields' => [
            'display_name' => ['Nama perusahaan', 'text', 'required|max_length[120]'],
            'description' => ['Deskripsi perusahaan', 'textarea', 'permit_empty|max_length[12000]'],
            'history' => ['Sejarah', 'textarea', 'permit_empty|max_length[12000]'],
            'vision' => ['Visi', 'textarea', 'permit_empty|max_length[12000]'],
            'mission' => ['Misi', 'textarea', 'permit_empty|max_length[12000]'],
            'values_text' => ['Nilai perusahaan', 'textarea', 'permit_empty|max_length[12000]'],
            'address' => ['Alamat', 'textarea', 'permit_empty|max_length[2000]'],
            'contact_phone' => ['Telepon', 'tel', 'permit_empty|max_length[25]|regex_match[/\A[+0-9 ()-]{6,25}\z/]'],
            'contact_email' => ['Email', 'email', 'permit_empty|valid_email|max_length[254]'],
            'latitude' => ['Latitude', 'text', 'permit_empty|decimal|greater_than_equal_to[-90]|less_than_equal_to[90]'],
            'longitude' => ['Longitude', 'text', 'permit_empty|decimal|greater_than_equal_to[-180]|less_than_equal_to[180]'],
            'logo_key' => ['Logo', 'image', ''],
            'about_image_key' => ['Foto perusahaan', 'image', ''],
        ]],
    ];
}
```

## `app/Config/Routes.php`

```php
<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->group('', ['namespace' => 'App\Controllers\PublicSite'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Website::home', ['as' => 'public.home']);
    $routes->get('promo', 'Website::promos', ['as' => 'public.promos']);
    $routes->get('promo/(:segment)', 'Website::promo/$1', ['as' => 'public.promo']);
    $routes->get('tentang', 'Website::about', ['as' => 'public.about']);
    $routes->get('layanan', 'Website::services', ['as' => 'public.services']);
    $routes->get('media/(:segment)/(:segment)', 'Media::show/$1/$2', ['as' => 'public.media']);
});

$routes->group('admin', ['namespace' => 'App\Controllers\Admin'], static function (RouteCollection $routes): void {
    $routes->get('login', 'Login::index', ['as' => 'admin.login']);
    $routes->post('login', 'Login::authenticate');
    $routes->get('/', 'Dashboard::index', ['filter' => 'adminAuth:dashboard']);
    $routes->get('dashboard', 'Dashboard::index', ['as' => 'admin.dashboard', 'filter' => 'adminAuth:dashboard']);
    $routes->post('logout', 'Login::logout', ['as' => 'admin.logout', 'filter' => 'adminAuth:dashboard']);

    $routes->group('pengajuan-vendor', ['filter' => 'adminAuth:vendor'], static function (RouteCollection $routes): void {
        $routes->get('/', 'Vendors::index', ['as' => 'admin.vendors']);
        $routes->get('detail/(:num)', 'Vendors::detail/$1', ['as' => 'admin.vendor.detail']);
        $routes->post('detail/(:num)/status', 'Vendors::status/$1');
        $routes->get('detail/(:num)/dokumen/(:num)', 'Vendors::document/$1/$2', ['as' => 'admin.vendor.document']);
    });
    foreach (array_keys(\Config\AdminContent::RESOURCES) as $resource) {
        $routes->get($resource, 'Content::index/' . $resource, ['filter' => 'adminAuth:content']);
        $routes->get($resource . '/tambah', 'Content::form/' . $resource, ['filter' => 'adminAuth:content']);
        $routes->post($resource . '/tambah', 'Content::save/' . $resource, ['filter' => 'adminAuth:content']);
        $routes->get($resource . '/edit/(:num)', 'Content::form/' . $resource . '/$1', ['filter' => 'adminAuth:content']);
        $routes->get($resource . '/gambar/(:num)/(:segment)', 'Content::image/' . $resource . '/$1/$2', ['filter' => 'adminAuth:content']);
        $routes->post($resource . '/edit/(:num)', 'Content::save/' . $resource . '/$1', ['filter' => 'adminAuth:content']);
        $routes->get($resource . '/hapus/(:num)', 'Content::confirm/' . $resource . '/$1', ['filter' => 'adminAuth:content']);
        $routes->post($resource . '/hapus/(:num)', 'Content::delete/' . $resource . '/$1', ['filter' => 'adminAuth:content']);
    }
    $routes->group('admin-users', ['filter' => 'adminAuth:admin_users'], static function (RouteCollection $routes): void {
        $routes->get('/', 'Accounts::index');
        $routes->get('tambah', 'Accounts::form');
        $routes->post('tambah', 'Accounts::save');
        $routes->get('edit/(:num)', 'Accounts::form/$1');
        $routes->post('edit/(:num)', 'Accounts::save/$1');
    });
});

$routes->group('', ['namespace' => 'App\Controllers\Vendor'], static function (RouteCollection $routes): void {
    $routes->get('pengajuan-vendor', 'Application::index', ['as' => 'public.vendor']);
    $routes->post('pengajuan-vendor/mulai', 'Application::start', ['as' => 'vendor.start']);
    $routes->get('pengajuan-vendor/tahap/(:num)', 'Application::step/$1', ['as' => 'vendor.step']);
    $routes->post('pengajuan-vendor/tahap/(:num)', 'Application::saveStep/$1');
    $routes->get('pengajuan-vendor/berkas/(:segment)', 'Application::file/$1', ['as' => 'vendor.file']);
    $routes->post('pengajuan-vendor/submit', 'Application::submit', ['as' => 'vendor.submit']);
    $routes->get('pengajuan-berhasil', 'Application::success', ['as' => 'vendor.success']);
    $routes->get('cek-status', 'Tracking::index', ['as' => 'vendor.status']);
    $routes->post('cek-status', 'Tracking::lookup');
    $routes->get('cek-status/revisi', 'Tracking::revision', ['as' => 'vendor.revision']);
    $routes->post('cek-status/revisi', 'Tracking::unlockRevision');
    $routes->post('cek-status/revisi/kirim', 'Tracking::submitRevision', ['as' => 'vendor.revision.submit']);
    $routes->get('cek-status/revisi/berkas/(:segment)', 'Tracking::revisionFile/$1', ['as' => 'vendor.revision.file']);
});
```

## `app/Controllers/Admin/Manage.php`

```php
<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AdminModel;
use App\Services\AdminSession;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

abstract class Manage extends BaseController
{
    protected $helpers = ['form', 'url', 'public_site'];

    protected function render(string $template, array $data, int $status = 200): ResponseInterface
    {
        $admin = (new AdminSession())->current();

        return $this->response->setStatusCode($status)->setBody(view($template, $data + [
            'admin' => $admin, 'canReview' => AdminModel::can($admin ?? [], 'vendor'),
            'canEditContent' => AdminModel::can($admin ?? [], 'content'),
        ], ['saveData' => false]));
    }

    protected function text(mixed $value, int $limit = 80): string
    {
        return is_string($value) ? mb_substr(trim(mb_scrub($value, 'UTF-8')), 0, $limit) : '';
    }

    protected function version(string $key = 'record_version'): int
    {
        $value = $this->request->getPost($key);

        return is_string($value) && ctype_digit($value) && strlen($value) < 10 ? (int) $value : 0;
    }

    protected function found(?array $row): array
    {
        return $row ?? throw PageNotFoundException::forPageNotFound();
    }

    protected function actor(): int
    {
        return (int) (new AdminSession())->current()['id'];
    }
}
```

## `app/Controllers/Admin/Content.php`

```php
<?php

namespace App\Controllers\Admin;

use App\Models\AdminContentModel;
use App\Services\AdminContent;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Throwable;

class Content extends Manage
{
    public function image(string $resource, string $id, string $field): ResponseInterface
    {
        $definition = AdminContentModel::definition($resource);
        $row = $this->found(model(AdminContentModel::class)->record($resource, (int) $id));
        $key = $row[$field] ?? '';
        if (($definition['fields'][$field][1] ?? '') !== 'image' || ! is_string($key) || ! jm_media_key_is_valid($key)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $root = realpath(WRITEPATH . 'uploads/media');
        $path = realpath(WRITEPATH . 'uploads/media/' . $key);
        if ($root === false || $path === false || dirname($path) !== $root || ! is_file($path)
            || ! in_array((new \finfo(FILEINFO_MIME_TYPE))->file($path), ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response->download($path, null, true)->inline()->setHeader('Cache-Control', 'private, no-store')->setHeader('X-Content-Type-Options', 'nosniff');
    }

    public function index(string $resource): ResponseInterface
    {
        $definition = AdminContentModel::definition($resource);
        $search = $this->text($this->request->getGet('q'));
        $active = $this->text($this->request->getGet('active'));
        $active = in_array($active, ['0', '1'], true) ? $active : '';
        $result = model(AdminContentModel::class)->listing($resource, $search, $active, max(1, (int) $this->text($this->request->getGet('page'))));

        return $this->render('Admin/content_list', $result + compact('resource', 'definition', 'search', 'active') + ['pageTitle' => 'Kelola ' . $definition['label']]);
    }

    public function form(string $resource, string $id = '0'): ResponseInterface
    {
        $definition = AdminContentModel::definition($resource);
        $row = (int) $id ? $this->found(model(AdminContentModel::class)->record($resource, (int) $id)) : [];
        if ($resource === 'tentang' && $row === []) {
            $main = db_connect()->table('company_profiles')->where('profile_key', 'main')->get()->getRowArray();
            if ($main !== null) {
                return redirect()->to(site_url('admin/tentang/edit/' . $main['id']), 303);
            }
        }
        foreach (['starts_at', 'ends_at'] as $key) {
            if (isset($row[$key])) {
                $row[$key] = (new \DateTimeImmutable($row[$key], new \DateTimeZone('UTC')))
                    ->setTimezone(new \DateTimeZone('Asia/Jakarta'))->format('Y-m-d\TH:i');
            }
        }

        return $this->editView($resource, $definition, $row);
    }

    public function save(string $resource, string $id = '0'): ResponseInterface
    {
        $definition = AdminContentModel::definition($resource);
        $old = (int) $id ? $this->found(model(AdminContentModel::class)->record($resource, (int) $id)) : null;
        $input = $this->request->getPost();
        $service = new AdminContent(db_connect());
        [$data, $errors] = $service->validate($resource, $input, $old);
        $row = ($old ?? []) + ['record_version' => 1];
        foreach ($definition['fields'] as $key => [$label, $type]) {
            if ($type !== 'image') {
                $row[$key] = $this->text($input[$key] ?? ($type === 'checkbox' ? '0' : ''), 13000);
            }
        }
        $row['record_version'] = $this->version();
        $newImages = [];
        try {
            // Preserve image keys from the database, never accept storage paths from a form.
            if ($errors === []) {
                foreach ($definition['fields'] as $key => [$label, $type]) {
                    if ($type !== 'image') {
                        continue;
                    }
                    $file = $this->request->getFile($key);
                    $data[$key] = $old[$key] ?? null;
                    if ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                        try {
                            $data[$key] = $service->image($file);
                            $newImages[] = $data[$key];
                        } catch (InvalidArgumentException $error) {
                            $errors[$key] = $error->getMessage();
                        }
                    } elseif ($this->request->getPost('remove_' . $key) === '1') {
                        $data[$key] = null;
                    }
                }
                if ($resource === 'promo' && empty($data['banner_key'])) {
                    $errors['banner_key'] = 'Banner promo wajib diunggah.';
                }
            }
            if ($errors === []) {
                $service->save($resource, $data, $old, $this->version(), $this->actor());
                session()->setFlashdata('admin_notice', 'Perubahan berhasil disimpan.');

                return redirect()->to(site_url('admin/' . $resource), 303);
            }
        } catch (InvalidArgumentException $error) {
            $errors['_form'] = $error->getMessage();
        } catch (Throwable $error) {
            log_message('error', 'Admin content save failed ({class}).', ['class' => $error::class]);
            $errors['_form'] = 'Perubahan gagal disimpan. Periksa keunikan data dan coba lagi.';
        }
        foreach ($newImages as $key) {
            @unlink(WRITEPATH . 'uploads/media/' . $key);
        }

        return $this->editView($resource, $definition, $row, $errors, 422);
    }

    public function confirm(string $resource, string $id): ResponseInterface
    {
        $definition = AdminContentModel::definition($resource);
        $row = $this->found(model(AdminContentModel::class)->record($resource, (int) $id));
        if ($resource === 'tentang') {
            return redirect()->to(site_url('admin/tentang'), 303);
        }

        return $this->render('Admin/confirm_delete', compact('resource', 'definition', 'row') + ['pageTitle' => 'Hapus konten']);
    }

    public function delete(string $resource, string $id): ResponseInterface
    {
        $this->found(model(AdminContentModel::class)->record($resource, (int) $id));
        try {
            (new AdminContent(db_connect()))->delete($resource, (int) $id, $this->version(), $this->actor());
            session()->setFlashdata('admin_notice', 'Konten berhasil dihapus.');
        } catch (InvalidArgumentException $error) {
            session()->setFlashdata('admin_error', $error->getMessage());
        } catch (Throwable $error) {
            log_message('error', 'Admin content delete failed ({class}).', ['class' => $error::class]);
            session()->setFlashdata('admin_error', 'Konten gagal dihapus. Data mungkin masih digunakan.');
        }

        return redirect()->to(site_url('admin/' . $resource), 303);
    }

    private function editView(string $resource, array $definition, array $row, array $errors = [], int $status = 200): ResponseInterface
    {
        return $this->render('Admin/content_form', compact('resource', 'definition', 'row', 'errors') + [
            'pageTitle' => (isset($row['id']) ? 'Edit ' : 'Tambah ') . $definition['label'],
            'categories' => db_connect()->table('product_categories')->select('id, name, is_active')->orderBy('name')->get()->getResultArray(),
        ], $status);
    }
}
```

## `app/Controllers/Admin/Vendors.php`

```php
<?php

namespace App\Controllers\Admin;

use App\Models\AdminVendorModel;
use App\Models\VendorApplicationModel;
use App\Services\AdminVendorReview;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Throwable;

class Vendors extends Manage
{
    public function index(): ResponseInterface
    {
        $filters = [];
        foreach (['q', 'status', 'from', 'to'] as $key) {
            $filters[$key] = $this->text($this->request->getGet($key));
        }
        if (! isset(VendorApplicationModel::STATUS_LABELS[$filters['status']])) {
            $filters['status'] = '';
        }
        $errors = [];
        foreach (['from', 'to'] as $key) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $filters[$key]);
            if ($filters[$key] !== '' && ($date === false || $date->format('Y-m-d') !== $filters[$key])) {
                $errors[] = 'Format tanggal tidak valid.';
                $filters[$key] = '';
            }
        }
        if ($filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
            $errors[] = 'Tanggal awal harus sebelum atau sama dengan tanggal akhir.';
        }
        $listing = model(AdminVendorModel::class)->listing($filters, max(1, (int) $this->text($this->request->getGet('page'))));

        return $this->render('Admin/vendor_list', $listing + compact('filters', 'errors') + ['pageTitle' => 'Pengajuan Vendor']);
    }

    public function detail(string $id): ResponseInterface
    {
        return $this->render('Admin/vendor_detail', $this->found(model(AdminVendorModel::class)->detail((int) $id)) + ['pageTitle' => 'Detail Pengajuan Vendor']);
    }

    public function status(string $id): ResponseInterface
    {
        $this->found(model(AdminVendorModel::class)->detail((int) $id));
        $documents = $this->request->getPost('revision_documents');
        $scope = ['company' => $this->request->getPost('revision_company') === '1', 'products' => $this->request->getPost('revision_products') === '1', 'documents' => is_array($documents) ? $documents : []];
        try {
            (new AdminVendorReview(db_connect()))->change((int) $id, $this->version('version'),
                $this->text($this->request->getPost('status')), $this->text($this->request->getPost('public_note'), 4001),
                $this->text($this->request->getPost('internal_note'), 4001), $scope, $this->actor());
            session()->setFlashdata('admin_notice', 'Status dan riwayat pengajuan berhasil diperbarui.');
        } catch (InvalidArgumentException $error) {
            session()->setFlashdata('admin_error', $error->getMessage());
            session()->setFlashdata('review_input', [
                'status' => $this->text($this->request->getPost('status')),
                'public_note' => $this->text($this->request->getPost('public_note'), 4000),
                'internal_note' => $this->text($this->request->getPost('internal_note'), 4000), 'scope' => $scope,
            ]);
        } catch (Throwable $error) {
            log_message('error', 'Admin vendor review failed ({class}).', ['class' => $error::class]);
            session()->setFlashdata('admin_error', 'Status gagal disimpan. Silakan coba kembali.');
        }

        return redirect()->to(site_url('admin/pengajuan-vendor/detail/' . $id), 303);
    }

    public function document(string $id, string $documentId): ResponseInterface
    {
        $row = $this->found(db_connect()->table('vendor_documents')->where('id', (int) $documentId)->where('application_id', (int) $id)->get()->getRowArray());
        if (preg_match('~\A[a-f0-9]{32}/[a-f0-9]{32}\.(?:jpg|png|webp|pdf)\z~', $row['storage_key']) !== 1) {
            throw PageNotFoundException::forPageNotFound();
        }
        $root = realpath(WRITEPATH . 'uploads/vendor');
        $path = realpath(WRITEPATH . 'uploads/vendor/' . $row['storage_key']);
        if ($root === false || $path === false || ! str_starts_with($path, $root . DIRECTORY_SEPARATOR) || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }
        (new \App\Services\AdminWrite(db_connect()))->audit($this->actor(), 'download_document', 'vendor_application', (int) $id, 'Mengunduh dokumen pengajuan.');
        $response = $this->response->download($path, null, true)->setFileName($row['original_name']);
        if ($this->request->getGet('preview') === '1' && in_array($row['mime_type'], ['image/jpeg', 'image/png', 'image/webp'], true)
            && (new \finfo(FILEINFO_MIME_TYPE))->file($path) === $row['mime_type']) {
            $response->inline();
        }

        return $response->setHeader('Cache-Control', 'private, no-store')->setHeader('X-Content-Type-Options', 'nosniff')->setHeader('X-Frame-Options', 'DENY');
    }
}
```

## `app/Controllers/Admin/Accounts.php`

```php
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
        $search = $this->text($this->request->getGet('q'));
        $query = db_connect()->table('admins')->select(self::COLUMNS);
        if ($search !== '') {
            $query->groupStart()->like('name', $search)->orLike('email', $search)->groupEnd();
        }
        $total = $query->countAllResults(false);
        $page = min(max(1, (int) $this->text($this->request->getGet('page'))), max(1, (int) ceil($total / 15)));
        $rows = $query->orderBy('id')->limit(15, ($page - 1) * 15)->get()->getResultArray();

        return $this->render('Admin/accounts', compact('rows', 'search', 'total', 'page') + ['pageTitle' => 'Akun Admin']);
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

        return $this->render('Admin/account_form', compact('row', 'errors') + ['pageTitle' => 'Kelola Akun Admin'], 422);
    }

    private function account(int $id): array
    {
        return $this->found(db_connect()->table('admins')->select(self::COLUMNS)->where('id', $id)->get()->getRowArray());
    }
}
```

## `app/Models/AdminContentModel.php`

```php
<?php

namespace App\Models;

use CodeIgniter\Model;
use Config\AdminContent;
use CodeIgniter\Exceptions\PageNotFoundException;

class AdminContentModel extends Model
{
    protected $table = 'homepage_contents';

    public static function definition(string $resource): array
    {
        return AdminContent::RESOURCES[$resource] ?? throw PageNotFoundException::forPageNotFound();
    }

    public function record(string $resource, int $id): ?array
    {
        return $this->db->table(self::definition($resource)['table'])->where('id', $id)->get()->getRowArray();
    }

    public function listing(string $resource, string $search, string $active, int $page): array
    {
        $definition = self::definition($resource);
        $query = $this->db->table($definition['table']);
        if ($search !== '') {
            $query->like($definition['name'], $search);
        }
        if ($active !== '' && isset($definition['fields']['is_active'])) {
            $query->where('is_active', (int) $active);
        }
        $total = $query->countAllResults(false);
        $page = min(max(1, $page), max(1, (int) ceil($total / 15)));

        return ['rows' => $query->orderBy('id', 'DESC')->limit(15, ($page - 1) * 15)->get()->getResultArray(), 'total' => $total, 'page' => $page];
    }
}
```

## `app/Models/AdminVendorModel.php`

```php
<?php

namespace App\Models;

use CodeIgniter\Model;

class AdminVendorModel extends Model
{
    protected $table = 'vendor_applications';

    public function listing(array $filters, int $page): array
    {
        $query = $this->db->table('vendor_applications a')->select('a.*, c.name AS company_name, c.email')
            ->join('companies c', 'c.id = a.company_id');
        if ($filters['q'] !== '') {
            $query->groupStart()->like('a.registration_number', $filters['q'])->orLike('c.name', $filters['q'])->orLike('c.email', $filters['q'])->groupEnd();
        }
        if ($filters['status'] !== '') {
            $query->where('a.status', $filters['status']);
        }
        foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
            if ($filters[$key] !== '') {
                $time = new \DateTimeImmutable($filters[$key] . ($key === 'from' ? ' 00:00:00' : ' 23:59:59'), new \DateTimeZone('Asia/Jakarta'));
                $query->where('a.submitted_at ' . $operator, $time->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'));
            }
        }
        $total = $query->countAllResults(false);
        $page = min(max(1, $page), max(1, (int) ceil($total / 15)));

        return ['rows' => $query->orderBy('a.submitted_at', 'DESC')->orderBy('a.id', 'DESC')->limit(15, ($page - 1) * 15)->get()->getResultArray(), 'total' => $total, 'page' => $page];
    }

    public function detail(int $id): ?array
    {
        $application = $this->db->table('vendor_applications')->select('id, company_id, registration_number, status, version, submitted_at, consented_at')
            ->where('id', $id)->get()->getRowArray();
        if ($application === null) {
            return null;
        }

        return [
            'application' => $application,
            'company' => $this->db->table('companies')->where('id', $application['company_id'])->get()->getRowArray(),
            'products' => $this->db->table('vendor_products p')->select('p.*, c.name AS category_name')
                ->join('product_categories c', 'c.id = p.category_id')->where('p.application_id', $id)->where('p.removed_at', null)->orderBy('p.id')->get()->getResultArray(),
            'documents' => $this->db->table('vendor_documents')->select('id, vendor_product_id, document_type, original_name, mime_type, size_bytes, retired_at')
                ->where('application_id', $id)->orderBy('id', 'DESC')->get()->getResultArray(),
            'histories' => $this->db->table('application_status_histories h')->select('h.*, a.name AS admin_name')
                ->join('admins a', 'a.id = h.admin_id', 'left')->where('application_id', $id)->orderBy('h.id', 'DESC')->get()->getResultArray(),
        ];
    }
}
```

## `app/Models/AdminDashboardModel.php`

```php
<?php

namespace App\Models;

use CodeIgniter\Model;
use DateTimeImmutable;
use DateTimeZone;

class AdminDashboardModel extends Model
{
    protected $table = 'vendor_applications';

    public function vendorCounts(): array
    {
        $counts = ['total' => 0] + array_fill_keys(array_keys(VendorApplicationModel::STATUS_LABELS), 0);
        $rows = $this->builder()->select('status, COUNT(*) AS quantity')->groupBy('status')->get()->getResultArray();
        foreach ($rows as $row) {
            $counts['total'] += (int) $row['quantity'];
            if (isset(VendorApplicationModel::STATUS_LABELS[$row['status']])) {
                $counts[$row['status']] = (int) $row['quantity'];
            }
        }

        return $counts;
    }

    public function monthlyApplications(): array
    {
        $utc = new DateTimeZone('UTC');
        $local = new DateTimeZone('Asia/Jakarta');
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $first = (new DateTimeImmutable('first day of this month', $local))->setTime(0, 0)->modify('-5 months');
        $series = [];
        for ($offset = 0; $offset < 6; $offset++) {
            $start = $first->modify("+{$offset} months");
            $end = $start->modify('+1 month');
            $series[] = [
                'label' => $months[(int) $start->format('n') - 1] . ' ' . $start->format('y'),
                'count' => $this->builder()->where('submitted_at >=', $start->setTimezone($utc)->format('Y-m-d H:i:s'))
                    ->where('submitted_at <', $end->setTimezone($utc)->format('Y-m-d H:i:s'))->countAllResults(),
            ];
        }

        return $series;
    }

    public function latestApplications(string $search, string $status): array
    {
        $query = $this->db->table('vendor_applications a')->select('a.id, a.registration_number, a.status, a.submitted_at, c.name AS company_name')
            ->join('companies c', 'c.id = a.company_id');
        if ($search !== '') {
            $query->groupStart()->like('a.registration_number', $search)->orLike('c.name', $search)->groupEnd();
        }
        if (isset(VendorApplicationModel::STATUS_LABELS[$status])) {
            $query->where('a.status', $status);
        }

        return $query->orderBy('a.submitted_at', 'DESC')->orderBy('a.id', 'DESC')->limit(8)->get()->getResultArray();
    }

    public function contentCounts(): array
    {
        return [
            'Produk aktif' => $this->db->table('products')->where('is_active', 1)->countAllResults(),
            'Kategori aktif' => $this->db->table('product_categories')->where('is_active', 1)->countAllResults(),
            'Promo aktif' => $this->db->table('promos')->where('is_active', 1)
                ->where('starts_at <=', gmdate('Y-m-d H:i:s'))->where('ends_at >=', gmdate('Y-m-d H:i:s'))->countAllResults(),
            'Layanan aktif' => $this->db->table('services')->where('is_active', 1)->countAllResults(),
        ];
    }
}
```

## `app/Services/AdminWrite.php`

```php
<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

class AdminWrite
{
    public function __construct(protected readonly BaseConnection $db)
    {
    }

    public function transaction(callable $operation): mixed
    {
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Transaksi tidak dapat dimulai.');
        }
        try {
            $result = $operation();
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Perubahan gagal disimpan.');
            }

            return $result;
        } catch (Throwable $error) {
            $this->db->transRollback();
            $this->db->resetTransStatus();
            throw $error;
        }
    }

    public function audit(int $admin, string $action, string $entity, int $id, string $summary): void
    {
        $now = gmdate('Y-m-d H:i:s');
        if (! $this->db->table('admin_activity_logs')->insert([
            'admin_id' => $admin, 'action' => $action, 'entity_type' => $entity, 'entity_id' => $id,
            'summary' => $summary, 'created_at' => $now, 'updated_at' => $now,
        ])) {
            throw new RuntimeException('Aktivitas admin gagal dicatat.');
        }
    }
}
```

## `app/Services/AdminContent.php`

```php
<?php

namespace App\Services;

use App\Models\AdminContentModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use InvalidArgumentException;
use RuntimeException;

class AdminContent extends AdminWrite
{
    public function validate(string $resource, array $input, ?array $old): array
    {
        helper('public_site');
        $definition = AdminContentModel::definition($resource);
        $data = $rules = [];
        foreach ($definition['fields'] as $key => [$label, $type, $rule]) {
            if ($type === 'image') {
                continue;
            }
            $value = $input[$key] ?? ($type === 'checkbox' ? '0' : '');
            $data[$key] = is_string($value) ? trim(mb_scrub($value, 'UTF-8')) : '';
            $rules[$key] = ['label' => $label, 'rules' => $rule];
        }
        $validation = service('validation', null, false);
        $validation->setRules($rules);
        $validation->run($data);
        $errors = $validation->getErrors();
        if ($resource === 'homepage') {
            if (($data['section_key'] ?? '') !== 'strength' && $data['item_key'] !== 'main') {
                $errors['item_key'] = 'Gunakan kunci main untuk bagian ini.';
            }
            if (($data['cta_label'] === '') !== ($data['cta_url'] === '') || ($data['cta_url'] !== '' && jm_cta_url($data['cta_url']) === null)) {
                $errors['cta_url'] = 'Isi teks dan tujuan tombol bersama-sama. Gunakan path lokal, contoh /layanan.';
            }
        }
        if (isset($data['slug'])) {
            $duplicate = $this->db->table($definition['table'])->where('slug', $data['slug'])->where('id !=', $old['id'] ?? 0)->countAllResults();
            if ($duplicate) {
                $errors['slug'] = 'Slug sudah digunakan.';
            }
        }
        if ($resource === 'homepage' && $this->db->table($definition['table'])->where('section_key', $data['section_key'])
            ->where('item_key', $data['item_key'])->where('id !=', $old['id'] ?? 0)->countAllResults()) {
            $errors['item_key'] = 'Kombinasi bagian dan kunci item sudah digunakan.';
        }
        if (isset($data['category_id']) && ! $this->db->table('product_categories')->where('id', $data['category_id'])->countAllResults()) {
            $errors['category_id'] = 'Pilih kategori yang tersedia.';
        }
        if ($resource === 'promo') {
            if (! isset($errors['starts_at']) && ! isset($errors['ends_at'])) {
                $zone = new \DateTimeZone('Asia/Jakarta');
                $start = new \DateTimeImmutable($data['starts_at'], $zone);
                $end = new \DateTimeImmutable($data['ends_at'], $zone);
                if ($end <= $start) {
                    $errors['ends_at'] = 'Akhir promo harus sesudah awal promo.';
                } else {
                    $data['starts_at'] = $start->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                    $data['ends_at'] = $end->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                }
            }
        }
        if ($resource === 'tentang') {
            if (($data['latitude'] === '') !== ($data['longitude'] === '')) {
                $errors['latitude'] = 'Isi latitude dan longitude bersama-sama.';
            }
            foreach (['latitude', 'longitude'] as $key) {
                $data[$key] = $data[$key] === '' ? null : $data[$key];
            }
            $data['profile_key'] = 'main';
        }

        return [$data, $errors];
    }

    public function image(UploadedFile $upload): string
    {
        $mime = $upload->getMimeType();
        $extensions = ['image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp']];
        if (! $upload->isValid() || $upload->hasMoved() || $upload->getSize() < 1 || $upload->getSize() > 3 * 1024 * 1024
            || ! isset($extensions[$mime]) || ! in_array(strtolower($upload->getClientExtension()), $extensions[$mime], true)) {
            throw new InvalidArgumentException('Gunakan JPG, PNG, atau WebP yang valid, maksimal 3 MB.');
        }
        $size = @getimagesize($upload->getTempName());
        if ($size === false || $size['mime'] !== $mime || $size[0] * $size[1] > 40_000_000) {
            throw new InvalidArgumentException('Gambar tidak valid atau resolusinya terlalu besar.');
        }
        $key = bin2hex(random_bytes(16)) . '.' . $extensions[$mime][0];
        $folder = WRITEPATH . 'uploads/media';
        if (! is_dir($folder) && ! mkdir($folder, 0700, true) && ! is_dir($folder)) {
            throw new RuntimeException('Direktori gambar tidak dapat dibuat.');
        }
        if (! $upload->move($folder, $key)) {
            throw new RuntimeException('Gambar gagal disimpan.');
        }

        return $key;
    }

    public function save(string $resource, array $data, ?array $old, int $version, int $admin): int
    {
        return $this->transaction(function () use ($resource, $data, $old, $version, $admin): int {
            $definition = AdminContentModel::definition($resource);
            $now = gmdate('Y-m-d H:i:s');
            $query = $this->db->table($definition['table']);
            if ($old === null) {
                if (! $query->insert($data + ['created_at' => $now, 'updated_at' => $now])) {
                    throw new RuntimeException('Konten gagal ditambahkan.');
                }
                $id = (int) $this->db->insertID();
            } else {
                $id = (int) $old['id'];
                $query->where('id', $id)->where('record_version', $version)
                    ->update($data + ['record_version' => $version + 1, 'updated_at' => $now]);
                if ($this->db->affectedRows() !== 1) {
                    throw new InvalidArgumentException('Konten telah berubah. Muat ulang halaman sebelum menyimpan.');
                }
            }
            $this->audit($admin, $old === null ? 'create' : 'update', $definition['table'], $id, $definition['label'] . ' disimpan.');

            return $id;
        });
    }

    public function delete(string $resource, int $id, int $version, int $admin): void
    {
        if ($resource === 'tentang') {
            throw new InvalidArgumentException('Profil utama hanya dapat diperbarui.');
        }
        $this->transaction(function () use ($resource, $id, $version, $admin): void {
            $definition = AdminContentModel::definition($resource);
            if ($resource === 'kategori') {
                foreach (['products', 'vendor_products'] as $table) {
                    if ($this->db->table($table)->where('category_id', $id)->countAllResults()) {
                        throw new InvalidArgumentException('Kategori masih digunakan produk. Nonaktifkan kategori atau pindahkan produk terlebih dahulu.');
                    }
                }
            }
            $this->db->table($definition['table'])->where('id', $id)->where('record_version', $version)->delete();
            if ($this->db->affectedRows() !== 1) {
                throw new InvalidArgumentException('Konten telah berubah atau sudah dihapus. Muat ulang daftar.');
            }
            $this->audit($admin, 'delete', $definition['table'], $id, $definition['label'] . ' dihapus.');
        });
    }
}
```

## `app/Services/AdminVendorReview.php`

```php
<?php

namespace App\Services;

use App\Models\VendorApplicationModel as Application;
use InvalidArgumentException;

class AdminVendorReview extends AdminWrite
{
    public const TRANSITIONS = [
        Application::STATUS_PENDING => [Application::STATUS_IN_REVIEW],
        Application::STATUS_IN_REVIEW => [Application::STATUS_REVISION, Application::STATUS_APPROVED, Application::STATUS_REJECTED],
        Application::STATUS_REVISION => [Application::STATUS_IN_REVIEW],
        Application::STATUS_APPROVED => [],
        Application::STATUS_REJECTED => [],
    ];

    public function change(int $id, int $version, string $status, string $publicNote, string $internalNote, array $scope, int $admin): void
    {
        if (mb_strlen($publicNote) > 4000 || mb_strlen($internalNote) > 4000 || ! isset(Application::STATUS_LABELS[$status])) {
            throw new InvalidArgumentException('Status atau panjang catatan tidak valid (maksimal 4.000 karakter).');
        }
        if (in_array($status, [Application::STATUS_REVISION, Application::STATUS_REJECTED], true) && trim($publicNote) === '') {
            throw new InvalidArgumentException('Alasan revisi atau penolakan wajib diisi untuk vendor.');
        }
        $scope = VendorRevision::scope(json_encode($scope));
        if ($status === Application::STATUS_REVISION && ! VendorRevision::hasTargets($scope)) {
            throw new InvalidArgumentException('Pilih minimal satu bagian yang harus direvisi.');
        }
        $this->transaction(function () use ($id, $version, $status, $publicNote, $internalNote, $scope, $admin): void {
            $old = $this->db->table('vendor_applications')->where('id', $id)->get()->getRowArray();
            if ($old === null || ! in_array($status, self::TRANSITIONS[$old['status']] ?? [], true)) {
                throw new InvalidArgumentException('Perubahan status tidak diizinkan. Muat ulang detail pengajuan.');
            }
            $now = gmdate('Y-m-d H:i:s');
            $this->db->table('vendor_applications')->where('id', $id)->where('version', $version)->where('status', $old['status'])
                ->update(['status' => $status, 'version' => $version + 1, 'updated_at' => $now]);
            if ($this->db->affectedRows() !== 1) {
                throw new InvalidArgumentException('Pengajuan telah diperbarui admin atau vendor lain. Muat ulang halaman.');
            }
            $this->db->table('application_status_histories')->insert([
                'application_id' => $id, 'admin_id' => $admin, 'actor_type' => 'admin',
                'previous_status' => $old['status'], 'new_status' => $status,
                'public_note' => trim($publicNote) ?: null, 'internal_note' => trim($internalNote) ?: null,
                'revision_targets' => $status === Application::STATUS_REVISION ? json_encode($scope) : null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->audit($admin, 'change_status', 'vendor_application', $id, 'Status ' . $old['registration_number'] . ' menjadi ' . Application::STATUS_LABELS[$status] . '.');
        });
    }
}
```

## `app/Services/AdminAccounts.php`

```php
<?php

namespace App\Services;

use App\Models\AdminModel;
use InvalidArgumentException;
use RuntimeException;

class AdminAccounts extends AdminWrite
{
    public function validate(array $input, bool $creating): array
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
        $validation->setRules($rules)->run($data);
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

    public function save(array $data, ?int $id, int $version, int $actor): int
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
```

## `app/Database/JemberMartMigration.php`

```php
<?php

namespace App\Database;

use CodeIgniter\Database\Migration;
use RuntimeException;

abstract class JemberMartMigration extends Migration
{
    protected function addTableFields(array $fields): void
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            ...$fields,
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
    }

    protected function createInnoDbTable(string $table): void
    {
        $attributes = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : [];
        if ($this->forge->createTable($table, false, $attributes) === false) {
            throw new RuntimeException("Gagal membuat tabel {$table}.");
        }
    }

    protected function dropTable(string $table): void
    {
        if ($this->forge->dropTable($table, true) === false) {
            throw new RuntimeException("Gagal menghapus tabel {$table}.");
        }
    }
}
```

## `app/Database/Migrations/2026-11-12-100001_AddAdminRecordVersions.php`

```php
<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAdminRecordVersions extends Migration
{
    private const TABLES = ['admins', 'homepage_contents', 'products', 'product_categories', 'promos', 'services', 'company_profiles'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            $this->forge->addColumn($table, ['record_version' => ['type' => 'INT', 'unsigned' => true, 'default' => 1]]);
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            $this->forge->dropColumn($table, 'record_version');
        }
    }
}
```

## `app/Views/Layouts/admin.php`

```php
<?php use App\Models\AdminModel; ?>
<!doctype html>
<html lang="id">
<head>
    <?php $pageTitle = $pageTitle ?? 'Dashboard Admin'; require APPPATH . 'Views/Admin/Components/head.php'; ?>
</head>
<body class="admin-body">
    <a class="skip-link" href="#admin-content">Ke konten utama</a>
    <div class="admin-layout">
        <?= $this->include('Admin/Components/sidebar') ?>
        <div class="admin-workspace">
            <header class="admin-topbar">
                <div class="admin-topbar-title">
                    <button class="btn jm-btn jm-btn-secondary admin-menu-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false" data-admin-menu hidden>Menu</button>
                    <span><?= esc($pageTitle) ?></span>
                </div>
                <div class="admin-account">
                    <div><strong><?= esc($admin['name']) ?></strong><span><?= esc(AdminModel::ROLES[$admin['role']]) ?></span></div>
                    <form action="<?= esc(url_to('admin.logout'), 'attr') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn jm-btn jm-btn-secondary" type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Keluar</button>
                    </form>
                </div>
            </header>
            <main id="admin-content" class="admin-content" tabindex="-1">
                <?php if ($notice = session()->getFlashdata('admin_notice')): ?><p class="admin-notice" role="status"><?= esc($notice) ?></p><?php endif ?>
                <?php if ($error = session()->getFlashdata('admin_error')): ?><p class="admin-error" role="alert"><?= esc($error) ?></p><?php endif ?>
                <?= $this->renderSection('dashboard') ?>
            </main>
        </div>
    </div>
</body>
</html>
```

## `app/Views/Admin/Components/sidebar.php`

```php
<?php
use App\Models\AdminModel;
$path = trim(service('uri')->getPath(), '/');
$links = ['admin/dashboard' => ['Dashboard', 'bi-grid']];
if ($canReview) {
    $links['admin/pengajuan-vendor'] = ['Pengajuan Vendor', 'bi-inbox'];
}
if ($canEditContent) {
    foreach (\Config\AdminContent::RESOURCES as $resource => $definition) {
        $links['admin/' . $resource] = [$definition['label'], match ($resource) {
            'homepage' => 'bi-house', 'promo' => 'bi-percent', 'tentang' => 'bi-info-circle',
            'layanan' => 'bi-tools', 'kategori' => 'bi-tags', default => 'bi-box-seam',
        }];
    }
}
if (AdminModel::can($admin, 'admin_users')) {
    $links['admin/admin-users'] = ['Akun Admin', 'bi-people'];
}
?>
<aside class="admin-sidebar" id="admin-sidebar">
    <a class="brand" href="<?= esc(url_to('admin.dashboard'), 'attr') ?>"><span class="brand-symbol" aria-hidden="true">JM</span> Jember Mart</a>
    <nav class="admin-nav" aria-label="Navigasi administrator">
        <?php foreach ($links as $url => [$label, $icon]): ?>
            <a href="<?= esc(site_url($url), 'attr') ?>"<?= ($path === $url || str_starts_with($path, $url . '/')) ? ' aria-current="page"' : '' ?>><i class="bi <?= esc($icon, 'attr') ?>" aria-hidden="true"></i> <?= esc($label) ?></a>
        <?php endforeach ?>
        <a href="<?= esc(url_to('admin.dashboard') . '#aktivitas', 'attr') ?>"><i class="bi bi-clock-history" aria-hidden="true"></i> Aktivitas admin</a>
        <a href="<?= esc(url_to('public.home'), 'attr') ?>"><i class="bi bi-arrow-up-right" aria-hidden="true"></i> Website publik</a>
    </nav>
</aside>
```

## `app/Views/Admin/Components/pagination.php`

```php
<?php
$pages = max(1, (int) ceil($total / 15));
$query = array_filter(service('request')->getGet(), static fn ($value): bool => is_string($value));
$pageUrl = static fn (int $number): string => current_url() . '?' . http_build_query(array_merge($query, ['page' => $number]));
?>
<nav class="admin-pagination" aria-label="Halaman data">
    <span><?= (int) $total ?> data · Halaman <?= (int) $page ?> dari <?= $pages ?></span>
    <div class="admin-actions">
        <?php if ($page > 1): ?><a class="btn jm-btn jm-btn-secondary" href="<?= esc($pageUrl($page - 1), 'attr') ?>">Sebelumnya</a><?php endif ?>
        <?php if ($page < $pages): ?><a class="btn jm-btn jm-btn-secondary" href="<?= esc($pageUrl($page + 1), 'attr') ?>">Berikutnya</a><?php endif ?>
    </div>
</nav>
```

## `app/Views/Admin/dashboard.php`

```php
<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php
use App\Models\VendorApplicationModel;

$labels = ['total' => 'Total pengajuan'] + VendorApplicationModel::STATUS_LABELS;
$icons = ['total' => 'bi-inboxes', 'pending_review' => 'bi-clock', 'in_review' => 'bi-search', 'needs_revision' => 'bi-pencil-square', 'approved' => 'bi-check-circle', 'rejected' => 'bi-x-circle'];
$dashboardUrl = url_to('admin.dashboard');
$localDate = static fn (string $value): string => (new DateTimeImmutable($value, new DateTimeZone('UTC')))
    ->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d/m/Y H:i') . ' WIB';
?>
<header class="admin-heading"><h1>Ringkasan</h1></header>

<?php if ($canReview): ?>
    <section class="admin-stat-grid" aria-label="Jumlah pengajuan vendor">
        <?php foreach ($counts as $key => $count): ?>
            <a class="admin-stat" href="<?= esc($dashboardUrl . ($key === 'total' ? '' : '?status=' . $key) . '#pengajuan', 'attr') ?>">
                <div><strong><?= number_format($count, 0, ',', '.') ?></strong><span><?= esc($labels[$key]) ?></span></div>
                <span class="admin-stat-icon admin-tone-<?= esc($key, 'attr') ?>" aria-hidden="true"><i class="bi <?= esc($icons[$key], 'attr') ?>"></i></span>
            </a>
        <?php endforeach ?>
    </section>

    <section class="admin-panel" aria-labelledby="admin-chart-title">
        <div class="admin-panel-head"><div><h2 id="admin-chart-title">Pengajuan per Bulan</h2><p class="admin-muted">Enam bulan terakhir · WIB</p></div></div>
        <?php $chartMax = max(1, ...array_column($months, 'count')); ?>
        <ol class="admin-chart">
            <?php foreach ($months as $month): ?>
                <li>
                    <div class="admin-chart-track" aria-hidden="true"><span style="--admin-bar-height: <?= (int) round(100 * $month['count'] / $chartMax) ?>%"></span></div>
                    <span class="admin-chart-caption"><?= esc($month['label']) ?> <strong><?= (int) $month['count'] ?></strong></span>
                </li>
            <?php endforeach ?>
        </ol>
    </section>

    <section class="admin-panel" id="pengajuan" aria-labelledby="admin-applications-title">
        <div class="admin-panel-head"><h2 id="admin-applications-title">Pengajuan Terbaru</h2><a class="text-link" href="<?= esc(url_to('admin.vendors'), 'attr') ?>">Kelola semua pengajuan</a></div>
        <form class="admin-search" action="<?= esc($dashboardUrl . '#pengajuan', 'attr') ?>" method="get">
            <div class="admin-field"><label for="application-search">Cari pengajuan</label><input class="form-control" id="application-search" name="q" type="search" maxlength="80" placeholder="Nomor registrasi atau nama usaha" value="<?= esc($search, 'attr') ?>"></div>
            <div class="admin-field"><label for="application-status">Status</label><select class="form-select" id="application-status" name="status">
                <option value="">Semua status</option>
                <?php foreach (VendorApplicationModel::STATUS_LABELS as $key => $label): ?><option value="<?= esc($key, 'attr') ?>"<?= $status === $key ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
            </select></div>
            <button class="btn jm-btn jm-btn-primary" type="submit">Terapkan</button>
            <?php if ($status !== '' || $search !== ''): ?><a class="text-link" href="<?= esc($dashboardUrl . '#pengajuan', 'attr') ?>">Hapus filter</a><?php endif ?>
        </form>
        <?php if ($applications === []): ?>
            <p class="admin-empty"><?= $status === '' && $search === '' ? 'Belum ada pengajuan vendor.' : 'Tidak ada pengajuan yang cocok dengan filter.' ?></p>
        <?php else: ?>
            <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Tabel pengajuan terbaru">
                <table class="admin-table">
                    <thead><tr><th scope="col">Nomor Registrasi</th><th scope="col">Perusahaan</th><th scope="col">Tanggal Pengajuan</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($applications as $row): ?>
                            <tr><th scope="row"><a class="text-link" href="<?= esc(url_to('admin.vendor.detail', $row['id']), 'attr') ?>"><?= esc($row['registration_number']) ?></a></th><td><?= esc($row['company_name']) ?></td><td><?= esc($localDate($row['submitted_at'])) ?></td><td><span class="admin-badge admin-tone-<?= esc($row['status'], 'attr') ?>"><?= esc($labels[$row['status']] ?? 'Status pengajuan') ?></span></td></tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>
<?php endif ?>

<?php if ($canEditContent): ?>
    <section class="admin-panel" id="konten" aria-labelledby="admin-content-title">
        <div class="admin-panel-head"><h2 id="admin-content-title">Konten Publik</h2></div>
        <div class="admin-content-grid">
            <?php foreach ($contentCounts as $label => $count): ?><div><strong><?= (int) $count ?></strong><span><?= esc($label) ?></span></div><?php endforeach ?>
        </div>
    </section>
<?php endif ?>

<section class="admin-panel" id="aktivitas" aria-labelledby="admin-activity-title">
    <div class="admin-panel-head"><h2 id="admin-activity-title">Aktivitas Admin</h2></div>
    <?php if ($activities === []): ?><p class="admin-empty">Belum ada aktivitas admin.</p><?php endif ?>
    <ul class="admin-activity-list">
        <?php foreach ($activities as $activity): ?>
            <li><div><strong><?= esc($activity['admin_name']) ?></strong><p><?= esc($activity['summary'] ?? $activity['action']) ?></p></div><time datetime="<?= esc(str_replace(' ', 'T', $activity['created_at']) . 'Z', 'attr') ?>"><?= esc($localDate($activity['created_at'])) ?></time></li>
        <?php endforeach ?>
    </ul>
</section>
<?= $this->endSection() ?>
```

## `app/Views/Admin/content_list.php`

```php
<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<header class="admin-heading admin-panel-head"><div><p class="admin-muted">Kontrol website</p><h1><?= esc($definition['label']) ?></h1></div>
    <?php if ($resource !== 'tentang' || $total === 0): ?><a class="btn jm-btn jm-btn-primary" href="<?= esc(site_url('admin/' . $resource . '/tambah'), 'attr') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah <?= esc($definition['label']) ?></a><?php endif ?>
</header>
<section class="admin-panel">
    <form class="admin-search" method="get">
        <div class="admin-field"><label for="q">Cari <?= esc(strtolower($definition['label'])) ?></label><input class="form-control" id="q" name="q" value="<?= esc($search, 'attr') ?>" maxlength="80" type="search"></div>
        <?php if (isset($definition['fields']['is_active'])): ?><div class="admin-field"><label for="active">Status</label><select id="active" name="active" class="form-select"><option value="">Semua</option><option value="1"<?= $active === '1' ? ' selected' : '' ?>>Aktif</option><option value="0"<?= $active === '0' ? ' selected' : '' ?>>Nonaktif</option></select></div><?php endif ?>
        <button class="btn jm-btn jm-btn-primary" type="submit">Cari</button><a class="text-link" href="<?= esc(site_url('admin/' . $resource), 'attr') ?>">Reset</a>
    </form>
    <?php if ($resource === 'homepage'): ?><p class="admin-muted">Kelola hero, CTA vendor, keunggulan, banner promo, dan banner layanan. Urutan terkecil tampil lebih dahulu.</p><?php endif ?>
    <?php if ($resource === 'promo'): ?><p class="admin-muted">Promo tampil di website saat aktif dan berada dalam periode yang ditentukan.</p><?php endif ?>
    <?php if ($resource === 'tentang'): ?><p class="admin-muted">Profil utama digunakan bersama oleh halaman Tentang Kami, navbar, dan footer.</p><?php endif ?>
    <?php if ($rows === []): ?><p class="admin-empty">Belum ada data yang sesuai. Tambahkan konten atau ubah pencarian.</p><?php else: ?>
    <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Daftar konten"><table class="admin-table">
        <thead><tr><th>Judul / Nama</th><th>Informasi</th><th>Status</th><th>Tindakan</th></tr></thead>
        <tbody><?php foreach ($rows as $row): ?><tr>
            <th scope="row"><?= esc($row[$definition['name']]) ?></th>
            <td><?php if ($resource === 'homepage'): ?><?= esc($row['section_key'] . ' / ' . $row['item_key']) ?><?php elseif ($resource === 'promo'): ?><?= esc(jm_promo_period($row)) ?><?php else: ?><?= esc($row['slug'] ?? 'Profil utama') ?><?php endif ?></td>
            <td><span class="admin-badge <?= ($row['is_active'] ?? 1) ? 'admin-tone-approved' : 'admin-tone-pending_review' ?>"><?= ($row['is_active'] ?? 1) ? 'Aktif' : 'Nonaktif' ?></span><?php if (isset($row['display_order'])): ?><small class="d-block admin-muted">Urutan <?= (int) $row['display_order'] ?></small><?php endif ?></td>
            <td><div class="admin-actions"><a class="text-link" href="<?= esc(site_url('admin/' . $resource . '/edit/' . $row['id']), 'attr') ?>">Edit</a><?php if ($resource !== 'tentang'): ?><a class="text-link" href="<?= esc(site_url('admin/' . $resource . '/hapus/' . $row['id']), 'attr') ?>">Hapus</a><?php endif ?></div></td>
        </tr><?php endforeach ?></tbody>
    </table></div><?php endif ?>
    <?= $this->include('Admin/Components/pagination') ?>
</section>
<?= $this->endSection() ?>
```

## `app/Views/Admin/content_form.php`

```php
<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<header class="admin-heading"><a class="text-link" href="<?= esc(site_url('admin/' . $resource), 'attr') ?>">← Kembali ke daftar</a><h1><?= esc($pageTitle) ?></h1></header>
<section class="admin-panel">
    <?php if ($errors !== []): ?><div class="admin-error" role="alert"><strong>Periksa data berikut:</strong><ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul><p>Pilih ulang berkas gambar bila ada unggahan.</p></div><?php endif ?>
    <form method="post" enctype="multipart/form-data" action="<?= esc(site_url('admin/' . $resource . (isset($row['id']) ? '/edit/' . $row['id'] : '/tambah')), 'attr') ?>" class="admin-edit-form" data-admin-submit>
        <?= csrf_field() ?><input type="hidden" name="record_version" value="<?= (int) ($row['record_version'] ?? 1) ?>">
        <div class="admin-form-grid">
        <?php foreach ($definition['fields'] as $key => [$label, $type, $rule]): $value = $row[$key] ?? ($type === 'number' ? '0' : ''); $required = str_starts_with($rule, 'required') ? ' required' : ''; ?>
            <div class="admin-field<?= $type === 'textarea' || $type === 'image' ? ' admin-span' : '' ?>">
                <?php if ($type === 'checkbox'): ?>
                    <label class="admin-check"><input type="checkbox" name="<?= esc($key, 'attr') ?>" value="1"<?= (int) $value === 1 ? ' checked' : '' ?>> <?= esc($label) ?></label>
                <?php else: ?><label for="<?= esc($key, 'attr') ?>"><?= esc($label) ?><?= $required ? ' *' : '' ?></label>
                    <?php if ($type === 'textarea'): ?>
                        <textarea class="form-control" rows="5" id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>" maxlength="12000"<?= $required ?>><?= esc($value) ?></textarea>
                    <?php elseif ($type === 'image'): ?>
                        <?php if ($value && isset($row['id'])): ?><img class="admin-image-preview" src="<?= esc(site_url('admin/' . $resource . '/gambar/' . $row['id'] . '/' . $key), 'attr') ?>" alt="Gambar tersimpan"><label class="admin-check"><input type="checkbox" name="remove_<?= esc($key, 'attr') ?>" value="1"> Hapus gambar saat menyimpan</label><?php endif ?>
                        <input class="form-control" type="file" id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>" accept="image/jpeg,image/png,image/webp" data-image-input>
                        <small class="admin-muted">JPG, PNG, WebP · maksimal 3 MB. Kosongkan untuk mempertahankan gambar.</small><img class="admin-image-preview" alt="Pratinjau gambar pilihan" data-image-preview hidden>
                    <?php elseif ($type === 'category' || $type === 'section'): ?>
                        <select class="form-select" id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>"<?= $required ?>>
                            <option value="">Pilih <?= esc(strtolower($label)) ?></option>
                            <?php $options = $type === 'section' ? ['hero' => 'Hero beranda', 'vendor_cta' => 'CTA vendor', 'strength' => 'Keunggulan', 'promo_hero' => 'Hero promo', 'services_hero' => 'Hero layanan'] : array_column($categories, 'name', 'id'); foreach ($options as $option => $caption): ?><option value="<?= esc((string) $option, 'attr') ?>"<?= (string) $value === (string) $option ? ' selected' : '' ?>><?= esc($caption) ?></option><?php endforeach ?>
                        </select>
                    <?php else: ?>
                        <?php preg_match('/max_length\[(\d+)\]/', $rule, $max); ?>
                        <input class="form-control" type="<?= esc($type, 'attr') ?>" id="<?= esc($key, 'attr') ?>" name="<?= esc($key, 'attr') ?>" value="<?= esc((string) $value, 'attr') ?>"<?= $required ?><?= isset($max[1]) ? ' maxlength="' . (int) $max[1] . '"' : '' ?><?= $type === 'number' ? ' min="0" max="99999" step="1"' : '' ?>>
                    <?php endif ?>
                    <?php if ($key === 'item_key'): ?><small class="admin-muted">Gunakan main untuk hero dan CTA. Keunggulan memakai kunci unik, contoh pelayanan.</small><?php endif ?>
                    <?php if ($key === 'cta_url'): ?><small class="admin-muted">Path website, contoh /promo atau /pengajuan-vendor.</small><?php endif ?>
                <?php endif ?>
                <?php if (isset($errors[$key])): ?><p class="admin-error"><?= esc($errors[$key]) ?></p><?php endif ?>
            </div>
        <?php endforeach ?>
        </div>
        <div class="admin-actions"><button type="submit" class="btn jm-btn jm-btn-primary">Simpan perubahan</button><a class="btn jm-btn jm-btn-secondary" href="<?= esc(site_url('admin/' . $resource), 'attr') ?>">Batal</a></div>
    </form>
</section>
<?= $this->endSection() ?>
```

## `app/Views/Admin/confirm_delete.php`

```php
<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<header class="admin-heading"><h1>Hapus <?= esc($definition['label']) ?></h1></header>
<section class="admin-panel">
    <p>Hapus <strong><?= esc($row[$definition['name']]) ?></strong>? Konten akan dihapus dari database dan website publik. Aktivitas penghapusan tetap tercatat.</p>
    <form method="post" action="<?= esc(site_url('admin/' . $resource . '/hapus/' . $row['id']), 'attr') ?>" class="admin-actions" data-admin-submit>
        <?= csrf_field() ?><input type="hidden" name="record_version" value="<?= (int) $row['record_version'] ?>">
        <button class="btn jm-btn jm-btn-primary" type="submit">Ya, hapus konten</button><a class="btn jm-btn jm-btn-secondary" href="<?= esc(site_url('admin/' . $resource), 'attr') ?>">Batal</a>
    </form>
</section>
<?= $this->endSection() ?>
```

## `app/Views/Admin/vendor_list.php`

```php
<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php use App\Models\VendorApplicationModel as Application; ?>
<header class="admin-heading"><p class="admin-muted">Kemitraan Jember Mart</p><h1>Pengajuan Vendor</h1></header>
<section class="admin-panel">
    <?php foreach ($errors as $error): ?><p class="admin-error" role="alert"><?= esc($error) ?></p><?php endforeach ?>
    <form class="admin-search" method="get">
        <div class="admin-field"><label for="q">Cari pengajuan</label><input class="form-control" id="q" name="q" type="search" maxlength="80" placeholder="Registrasi, perusahaan, atau email" value="<?= esc($filters['q'], 'attr') ?>"></div>
        <div class="admin-field"><label for="status">Status</label><select class="form-select" id="status" name="status"><option value="">Semua status</option><?php foreach (Application::STATUS_LABELS as $key => $label): ?><option value="<?= esc($key, 'attr') ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div>
        <?php foreach (['from' => 'Dari tanggal (WIB)', 'to' => 'Sampai tanggal (WIB)'] as $key => $label): ?><div class="admin-field"><label for="<?= $key ?>"><?= $label ?></label><input class="form-control" type="date" id="<?= $key ?>" name="<?= $key ?>" value="<?= esc($filters[$key], 'attr') ?>"></div><?php endforeach ?>
        <button class="btn jm-btn jm-btn-primary" type="submit">Terapkan</button><a class="text-link" href="<?= esc(url_to('admin.vendors'), 'attr') ?>">Reset</a>
    </form>
    <?php if ($rows === []): ?><p class="admin-empty">Tidak ada pengajuan yang sesuai dengan filter.</p><?php else: ?>
        <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Daftar pengajuan vendor"><table class="admin-table">
            <thead><tr><th>Nomor Registrasi</th><th>Perusahaan</th><th>Tanggal Pengajuan</th><th>Status</th><th>Tindakan</th></tr></thead>
            <tbody><?php foreach ($rows as $row): ?><tr>
                <th scope="row"><?= esc($row['registration_number']) ?></th><td><?= esc($row['company_name']) ?><small class="d-block admin-muted"><?= esc($row['email']) ?></small></td>
                <td><?= esc((new DateTimeImmutable($row['submitted_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d/m/Y H:i')) ?> WIB</td>
                <td><span class="admin-badge admin-tone-<?= esc($row['status'], 'attr') ?>"><?= esc(Application::STATUS_LABELS[$row['status']]) ?></span></td>
                <td><a class="text-link" href="<?= esc(url_to('admin.vendor.detail', $row['id']), 'attr') ?>">Lihat detail</a></td>
            </tr><?php endforeach ?></tbody>
        </table></div>
    <?php endif ?>
    <?= $this->include('Admin/Components/pagination') ?>
</section>
<?= $this->endSection() ?>
```

## `app/Views/Admin/vendor_detail.php`

```php
<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php
use App\Models\VendorApplicationModel as Application;
use App\Services\AdminVendorReview;
use App\Services\VendorRevision;
use Config\VendorPortal;
$labels = Application::STATUS_LABELS;
$formatDate = static fn (string $value): string => (new DateTimeImmutable($value, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d/m/Y H:i') . ' WIB';
$review = session()->getFlashdata('review_input') ?? [];
$scope = $review['scope'] ?? ['company' => false, 'products' => false, 'documents' => []];
$companyFields = ['name' => 'Nama usaha', 'business_type' => 'Jenis usaha', 'legal_form' => 'Badan usaha', 'nib' => 'NIB', 'npwp' => 'NPWP', 'address' => 'Alamat', 'province' => 'Provinsi', 'regency' => 'Kabupaten / Kota', 'district' => 'Kecamatan', 'postal_code' => 'Kode pos', 'contact_name' => 'Penanggung jawab', 'contact_title' => 'Jabatan', 'phone' => 'Telepon', 'email' => 'Email'];
?>
<header class="admin-heading"><a class="text-link" href="<?= esc(url_to('admin.vendors'), 'attr') ?>">← Kembali ke daftar pengajuan</a><h1><?= esc($company['name']) ?></h1><p class="admin-muted"><?= esc($application['registration_number']) ?> · <?= esc($formatDate($application['submitted_at'])) ?></p><span class="admin-badge admin-tone-<?= esc($application['status'], 'attr') ?>"><?= esc($labels[$application['status']]) ?></span></header>
<div class="admin-detail-grid">
<div>
    <section class="admin-panel"><h2>Identitas Perusahaan</h2><dl class="admin-details"><?php foreach ($companyFields as $key => $label): ?><dt><?= esc($label) ?></dt><dd><?= esc($company[$key] ?: '—') ?></dd><?php endforeach ?></dl></section>
    <section class="admin-panel"><h2>Produk / Layanan</h2>
        <?php if ($products === []): ?><p class="admin-empty">Tidak ada produk aktif.</p><?php endif ?>
        <?php foreach ($products as $product): ?><article class="admin-product"><h3><?= esc($product['name']) ?></h3><p class="admin-muted"><?= esc($product['category_name']) ?> · <?= esc($product['brand'] ?: 'Tanpa merek') ?></p><p class="preserve-lines"><?= esc($product['description']) ?></p><p><strong>Rp<?= number_format((float) $product['offer_price'], 2, ',', '.') ?></strong> / <?= esc($product['unit']) ?> · Pasokan: <?= esc($product['supply_capacity']) ?></p><?php if ($product['additional_info']): ?><p class="preserve-lines"><?= esc($product['additional_info']) ?></p><?php endif ?>
            <?php foreach ($documents as $file): if ((int) $file['vendor_product_id'] !== (int) $product['id'] || $file['retired_at'] !== null || $file['document_type'] !== 'product_photo') { continue; } ?>
                <a href="<?= esc(url_to('admin.vendor.document', $application['id'], $file['id']) . '?preview=1', 'attr') ?>" target="_blank" rel="noopener"><img class="admin-product-photo" src="<?= esc(url_to('admin.vendor.document', $application['id'], $file['id']) . '?preview=1', 'attr') ?>" alt="Foto <?= esc($product['name'], 'attr') ?>" loading="lazy"></a>
            <?php endforeach ?>
        </article><?php endforeach ?>
    </section>
    <section class="admin-panel"><h2>Dokumen Pengajuan</h2><p class="admin-muted">Dokumen hanya dapat diakses admin berwenang. Versi sebelumnya tetap disimpan untuk penelusuran.</p>
        <?php if ($documents === []): ?><p class="admin-empty">Belum ada dokumen.</p><?php endif ?>
        <ul class="admin-document-list"><?php foreach ($documents as $file): ?><li><div><strong><?= esc(VendorPortal::DOCUMENTS[$file['document_type']]['label'] ?? 'Foto produk') ?></strong><span><?= esc($file['original_name']) ?> · <?= number_format($file['size_bytes'] / 1024, 1, ',', '.') ?> KB<?= $file['retired_at'] ? ' · Versi lama' : '' ?></span></div><a class="text-link" href="<?= esc(url_to('admin.vendor.document', $application['id'], $file['id']), 'attr') ?>">Unduh</a></li><?php endforeach ?></ul>
    </section>
</div>
<div>
    <section class="admin-panel"><h2>Tinjau Pengajuan</h2>
        <?php $transitions = AdminVendorReview::TRANSITIONS[$application['status']] ?? []; if ($transitions === []): ?><p class="admin-empty">Pengajuan telah selesai diproses. Keputusan tersimpan dalam riwayat.</p><?php else: ?>
        <form method="post" action="<?= esc(site_url('admin/pengajuan-vendor/detail/' . $application['id'] . '/status'), 'attr') ?>" class="admin-edit-form" data-admin-submit>
            <?= csrf_field() ?><input type="hidden" name="version" value="<?= (int) $application['version'] ?>">
            <div class="admin-field"><label for="review-status">Status berikutnya</label><select class="form-select" id="review-status" name="status" required data-review-status><option value="">Pilih status</option><?php foreach ($transitions as $status): ?><option value="<?= esc($status, 'attr') ?>"<?= ($review['status'] ?? '') === $status ? ' selected' : '' ?>><?= esc($labels[$status]) ?></option><?php endforeach ?></select></div>
            <div class="admin-field"><label for="public-note">Catatan untuk vendor</label><textarea class="form-control" name="public_note" id="public-note" rows="4" maxlength="4000"><?= esc($review['public_note'] ?? '') ?></textarea><small class="admin-muted">Terlihat di halaman cek status. Wajib untuk revisi dan penolakan.</small></div>
            <fieldset class="admin-revision-targets" data-revision-targets><legend>Bagian yang perlu direvisi</legend><p class="admin-muted">Wajib dipilih saat meminta revisi. Untuk foto produk, pilih Produk / layanan.</p>
                <label class="admin-check"><input type="checkbox" name="revision_company" value="1"<?= $scope['company'] ? ' checked' : '' ?>> Identitas perusahaan</label>
                <label class="admin-check"><input type="checkbox" name="revision_products" value="1"<?= $scope['products'] ? ' checked' : '' ?>> Produk / layanan dan foto produk</label>
                <?php foreach (VendorPortal::DOCUMENTS as $key => $document): ?><label class="admin-check"><input type="checkbox" name="revision_documents[]" value="<?= esc($key, 'attr') ?>"<?= in_array($key, $scope['documents'], true) ? ' checked' : '' ?>> <?= esc($document['label']) ?></label><?php endforeach ?>
            </fieldset>
            <div class="admin-field"><label for="internal-note">Catatan internal admin</label><textarea class="form-control" name="internal_note" id="internal-note" rows="3" maxlength="4000"><?= esc($review['internal_note'] ?? '') ?></textarea><small class="admin-muted">Hanya terlihat oleh admin berwenang.</small></div>
            <button class="btn jm-btn jm-btn-primary" type="submit">Simpan status</button>
        </form><?php endif ?>
    </section>
    <section class="admin-panel"><h2>Riwayat Status</h2><ol class="admin-history">
        <?php foreach ($histories as $history): ?><li><span class="admin-badge admin-tone-<?= esc($history['new_status'], 'attr') ?>"><?= esc($labels[$history['new_status']] ?? $history['new_status']) ?></span><p class="admin-muted"><?= esc($history['admin_name'] ?? 'Vendor') ?> · <?= esc($formatDate($history['created_at'])) ?></p>
            <?php if ($history['public_note']): ?><p class="preserve-lines"><?= esc($history['public_note']) ?></p><?php endif ?>
            <?php if ($history['internal_note']): ?><p class="admin-internal preserve-lines"><strong>Internal:</strong> <?= esc($history['internal_note']) ?></p><?php endif ?>
            <?php $target = VendorRevision::scope($history['revision_targets']); if (VendorRevision::hasTargets($target)): ?><p class="admin-muted">Revisi: <?= esc(implode(', ', array_merge($target['company'] ? ['Identitas perusahaan'] : [], $target['products'] ? ['Produk dan foto'] : [], array_map(static fn ($key) => VendorPortal::DOCUMENTS[$key]['label'], $target['documents'])))) ?></p><?php endif ?>
        </li><?php endforeach ?>
    </ol></section>
</div>
</div>
<?= $this->endSection() ?>
```

## `app/Views/Admin/accounts.php`

```php
<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php use App\Models\AdminModel; ?>
<header class="admin-heading admin-panel-head"><h1>Akun Admin</h1><a class="btn jm-btn jm-btn-primary" href="<?= esc(site_url('admin/admin-users/tambah'), 'attr') ?>">Tambah admin</a></header>
<section class="admin-panel"><form class="admin-search" method="get"><div class="admin-field"><label for="q">Cari nama atau email</label><input class="form-control" id="q" name="q" type="search" value="<?= esc($search, 'attr') ?>" maxlength="80"></div><button class="btn jm-btn jm-btn-primary" type="submit">Cari</button><a class="text-link" href="<?= esc(site_url('admin/admin-users'), 'attr') ?>">Reset</a></form>
    <p class="admin-muted">Nonaktifkan akun untuk mencabut akses. Identitas admin dipertahankan untuk riwayat dan catatan aktivitas.</p>
    <?php if ($rows === []): ?><p class="admin-empty">Tidak ada akun yang sesuai pencarian.</p><?php else: ?>
    <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Daftar admin"><table class="admin-table"><thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>
        <?php foreach ($rows as $row): ?><tr><th scope="row"><?= esc($row['name']) ?><?= (int) $row['id'] === (int) $admin['id'] ? ' (Anda)' : '' ?></th><td><?= esc($row['email']) ?></td><td><?= esc(AdminModel::ROLES[$row['role']] ?? $row['role']) ?></td><td><span class="admin-badge <?= $row['is_active'] ? 'admin-tone-approved' : 'admin-tone-pending_review' ?>"><?= $row['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td><td><a class="text-link" href="<?= esc(site_url('admin/admin-users/edit/' . $row['id']), 'attr') ?>">Edit akun</a></td></tr><?php endforeach ?>
    </tbody></table></div><?php endif ?>
    <?= $this->include('Admin/Components/pagination') ?>
</section>
<?= $this->endSection() ?>
```

## `app/Views/Admin/account_form.php`

```php
<?= $this->extend('Layouts/admin') ?>
<?= $this->section('dashboard') ?>
<?php use App\Models\AdminModel; ?>
<header class="admin-heading"><a class="text-link" href="<?= esc(site_url('admin/admin-users'), 'attr') ?>">← Kembali ke daftar</a><h1><?= isset($row['id']) ? 'Edit' : 'Tambah' ?> Akun Admin</h1></header>
<section class="admin-panel">
    <?php if ($errors !== []): ?><div class="admin-error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <form method="post" action="<?= esc(site_url('admin/admin-users/' . (isset($row['id']) ? 'edit/' . $row['id'] : 'tambah')), 'attr') ?>" class="admin-edit-form" data-admin-submit>
        <?= csrf_field() ?><input type="hidden" name="record_version" value="<?= (int) ($row['record_version'] ?? 1) ?>">
        <div class="admin-form-grid">
            <?php foreach (['name' => ['Nama', 'text', 120], 'email' => ['Email', 'email', 254]] as $key => [$label, $type, $max]): ?><div class="admin-field"><label for="<?= $key ?>"><?= $label ?> *</label><input class="form-control" name="<?= $key ?>" id="<?= $key ?>" type="<?= $type ?>" value="<?= esc($row[$key] ?? '', 'attr') ?>" maxlength="<?= $max ?>" required></div><?php endforeach ?>
            <div class="admin-field"><label for="role">Peran *</label><select class="form-select" name="role" id="role" required><?php foreach (AdminModel::ROLES as $key => $label): ?><option value="<?= esc($key, 'attr') ?>"<?= ($row['role'] ?? 'reviewer') === $key ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div>
            <div class="admin-field"><label class="admin-check"><input type="checkbox" name="is_active" value="1"<?= (int) ($row['is_active'] ?? 1) === 1 ? ' checked' : '' ?>> Akun aktif</label></div>
            <div class="admin-field"><label for="new-password">Kata sandi <?= isset($row['id']) ? 'baru' : '*' ?></label><input class="form-control" id="new-password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72"<?= isset($row['id']) ? '' : ' required' ?>><small class="admin-muted">Minimal 12 karakter, maksimal 72 byte. <?= isset($row['id']) ? 'Kosongkan untuk mempertahankan kata sandi.' : '' ?></small></div>
            <div class="admin-field"><label for="password-confirm">Konfirmasi kata sandi</label><input class="form-control" id="password-confirm" name="password_confirm" type="password" autocomplete="new-password" maxlength="72"<?= isset($row['id']) ? '' : ' required' ?>></div>
        </div>
        <p class="admin-muted">Super Admin mengelola seluruh modul. Peninjau Vendor mengelola pengajuan. Editor Konten mengelola website publik. Penyimpanan akun mengakhiri sesi login sebelumnya.</p>
        <?php if (isset($row['id']) && (int) $row['id'] === (int) $admin['id']): ?><p class="admin-notice">Anda mengedit akun sendiri. Peran dan status aktif harus dipertahankan. Setelah menyimpan, Anda perlu masuk kembali.</p><?php endif ?>
        <div class="admin-actions"><button class="btn jm-btn jm-btn-primary" type="submit">Simpan akun</button><a class="btn jm-btn jm-btn-secondary" href="<?= esc(site_url('admin/admin-users'), 'attr') ?>">Batal</a></div>
    </form>
</section>
<?= $this->endSection() ?>
```

## `public/assets/css/admin.css`

```css
.admin-body { background: #f4f6f9; }
.admin-muted { color: var(--jm-muted); font-size: .92rem; }
.admin-login-layout { min-height: 100vh; display: grid; grid-template-columns: minmax(17rem, 2fr) minmax(0, 3fr); }
.admin-login-brand, .admin-sidebar { color: #fff; background: linear-gradient(160deg, #ce1737, #8a1236); }
.admin-login-brand { display: flex; flex-direction: column; justify-content: center; gap: 3rem; padding: clamp(1.65rem, 6vw, 6rem); }
.admin-login-brand .brand, .admin-sidebar .brand { color: #fff; }
.admin-login-brand .brand-symbol, .admin-sidebar .brand-symbol { background: #fff; color: var(--jm-red-dark); }
.admin-login-brand h2 { margin-bottom: .7rem; font-size: clamp(1.75rem, 4vw, 3rem); }
.admin-login-brand p { max-width: 31ch; color: #ffe6ec; }
.admin-login-main { display: grid; place-items: center; padding: clamp(1.35rem, 6vw, 5rem); }
.admin-login-form { width: min(100%, 26rem); }
.admin-login-form h1 { margin-bottom: .4rem; font-size: clamp(2rem, 4vw, 2.8rem); }
.admin-login-form form { display: grid; gap: 1rem; margin-block: 1.4rem 1.05rem; }
.admin-login-form form > .jm-btn { width: 100%; }
.admin-field { min-width: 0; }
.admin-field label { display: block; margin-bottom: .25rem; color: var(--jm-ink); font-size: .9rem; font-weight: 650; }
.admin-field :is(.form-control, .form-select) { display: block; width: 100%; min-height: 42px; padding: .45rem .7rem; border: 1px solid #cbd1d8; border-radius: 8px; background-color: #fff; color: var(--jm-ink); font: inherit; }
.admin-field :is(.form-control, .form-select):focus { border-color: var(--jm-red); box-shadow: 0 0 0 .2rem #b9183024; }
.admin-password-field { position: relative; }
.admin-password-field:has(button:not([hidden])) input { padding-right: 6rem; }
.admin-password-toggle { position: absolute; inset: 0 .65rem 0 auto; border: 0; background: transparent; color: var(--jm-red-dark); font: 650 .8rem var(--jm-font); cursor: pointer; }
.admin-error, .admin-notice { margin-top: .8rem; padding: .6rem .75rem; border-radius: 8px; font-size: .9rem; }
.admin-error { background: var(--jm-tint); color: var(--jm-red-dark); }
.admin-notice { background: #e7f5ed; color: #205e41; }

.admin-layout { display: grid; grid-template-columns: 14.5rem minmax(0, 1fr); min-height: 100vh; }
.admin-sidebar { position: sticky; top: 0; align-self: start; min-height: 100vh; padding: 1.05rem .85rem; }
.admin-sidebar .brand { margin: 0 .35rem 1.45rem; }
.admin-nav { display: grid; gap: .3rem; }
.admin-nav a { display: flex; align-items: center; gap: .6rem; min-height: 40px; padding: .48rem .65rem; border-radius: 9px; color: #fff; text-decoration: none; font-size: .9rem; font-weight: 630; }
.admin-nav a:hover { background: #ffffff24; }
.admin-nav a[aria-current] { background: #fff; color: var(--jm-red-dark); }
.admin-workspace { min-width: 0; }
.admin-topbar { position: sticky; top: 0; z-index: 3; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .6rem 1rem; min-height: 64px; padding: .55rem clamp(.9rem, 2.6vw, 2rem); border-bottom: 1px solid var(--jm-border); background: #fff; }
.admin-topbar-title, .admin-account { display: flex; align-items: center; gap: .6rem; }
.admin-topbar-title > span { font-weight: 720; }
.admin-account > div { display: grid; line-height: 1.35; text-align: right; font-size: .9rem; overflow-wrap: anywhere; }
.admin-account > div span { color: var(--jm-muted); font-size: .78rem; }
.admin-account .jm-btn, .admin-menu-toggle { min-height: 38px; padding: .42rem .62rem; }
.admin-content { max-width: 88rem; margin-inline: auto; padding: clamp(.85rem, 2.6vw, 2rem); }
.admin-heading h1 { font-size: clamp(1.65rem, 3.5vw, 2.3rem); margin-bottom: .95rem; }
.admin-stat-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .85rem; margin-bottom: .9rem; }
.admin-stat, .admin-panel { border: 1px solid var(--jm-border); border-radius: 12px; background: #fff; box-shadow: 0 2px 7px #27364b08; }
.admin-stat { display: flex; justify-content: space-between; align-items: center; gap: .45rem; padding: clamp(.65rem, 1.7vw, 1.05rem); text-decoration: none; color: var(--jm-ink); }
.admin-stat:hover { color: var(--jm-red-dark); border-color: #d6929f; }
.admin-stat strong, .admin-content-grid strong { display: block; font-size: 1.55rem; line-height: 1.2; }
.admin-stat div > span, .admin-content-grid span { color: var(--jm-muted); font-size: .85rem; }
.admin-stat-icon { display: grid; width: 2.3rem; height: 2.3rem; flex: 0 0 2.3rem; place-items: center; border-radius: 50%; }
.admin-tone-total, .admin-tone-rejected { background: var(--jm-tint); color: var(--jm-red-dark); }
.admin-tone-pending_review { background: #edf0f4; color: #414b58; }
.admin-tone-in_review { background: #eaf2fc; color: #194e82; }
.admin-tone-needs_revision { background: #fff0d9; color: #774400; }
.admin-tone-approved { background: #e7f5ed; color: #205e41; }
.admin-panel { min-width: 0; padding: clamp(.8rem, 2vw, 1.25rem); margin-bottom: .9rem; }
.admin-panel-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: .4rem; margin-bottom: .85rem; }
.admin-panel-head h2 { font-size: 1.17rem; }
.admin-panel-head p { margin-top: .25rem; }
.admin-chart { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: clamp(.25rem, 1.6vw, 1rem); padding: 0; margin: 0; list-style: none; }
.admin-chart-track { display: flex; justify-content: center; align-items: end; height: clamp(5rem, 12vw, 9rem); border-bottom: 1px solid var(--jm-border); background: repeating-linear-gradient(to top, #fff 0, #fff calc(25% - 1px), #eaf0f5 calc(25% - 1px), #eaf0f5 25%); }
.admin-chart-track > span { width: min(70%, 2.8rem); height: var(--admin-bar-height); background: #c32344; border-radius: .35rem .35rem 0 0; }
.admin-chart-caption { display: block; padding-top: .35rem; text-align: center; color: var(--jm-muted); font-size: clamp(.68rem, 1.4vw, .83rem); }
.admin-chart-caption strong { display: block; color: var(--jm-ink); }
.admin-search { display: flex; flex-wrap: wrap; align-items: end; gap: .55rem; margin-bottom: .8rem; }
.admin-search > .admin-field:first-child { flex: 1 1 12rem; }
.admin-search > .admin-field:nth-child(2) { flex: 0 1 10rem; }
.admin-search .text-link { align-self: center; font-size: .88rem; }
.admin-empty { padding: .65rem .75rem; border-radius: 8px; background: var(--jm-soft); color: var(--jm-muted); }
.admin-table-scroll { overflow-x: auto; }
.admin-table { width: 100%; min-width: 36rem; border-collapse: collapse; font-size: .88rem; text-align: left; }
.admin-table :is(th, td) { padding: .65rem .45rem; border-bottom: 1px solid var(--jm-border); }
.admin-table thead { color: var(--jm-muted); background: #f6f8fa; }
.admin-table tbody th { font-size: .84rem; }
.admin-badge { display: inline-block; border-radius: 999px; padding: .2rem .55rem; white-space: nowrap; font-size: .78rem; font-weight: 670; }
.admin-content-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .6rem; }
.admin-content-grid > div { padding: .6rem; border-radius: 8px; background: var(--jm-soft); }
.admin-activity-list { display: grid; gap: .5rem; padding: 0; margin: 0; list-style: none; }
.admin-activity-list li { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .2rem .8rem; padding: .45rem 0; border-bottom: 1px solid var(--jm-border); }
.admin-activity-list p, .admin-activity-list time { color: var(--jm-muted); font-size: .88rem; }
.admin-content section[id] { scroll-margin-top: 5rem; }
.admin-heading { margin-bottom: 1rem; }
.admin-heading h1 { margin-block: .35rem; overflow-wrap: anywhere; }
.admin-panel h2 { font-size: 1.2rem; margin-bottom: .9rem; }
.admin-panel h3 { font-size: 1.02rem; }
.admin-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
.admin-span { grid-column: 1 / -1; }
.admin-edit-form { display: grid; gap: 1.15rem; margin-top: 1rem; }
.admin-check { display: flex !important; align-items: center; gap: .5rem; padding-block: .3rem; font-weight: 500 !important; }
.admin-check input { width: 1.05rem; height: 1.05rem; accent-color: var(--jm-red); flex-shrink: 0; }
.admin-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem 1rem; }
.admin-pagination { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1rem; color: var(--jm-muted); font-size: .88rem; }
.admin-detail-grid { display: grid; grid-template-columns: minmax(0, 3fr) minmax(18rem, 2fr); gap: 1rem; }
.admin-details { display: grid; grid-template-columns: minmax(7rem, 1fr) minmax(0, 2fr); gap: .5rem 1rem; font-size: .9rem; }
.admin-details dt { color: var(--jm-muted); font-weight: 500; }
.admin-details dd { margin: 0; white-space: pre-line; overflow-wrap: anywhere; }
.admin-product { padding-block: .85rem; border-top: 1px solid var(--jm-border); }
.admin-product p { margin-block: .4rem; overflow-wrap: anywhere; }
.admin-product-photo, .admin-image-preview { display: block; max-width: 100%; width: 12rem; max-height: 12rem; object-fit: contain; border-radius: .6rem; margin-block: .7rem; }
.admin-document-list { list-style: none; padding: 0; }
.admin-document-list li { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .5rem; padding-block: .8rem; border-bottom: 1px solid var(--jm-border); }
.admin-document-list span { display: block; font-size: .85rem; color: var(--jm-muted); overflow-wrap: anywhere; }
.admin-revision-targets { padding: .8rem; border: 1px solid var(--jm-border); border-radius: .6rem; }
.admin-revision-targets legend { float: none; width: auto; font-size: .95rem; font-weight: 650; }
.admin-history { padding-left: 1.2rem; }
.admin-history li { padding: 0 0 1rem .4rem; border-left: 2px solid var(--jm-border); }
.admin-history p { margin-block: .4rem; overflow-wrap: anywhere; }
.admin-internal { padding: .5rem; background: var(--jm-soft); font-size: .88rem; border-radius: .4rem; }
@media (max-width: 1100px) { .admin-detail-grid { grid-template-columns: minmax(0, 1fr); } }
@media (max-width: 600px) { .admin-form-grid { grid-template-columns: minmax(0, 1fr); } .admin-details { grid-template-columns: minmax(0, 1fr); gap: .15rem; } .admin-details dd { margin-bottom: .6rem; } }

@media (max-width: 800px) {
    .admin-layout { grid-template-columns: minmax(0, 1fr); }
    .admin-sidebar { position: static; min-height: auto; }
    .admin-sidebar .brand { margin-bottom: .65rem; }
    .admin-nav { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .admin-login-layout { grid-template-columns: minmax(0, 1fr); }
    .admin-login-brand { justify-content: start; gap: 0; }
    .admin-login-brand > div { display: none; }
    .admin-login-main { align-items: start; }
}
@media (max-width: 480px) {
    .admin-stat-grid, .admin-content-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .admin-stat-icon { display: none; }
    .admin-account > div { text-align: left; }
    .admin-topbar-title > span { display: none; }
}
```

## `public/assets/js/admin.js`

```javascript
const passwordToggle = document.querySelector('[data-password-toggle]');
const password = document.querySelector('#admin-password');

if (passwordToggle && password) {
    passwordToggle.hidden = false;
    passwordToggle.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        passwordToggle.textContent = show ? 'Sembunyikan' : 'Tampilkan';
        passwordToggle.setAttribute('aria-pressed', String(show));
    });
}

const adminMenu = document.querySelector('[data-admin-menu]');
const sidebar = document.querySelector('#admin-sidebar');

document.querySelectorAll('[data-admin-submit]').forEach((form) => {
    form.addEventListener('submit', () => {
        form.setAttribute('aria-busy', 'true');
        form.querySelectorAll('button[type="submit"]').forEach((button) => {
            button.disabled = true;
            button.textContent = 'Menyimpan…';
        });
    });
});

document.querySelectorAll('[data-image-input]').forEach((input) => {
    let previewUrl;
    input.addEventListener('change', () => {
        const preview = input.parentElement.querySelector('[data-image-preview]');
        const file = input.files[0];
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        preview.hidden = true;
        input.setCustomValidity('');
        if (!file) return;
        if (file.size > 3 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            input.setCustomValidity('Pilih JPG, PNG, atau WebP maksimal 3 MB.');
            input.reportValidity();
            return;
        }
        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.hidden = false;
    });
});

const reviewStatus = document.querySelector('[data-review-status]');
if (reviewStatus) {
    const updateReview = () => {
        const targets = document.querySelector('[data-revision-targets]');
        targets.hidden = reviewStatus.value !== 'needs_revision';
        targets.disabled = targets.hidden;
        document.querySelector('#public-note').required = ['needs_revision', 'rejected'].includes(reviewStatus.value);
    };
    reviewStatus.addEventListener('change', updateReview);
    updateReview();
}

const newPassword = document.querySelector('#new-password');
const confirmPassword = document.querySelector('#password-confirm');
if (newPassword && confirmPassword) {
    const checkPassword = () => confirmPassword.setCustomValidity(newPassword.value === confirmPassword.value ? '' : 'Konfirmasi kata sandi tidak sama.');
    newPassword.addEventListener('input', checkPassword);
    confirmPassword.addEventListener('input', checkPassword);
}

if (adminMenu && sidebar) {
    const mobile = window.matchMedia('(max-width: 800px)');
    const updateMenu = (open) => {
        adminMenu.hidden = !mobile.matches;
        adminMenu.setAttribute('aria-expanded', String(open));
        sidebar.hidden = mobile.matches && !open;
    };

    updateMenu(false);
    mobile.addEventListener('change', () => updateMenu(false));
    adminMenu.addEventListener('click', () => updateMenu(sidebar.hidden));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && mobile.matches && !sidebar.hidden) {
            updateMenu(false);
            adminMenu.focus();
        }
    });
}
```

## `tests/feature/AdminManagementTest.php`

```php
<?php

use App\Database\Seeds\ContentSeeder;
use App\Models\AdminVendorModel;
use App\Models\PublicContentModel;
use App\Models\VendorApplicationModel;
use App\Services\AdminAccounts;
use App\Services\AdminContent;
use App\Services\AdminVendorReview;
use App\Services\VendorFiles;
use App\Services\VendorRevision;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\VendorPortal;

final class AdminManagementTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;

    private int $super;
    private int $reviewer;
    private int $editor;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        $now = gmdate('Y-m-d H:i:s');
        foreach (['super_admin' => 'super', 'reviewer' => 'reviewer', 'content_editor' => 'editor'] as $role => $property) {
            $this->db->table('admins')->insert([
                'name' => $property, 'email' => $property . '@example.test',
                'password_hash' => password_hash('TestPassword!123', PASSWORD_DEFAULT, ['cost' => 4]),
                'role' => $role, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->{$property} = (int) $this->db->insertID();
        }
    }

    private function auth(int $id, array $extra = []): self
    {
        return $this->withSession($extra + ['jembermart_admin_auth' => [
            'id' => $id, 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600,
        ]]);
    }

    private function submitAs(int $admin, string $url, array $data): \CodeIgniter\Test\TestResponse
    {
        $hash = csrf_hash();

        return $this->auth($admin, [csrf_token() => $hash])->post($url, $data + [csrf_token() => $hash]);
    }

    private function application(string $status = 'pending_review'): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('companies')->insert([
            'name' => 'Usaha Uji <script>alert(1)</script>', 'business_type' => 'Pangan', 'legal_form' => 'CV',
            'address' => 'Alamat uji', 'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates', 'postal_code' => '68131',
            'contact_name' => 'Kontak Uji', 'contact_title' => 'Pemilik', 'phone' => '081234567890', 'email' => 'vendor@example.test',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $company = $this->db->insertID();
        $this->db->table('vendor_applications')->insert([
            'company_id' => $company, 'registration_number' => 'JM-' . strtoupper(bin2hex(random_bytes(12))),
            'submission_key_hash' => hash('sha256', random_bytes(32)), 'revision_code_hash' => password_hash('code', PASSWORD_DEFAULT, ['cost' => 4]),
            'status' => $status, 'submitted_at' => $now, 'consented_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    public function testEveryAdminModuleRendersWithRealDatabase(): void
    {
        $id = $this->application();
        foreach (['dashboard', 'pengajuan-vendor', 'pengajuan-vendor/detail/' . $id, 'admin-users', 'admin-users/tambah', 'admin-users/edit/' . $this->reviewer] as $path) {
            $this->auth($this->super)->get('admin/' . $path)->assertStatus(200);
        }
        foreach (\Config\AdminContent::RESOURCES as $resource => $definition) {
            $this->auth($this->super)->get('admin/' . $resource)->assertStatus(200);
            $result = $this->auth($this->super)->get('admin/' . $resource . '/tambah');
            $result->assertStatus($resource === 'tentang' ? 303 : 200);
            $row = $this->db->table($definition['table'])->get()->getRowArray();
            if ($row !== null) {
                $this->auth($this->super)->get('admin/' . $resource . '/edit/' . $row['id'])->assertStatus(200);
                if ($resource !== 'tentang') {
                    $this->auth($this->super)->get('admin/' . $resource . '/hapus/' . $row['id'])->assertStatus(200);
                }
            }
        }
        $body = $this->auth($this->reviewer)->get('admin/pengajuan-vendor/detail/' . $id)->getBody();
        $this->assertStringContainsString('&lt;script&gt;', $body);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $body);
    }

    public function testRoleFiltersProtectReadWriteAndDocumentRoutes(): void
    {
        $id = $this->application();
        $this->withSession([])->get('admin/pengajuan-vendor')->assertRedirectTo(url_to('admin.login'));
        foreach (['homepage', 'promo', 'produk', 'kategori', 'layanan', 'tentang', 'admin-users'] as $path) {
            $this->auth($this->reviewer)->get('admin/' . $path)->assertStatus(403);
            $this->submitAs($this->reviewer, 'admin/' . $path . '/tambah', [])->assertStatus(403);
        }
        $this->auth($this->editor)->get('admin/pengajuan-vendor')->assertStatus(403);
        $this->auth($this->editor)->get('admin/pengajuan-vendor/detail/' . $id . '/dokumen/1')->assertStatus(403);
        $this->submitAs($this->editor, 'admin/pengajuan-vendor/detail/' . $id . '/status', ['version' => '1', 'status' => 'in_review'])->assertStatus(403);
        $this->auth($this->editor)->get('admin/admin-users')->assertStatus(403);
    }

    public function testCsrfBlocksWritesWithoutToken(): void
    {
        $this->assertSame(1, $this->db->table('services')->countAllResults());
        $this->expectException(\CodeIgniter\Security\Exceptions\SecurityException::class);
        $this->auth($this->editor)->post('admin/layanan/tambah', ['title' => 'Tanpa token']);
    }

    public function testContentCrudPublishesAndRemovesPublicService(): void
    {
        $input = ['title' => 'Layanan Uji', 'slug' => 'layanan-uji', 'description' => 'Deskripsi uji', 'icon_name' => 'bi-shop', 'display_order' => '2', 'is_active' => '1', 'record_version' => '1'];
        $this->submitAs($this->editor, 'admin/layanan/tambah', $input)->assertStatus(303);
        $row = $this->db->table('services')->where('slug', 'layanan-uji')->get()->getRowArray();
        $this->assertNotNull($row);
        $this->assertCount(1, (new PublicContentModel($this->db))->services());
        $this->withSession([])->get('layanan')->assertSee('Layanan Uji');
        $input['title'] = 'Layanan Diperbarui';
        $input['is_active'] = '0';
        $this->submitAs($this->editor, 'admin/layanan/edit/' . $row['id'], $input)->assertStatus(303);
        $this->assertSame([], (new PublicContentModel($this->db))->services());
        $this->submitAs($this->editor, 'admin/layanan/hapus/' . $row['id'], ['record_version' => '2'])->assertStatus(303);
        $this->assertNull($this->db->table('services')->where('id', $row['id'])->get()->getRowArray());
        $this->assertSame(3, $this->db->table('admin_activity_logs')->where('entity_type', 'services')->countAllResults());
    }

    public function testContentValidationRejectsUnsafeLinksDuplicatesAndInvalidDates(): void
    {
        $service = new AdminContent($this->db);
        [, $errors] = $service->validate('homepage', ['section_key' => 'hero', 'item_key' => 'main', 'title' => 'Hero', 'display_order' => '0', 'cta_label' => 'Klik', 'cta_url' => 'javascript:alert(1)'], null);
        $this->assertArrayHasKey('cta_url', $errors);
        $this->assertArrayHasKey('item_key', $errors);
        [, $errors] = $service->validate('promo', ['title' => 'Promo', 'slug' => 'promo', 'description' => 'Uji', 'starts_at' => '2026-11-13T12:00', 'ends_at' => '2026-11-12T12:00'], null);
        $this->assertArrayHasKey('ends_at', $errors);
        $this->submitAs($this->editor, 'admin/promo/tambah', ['title' => 'Promo'])->assertStatus(422);
        $this->submitAs($this->editor, 'admin/produk/tambah', ['name' => ['invalid']])->assertStatus(422);
    }

    public function testStaleContentUpdateAndReferencedCategoryDeleteAreRejected(): void
    {
        $row = $this->db->table('services')->get()->getRowArray();
        $service = new AdminContent($this->db);
        $service->save('layanan', ['title' => 'Versi terbaru'], $row, 1, $this->editor);
        try {
            $service->save('layanan', ['title' => 'Versi lama'], $row, 1, $this->editor);
            $this->fail('Stale update accepted');
        } catch (InvalidArgumentException) {
            $this->assertSame('Versi terbaru', $this->db->table('services')->where('id', $row['id'])->get()->getRowArray()['title']);
        }
        $category = $this->db->table('product_categories')->where('slug', 'lainnya')->get()->getRowArray();
        $this->expectException(InvalidArgumentException::class);
        $service->delete('kategori', (int) $category['id'], 1, $this->editor);
    }

    public function testReviewRevisionAndVendorResubmissionShareHistory(): void
    {
        $id = $this->application();
        $review = new AdminVendorReview($this->db);
        $review->change($id, 1, 'in_review', 'Mulai ditinjau', 'Rahasia internal', [], $this->reviewer);
        $review->change($id, 2, 'needs_revision', 'Perbaiki alamat', 'Catatan internal rahasia', ['company' => true], $this->reviewer);
        $application = (new VendorApplicationModel($this->db))->trackingById($id);
        $request = (new VendorApplicationModel($this->db))->lastRevisionRequest($id);
        $scope = VendorRevision::scope($request['revision_targets']);
        $this->assertTrue($scope['company']);
        $revision = new VendorRevision($this->db, new VendorFiles(new VendorPortal()));
        $draft = $revision->createDraft($application, $scope);
        $draft['company']['address'] = 'Alamat diperbaiki';
        $this->assertTrue($revision->apply($application, $draft));
        $record = $this->db->table('vendor_applications')->where('id', $id)->get()->getRowArray();
        $this->assertSame('in_review', $record['status']);
        $this->assertSame(4, (int) $record['version']);
        $review->change($id, 4, 'approved', 'Selamat bergabung', '', [], $this->reviewer);
        $timeline = (new VendorApplicationModel($this->db))->publicTimeline($id);
        $this->assertCount(4, $timeline);
        $this->assertStringNotContainsString('internal', json_encode($timeline));
        $this->auth($this->reviewer)->get('admin/pengajuan-vendor/detail/' . $id)->assertSee('Catatan internal rahasia');
        $this->withSession(['vendor_tracking_access' => ['application_id' => $id, 'expires_at' => time() + 300]])->get('cek-status')->assertDontSee('Catatan internal rahasia');
    }

    public function testReviewRejectsInvalidTransitionsAndStaleVersions(): void
    {
        $id = $this->application();
        $review = new AdminVendorReview($this->db);
        foreach ([[1, 'approved', 'Ok', []], [1, 'needs_revision', '', []]] as [$version, $status, $note, $scope]) {
            try {
                $review->change($id, $version, $status, $note, '', $scope, $this->reviewer);
                $this->fail('Invalid transition accepted');
            } catch (InvalidArgumentException) {
                $this->assertSame(0, $this->db->table('application_status_histories')->countAllResults());
            }
        }
        $review->change($id, 1, 'in_review', '', '', [], $this->reviewer);
        try {
            $review->change($id, 1, 'rejected', 'Alasan', '', [], $this->reviewer);
            $this->fail('Stale version accepted');
        } catch (InvalidArgumentException) {
            $this->assertSame(1, $this->db->table('application_status_histories')->countAllResults());
            $this->assertSame(1, $this->db->table('admin_activity_logs')->where('entity_type', 'vendor_application')->countAllResults());
        }
    }

    public function testReviewPostAndWibDateFilters(): void
    {
        $id = $this->application();
        $this->submitAs($this->reviewer, 'admin/pengajuan-vendor/detail/' . $id . '/status', ['version' => '1', 'status' => 'in_review'])->assertStatus(303);
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
        $model = new AdminVendorModel($this->db);
        $this->assertSame(1, $model->listing(['q' => 'Usaha Uji', 'status' => 'in_review', 'from' => $today, 'to' => $today], 1)['total']);
        $this->assertSame(0, $model->listing(['q' => '', 'status' => 'approved', 'from' => '', 'to' => ''], 1)['total']);
    }

    public function testAccountsHashPasswordsInvalidateSessionsAndPreventSelfLockout(): void
    {
        $service = new AdminAccounts($this->db);
        [$data, $errors] = $service->validate(['name' => 'Baru', 'email' => 'BARU@example.test', 'role' => 'reviewer', 'is_active' => '1', 'password' => 'NewPassword!123', 'password_confirm' => 'NewPassword!123'], true);
        $this->assertSame([], $errors);
        $id = $service->save($data, null, 1, $this->super);
        $row = $this->db->table('admins')->where('id', $id)->get()->getRowArray();
        $this->assertTrue(password_verify('NewPassword!123', $row['password_hash']));
        $this->assertSame('baru@example.test', $row['email']);
        $data['password'] = '';
        $data['is_active'] = '0';
        $service->save($data, $id, 1, $this->super);
        $this->auth($id)->get('admin/dashboard')->assertStatus(303);
        $self = ['name' => 'super', 'email' => 'super@example.test', 'role' => 'reviewer', 'is_active' => '1', 'password' => ''];
        $this->expectException(InvalidArgumentException::class);
        $service->save($self, $this->super, 1, $this->super);
    }

    public function testAccountValidationAndPostNeverEchoPasswords(): void
    {
        $invalid = $this->submitAs($this->super, 'admin/admin-users/tambah', ['name' => 'Uji', 'email' => 'bad', 'role' => 'unknown', 'password' => 'secret-visible']);
        $invalid->assertStatus(422);
        $invalid->assertDontSee('secret-visible');
        $result = $this->submitAs($this->super, 'admin/admin-users/tambah', ['name' => 'Uji', 'email' => 'new@example.test', 'role' => 'reviewer', 'is_active' => '1', 'password' => 'ValidPassword!12', 'password_confirm' => 'ValidPassword!12']);
        $result->assertStatus(303);
        $this->assertSame(1, $this->db->table('admins')->where('email', 'new@example.test')->countAllResults());
        $this->auth($this->super)->get('admin/admin-users')->assertDontSee('password_hash');
    }

    public function testCmsHomepageCategoryProductAndProfileRoundTrip(): void
    {
        $service = new AdminContent($this->db);
        $resources = [
            'homepage' => ['section_key' => 'strength', 'item_key' => 'uji', 'title' => 'Keunggulan uji', 'body' => 'Konten uji', 'display_order' => '1', 'is_active' => '1'],
            'kategori' => ['name' => 'Kategori uji', 'slug' => 'kategori-uji', 'display_order' => '1', 'is_active' => '1'],
        ];
        $ids = [];
        foreach ($resources as $resource => $input) {
            [$data, $errors] = $service->validate($resource, $input, null);
            $this->assertSame([], $errors);
            $ids[$resource] = $service->save($resource, $data, null, 1, $this->editor);
        }
        $input = ['category_id' => (string) $ids['kategori'], 'name' => 'Produk uji', 'slug' => 'produk-uji', 'description' => 'Uji', 'display_order' => '1', 'is_active' => '1', 'is_featured' => '1'];
        [$data, $errors] = $service->validate('produk', $input, null);
        $this->assertSame([], $errors);
        $productId = $service->save('produk', $data, null, 1, $this->editor);
        $public = new PublicContentModel($this->db);
        $this->assertSame('Keunggulan uji', $public->section('strength')[0]['title']);
        $this->assertSame('Produk uji', $public->products()[0]['name']);
        $profile = $this->db->table('company_profiles')->where('profile_key', 'main')->get()->getRowArray();
        [$data, $errors] = $service->validate('tentang', ['display_name' => 'Nama Uji', 'latitude' => '-8.172357', 'longitude' => '113.700302', 'contact_email' => 'info@example.test'], $profile);
        $this->assertSame([], $errors);
        $service->save('tentang', $data, $profile, 1, $this->editor);
        $this->assertSame('Nama Uji', $public->profile()['display_name']);
        $service->delete('produk', $productId, 1, $this->editor);
        $service->delete('kategori', $ids['kategori'], 1, $this->editor);
        $service->delete('homepage', $ids['homepage'], 1, $this->editor);
        $this->assertSame([], $public->products());
        $this->assertSame([], $public->section('strength'));
    }

    public function testPromoDateConversionAndExpiredPublication(): void
    {
        $service = new AdminContent($this->db);
        [$data, $errors] = $service->validate('promo', ['title' => 'Promo lama', 'slug' => 'promo-lama', 'description' => 'Uji', 'starts_at' => '2020-01-01T07:00', 'ends_at' => '2020-01-02T07:00', 'is_active' => '1'], null);
        $this->assertSame([], $errors);
        $this->assertSame('2020-01-01 00:00:00', $data['starts_at']);
        $id = $service->save('promo', $data + ['banner_key' => 'example.png'], null, 1, $this->editor);
        $this->assertSame([], (new PublicContentModel($this->db))->promos());
        $this->auth($this->editor)->get('admin/promo/edit/' . $id)->assertSee('2020-01-01T07:00');
        $service->delete('promo', $id, 1, $this->editor);
    }

    public function testPaginationSearchAndActiveFilters(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        for ($i = 1; $i <= 18; $i++) {
            $this->db->table('services')->insert(['title' => 'Uji ' . $i, 'slug' => 'uji-' . $i, 'description' => 'Uji', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }
        $model = new \App\Models\AdminContentModel($this->db);
        $first = $model->listing('layanan', 'Uji ', '1', 1);
        $second = $model->listing('layanan', 'Uji ', '1', 2);
        $this->assertSame(18, $first['total']);
        $this->assertCount(15, $first['rows']);
        $this->assertCount(3, $second['rows']);
        $this->assertSame(1, $model->listing('layanan', '', '0', 1)['total']);
        $this->auth($this->editor)->get('admin/layanan?page=2&active=1&q=Uji')->assertSee('Halaman 2 dari 2');
    }

    public function testAccountUpdatesRevokeAnAlreadyAuthenticatedSession(): void
    {
        $this->auth($this->reviewer)->get('admin/dashboard')->assertStatus(200);
        $service = new AdminAccounts($this->db);
        $data = ['name' => 'Peninjau Baru', 'email' => 'reviewer@example.test', 'role' => 'content_editor', 'is_active' => '1', 'password' => 'UpdatedPassword!123'];
        $service->save($data, $this->reviewer, 1, $this->super);
        $this->auth($this->reviewer)->get('admin/dashboard')->assertRedirectTo(url_to('admin.login'));
        $row = $this->db->table('admins')->where('id', $this->reviewer)->get()->getRowArray();
        $this->assertSame(2, (int) $row['session_version']);
        $this->assertTrue(password_verify('UpdatedPassword!123', $row['password_hash']));
        $this->expectException(InvalidArgumentException::class);
        $service->save($data, $this->reviewer, 1, $this->super);
    }

    public function testLastSuperAdminCannotBeDisabledByAnotherActor(): void
    {
        $service = new AdminAccounts($this->db);
        $this->expectException(InvalidArgumentException::class);
        $service->save(['name' => 'super', 'email' => 'super@example.test', 'role' => 'super_admin', 'is_active' => '0', 'password' => ''], $this->super, 1, $this->reviewer);
    }

    public function testRejectedApplicationRequiresReasonAndCannotBeReopened(): void
    {
        $id = $this->application('in_review');
        $service = new AdminVendorReview($this->db);
        try {
            $service->change($id, 1, 'rejected', '', '', [], $this->reviewer);
            $this->fail('Rejection without reason accepted');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, $this->db->table('application_status_histories')->countAllResults());
        }
        $service->change($id, 1, 'rejected', 'Belum memenuhi persyaratan', '', [], $this->reviewer);
        $this->expectException(InvalidArgumentException::class);
        $service->change($id, 2, 'in_review', '', '', [], $this->reviewer);
    }
}
```

## `tests/_support/admin_http_fixture.php`

```php
<?php

// Fixture for scripts/test-admin-http.py. Refuse to touch the configured local database.
$root = dirname(__DIR__, 2);
$database = getenv('database.tests.database');
if (getenv('CI_ENVIRONMENT') !== 'testing' || $database === false
    || str_replace('\\', '/', $database) !== str_replace('\\', '/', $root . '/build/admin-http-test.sqlite')) {
    throw new RuntimeException('Use the isolated HTTP test runner.');
}
foreach (getenv() as $key => $value) {
    if (str_starts_with($key, 'database.') || str_starts_with($key, 'app.') || str_starts_with($key, 'session.')) {
        $_ENV[$key] = $_SERVER[$key] = $value;
    }
}
require $root . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
$db = db_connect('tests');
if ($db->DBDriver !== 'SQLite3' || str_replace('\\', '/', $db->database) !== str_replace('\\', '/', $database)) {
    throw new RuntimeException('Database isolation failed.');
}
service('migrations', null, $db, false)->setNamespace('App')->latest();
\Config\Database::seeder('tests')->call(\App\Database\Seeds\ContentSeeder::class);
$now = gmdate('Y-m-d H:i:s');
$db->table('admins')->insert([
    'name' => 'Admin Pengujian', 'email' => 'http-test@example.test',
    'password_hash' => password_hash('DisposableTest!123', PASSWORD_DEFAULT),
    'role' => 'super_admin', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
]);
// A sample application exercises private document access and the review form.
$db->table('companies')->insert([
    'name' => 'Perusahaan Uji Lokal', 'business_type' => 'Makanan', 'legal_form' => 'CV', 'address' => 'Alamat pengujian',
    'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates', 'postal_code' => '68131',
    'contact_name' => 'Kontak Uji', 'contact_title' => 'Pemilik', 'phone' => '081234567890', 'email' => 'vendor-test@example.test',
    'created_at' => $now, 'updated_at' => $now,
]);
$companyId = $db->insertID();
$db->table('vendor_applications')->insert([
    'company_id' => $companyId, 'registration_number' => 'JM-' . str_repeat('A', 24),
    'submission_key_hash' => hash('sha256', 'http-test'), 'revision_code_hash' => password_hash('test-revision', PASSWORD_DEFAULT),
    'status' => 'in_review', 'submitted_at' => $now, 'consented_at' => $now, 'created_at' => $now, 'updated_at' => $now,
]);
$application = $db->insertID();
$category = $db->table('product_categories')->where('slug', 'makanan')->get()->getRowArray();
$db->table('vendor_products')->insert([
    'application_id' => $application, 'category_id' => $category['id'], 'name' => 'Produk Uji', 'description' => 'Contoh produk untuk pengujian lokal.',
    'brand' => 'Merek Uji', 'offer_price' => '15000', 'unit' => 'pak', 'supply_capacity' => '100 pak per bulan',
    'created_at' => $now, 'updated_at' => $now,
]);
$product = $db->insertID();
$db->table('vendor_documents')->insert([
    'application_id' => $application, 'vendor_product_id' => $product, 'document_type' => 'product_photo',
    'storage_key' => str_repeat('a', 32) . '/' . str_repeat('b', 32) . '.png', 'original_name' => 'foto-produk-uji.png',
    'mime_type' => 'image/png', 'size_bytes' => filesize($root . '/public/assets/images/jember-mart-icon.png'),
    'created_at' => $now, 'updated_at' => $now,
]);
echo "HTTP fixture ready.\n";
```

## `tests/_support/admin_http_router.php`

```php
<?php

// Test-only router, outside public/. Explicit overrides survive Windows PHP's
// differing handling of dotted environment-variable names in CLI and web SAPIs.
$root = dirname(__DIR__, 2);
$database = $root . '/build/admin-http-test.sqlite';
if (getenv('JEMBERMART_HTTP_QA') !== '1' || ! is_file($database)) {
    http_response_code(503);
    exit('Start the isolated HTTP test runner first.');
}
$_SERVER['CI_ENVIRONMENT'] = $_ENV['CI_ENVIRONMENT'] = 'development';
foreach ([
    'database.default.database' => $database, 'database.default.DBDriver' => 'SQLite3', 'database.default.DBPrefix' => 'db_',
    'app.baseURL' => getenv('JEMBERMART_HTTP_BASE'), 'session.savePath' => $root . '/build/admin-http-sessions',
] as $key => $value) {
    $_ENV[$key] = $_SERVER[$key] = $value;
}
return require $root . '/vendor/codeigniter4/framework/system/rewrite.php';
```

## `scripts/test-admin-http.py`

```python
"""Run real HTTP/multipart tests against an isolated SQLite database on loopback.

Requires Python stdlib and PHP 8.2+ with sqlite3 available. Never changes .env.
Use --keep-server for browser QA; Ctrl+C stops it and removes disposable files.
"""
import argparse
import http.cookiejar
import os
from pathlib import Path
import re
import socket
import sqlite3
import subprocess
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser()
parser.add_argument('--php', default=r'C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe')
parser.add_argument('--port', type=int, default=8087)
parser.add_argument('--keep-server', action='store_true')
parser.add_argument('--cleanup', action='store_true', help='Remove leftover disposable files after an interrupted test run (stop its server first).')
args = parser.parse_args()
base = f'http://127.0.0.1:{args.port}/'
database = ROOT / 'build/admin-http-test.sqlite'
upload_root = ROOT / 'writable/uploads/media'
vendor_dir = ROOT / 'writable/uploads/vendor' / ('a' * 32)
vendor_file = vendor_dir / ('b' * 32 + '.png')
session_dir = ROOT / 'build/admin-http-sessions'
def cleanup():
    # Read exact media keys owned by this test database; never infer ownership
    # from changes in the shared upload directory while the test is running.
    if database.is_file():
        with sqlite3.connect(f'file:{database.as_posix()}?mode=ro', uri=True) as connection:
            if connection.execute("SELECT name FROM sqlite_master WHERE name='db_promos'").fetchone():
                for (key,) in connection.execute('SELECT banner_key FROM db_promos'):
                    if re.fullmatch(r'[a-f0-9]{32}\.(jpg|png|webp)', key or ''):
                        (upload_root / key).unlink(missing_ok=True)
        connection.close()
    vendor_file.unlink(missing_ok=True)
    if vendor_dir.exists() and not any(vendor_dir.iterdir()):
        vendor_dir.rmdir()
    database.unlink(missing_ok=True)
    (ROOT / 'build/admin-http-stop').unlink(missing_ok=True)
    if session_dir.exists():
        for path in session_dir.iterdir():
            if path.is_file() and re.fullmatch(r'ci_session[0-9a-z,-]+', path.name):
                path.unlink()
        if not any(session_dir.iterdir()):
            session_dir.rmdir()

if args.cleanup:
    with socket.socket() as probe:
        probe.bind(('127.0.0.1', args.port))
    cleanup()
    print('Disposable HTTP test files removed.')
    raise SystemExit(0)
database.parent.mkdir(exist_ok=True)
session_dir.mkdir(exist_ok=True)
if database.exists() or vendor_file.exists():
    raise SystemExit('Disposable test path exists. Finish the previous test run before retrying.')
with socket.socket() as probe:
    probe.bind(('127.0.0.1', args.port))
env = os.environ.copy()
env.update({
    'CI_ENVIRONMENT': 'testing', 'database.tests.database': str(database),
    'database.tests.DBDriver': 'SQLite3', 'app.baseURL': base,
    'database.default.database': str(database), 'database.default.DBDriver': 'SQLite3', 'database.default.DBPrefix': 'db_',
    'session.savePath': str(session_dir),
})
flags = subprocess.CREATE_NO_WINDOW if os.name == 'nt' else 0
php = [args.php, '-d', 'extension=sqlite3', '-d', 'variables_order=EGPCS']
server = None
log_file = open(ROOT / 'build/admin-http-server.log', 'w', encoding='utf-8')
jar = http.cookiejar.CookieJar()
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
anonymous = urllib.request.build_opener()

def request(path, data=None, headers=None, opener=client):
    req = urllib.request.Request(base + path, data=data, headers=headers or {})
    try:
        response = opener.open(req, timeout=10)
    except urllib.error.HTTPError as error:
        response = error
    body = response.read()
    return response.status, body, response.headers, response.url

def form(path):
    status, body, _, _ = request(path)
    assert status == 200, (path, status)
    token = re.search(rb'name="csrf_test_name" value="([^"]+)"', body)
    assert token, path
    return {'csrf_test_name': token.group(1).decode()}

def post(path, fields, files=None):
    if files is None:
        return request(path, urllib.parse.urlencode(fields).encode())
    boundary = 'JemberMartHttpTestBoundary'
    parts = []
    for key, value in fields.items():
        parts += [f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode()]
    for key, (name, mime, content) in files.items():
        parts += [f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"; filename="{name}"\r\nContent-Type: {mime}\r\n\r\n'.encode(), content, b'\r\n']
    parts += [f'--{boundary}--\r\n'.encode()]
    return request(path, b''.join(parts), {'Content-Type': f'multipart/form-data; boundary={boundary}'})

try:
    subprocess.run(php + ['tests/_support/admin_http_fixture.php'], cwd=ROOT, env=env, check=True, creationflags=flags)
    vendor_dir.mkdir(parents=True, exist_ok=True)
    vendor_file.write_bytes((ROOT / 'public/assets/images/jember-mart-icon.png').read_bytes())
    server_env = env | {'CI_ENVIRONMENT': 'development', 'JEMBERMART_HTTP_QA': '1', 'JEMBERMART_HTTP_BASE': base}
    server = subprocess.Popen(php + ['-S', f'127.0.0.1:{args.port}', '-t', 'public', 'tests/_support/admin_http_router.php'], cwd=ROOT, env=server_env, stdout=log_file, stderr=log_file, creationflags=flags)
    for _ in range(60):
        try:
            if request('admin/login')[0] == 200:
                break
        except (OSError, urllib.error.URLError):
            time.sleep(.1)
    fields = form('admin/login') | {'email': 'http-test@example.test', 'password': 'DisposableTest!123'}
    status, body, _, url = post('admin/login', fields)
    assert status == 200 and url.endswith('admin/dashboard'), (status, url)
    print('PASS: real login and dashboard.', flush=True)
    # Authenticated download and anonymous denial, using a harmless synthetic photo.
    doc = 'admin/pengajuan-vendor/detail/1/dokumen/1'
    status, content, headers, _ = request(doc)
    assert status == 200 and content == vendor_file.read_bytes()
    assert 'no-store' in headers.get('Cache-Control', '')
    assert request(doc, opener=anonymous)[3].endswith('admin/login')
    assert request('admin/pengajuan-vendor/detail/999/dokumen/1')[0] == 404
    print('PASS: private document authorization, ownership, and no-store.', flush=True)
    # Multipart upload, real move_uploaded_file(), and publication through media route.
    fields = form('admin/promo/tambah') | {'title': 'Promo Pengujian Lokal', 'slug': 'promo-pengujian-lokal', 'description': 'Konten sintetis pengujian.', 'starts_at': '2026-01-01T00:00', 'ends_at': '2030-01-01T00:00', 'is_active': '1', 'record_version': '1'}
    status, body, _, url = post('admin/promo/tambah', fields, {'banner_key': ('banner.png', 'image/png', vendor_file.read_bytes())})
    assert status == 200 and url.endswith('admin/promo'), (status, url)
    with sqlite3.connect(database) as connection:
        media = connection.execute("SELECT banner_key FROM db_promos WHERE slug='promo-pengujian-lokal'").fetchone()[0]
    connection.close()
    assert b'Promo Pengujian Lokal' in body and re.fullmatch(r'[a-f0-9]{32}\.png', media)
    assert request(f'media/promo/{media}', opener=anonymous)[0] == 200
    assert request('promo/promo-pengujian-lokal', opener=anonymous)[0] == 200
    # MIME spoofing and oversize uploads are rejected with a field error.
    fields = form('admin/layanan/tambah') | {'title': 'Tolak unggahan', 'slug': 'tolak-unggahan', 'description': 'Uji', 'display_order': '0', 'is_active': '1', 'record_version': '1'}
    assert post('admin/layanan/tambah', fields, {'image_key': ('fake.png', 'image/png', b'<?php echo 1;')})[0] == 422
    fields = form('admin/layanan/tambah') | {k: v for k, v in fields.items() if k != 'csrf_test_name'}
    assert post('admin/layanan/tambah', fields, {'image_key': ('large.png', 'image/png', vendor_file.read_bytes() + b'0' * (3 * 1024 * 1024))})[0] == 422
    print('PASS: multipart image publishing; MIME spoofing and oversize rejected.', flush=True)
    # Inactive media cannot be fetched publicly, but remains available in CMS.
    fields = form('admin/promo/edit/1') | {'title': 'Promo Pengujian Lokal', 'slug': 'promo-pengujian-lokal', 'description': 'Konten sintetis pengujian.', 'starts_at': '2026-01-01T00:00', 'ends_at': '2030-01-01T00:00', 'record_version': '1'}
    assert post('admin/promo/edit/1', fields)[0] == 200
    assert request(f'media/promo/{media}', opener=anonymous)[0] == 404
    assert request('admin/promo/gambar/1/banner_key')[0] == 200
    assert post('admin/layanan/tambah', {'title': 'Tanpa CSRF'})[0] == 403
    print('PASS: inactive media privacy and real HTTP CSRF denial.', flush=True)
    if args.keep_server:
        # Preserve only the isolated test session for browser layout QA.
        print(f'QA_READY {base} (test login: http-test@example.test / DisposableTest!123)', flush=True)
        while not (ROOT / 'build/admin-http-stop').exists():
            time.sleep(1)
finally:
    if server:
        server.terminate()
        server.wait(timeout=10)
    log_file.close()
    cleanup()
```

