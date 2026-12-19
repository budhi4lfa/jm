<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->group('', ['namespace' => 'App\Controllers\PublicSite'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Website::home', ['as' => 'public.home']);
    $routes->get('promo', 'Website::promos', ['as' => 'public.promos']);
    $routes->get('promo/(:segment)', 'Website::promo/$1', ['as' => 'public.promo']);
    $routes->get('tentang', 'Website::about', ['as' => 'public.about']);
    $routes->post('tentang/kontak', 'Contact::send', ['as' => 'public.contact']);
    $routes->get('kebijakan-privasi', 'Website::privacy', ['as' => 'public.privacy']);
    $routes->get('sitemap.xml', 'Seo::sitemap', ['as' => 'public.sitemap']);
    $routes->get('robots.txt', 'Seo::robots');
    $routes->get('media/(:segment)/(:segment)', 'Media::show/$1/$2', ['as' => 'public.media']);
});

$routes->group('admin', ['namespace' => 'App\Controllers\Admin'], static function (RouteCollection $routes): void {
    $routes->get('login', 'Login::index', ['as' => 'admin.login']);
    $routes->post('login', 'Login::authenticate');
    $routes->get('/', 'Dashboard::index', ['filter' => 'adminAuth:dashboard']);
    $routes->get('dashboard', 'Dashboard::index', ['as' => 'admin.dashboard', 'filter' => 'adminAuth:dashboard']);
    $routes->get('pengaturan-waktu', 'TimeSettings::index', ['as' => 'admin.time_settings', 'filter' => 'adminAuth:settings']);
    $routes->post('pengaturan-waktu', 'TimeSettings::save', ['filter' => 'adminAuth:settings']);
    $routes->get('aktivitas', 'Activity::index', ['as' => 'admin.activity', 'filter' => 'adminAuth:activity']);
    $routes->post('aktivitas/hapus', 'Activity::deleteSelected', ['filter' => 'adminAuth:activity']);
    $routes->get('homepage', 'Content::homepage', ['filter' => 'adminAuth:content']);
    $routes->get('animasi-judul', 'TitleAnimations::index', ['filter' => 'adminAuth:content']);
    $routes->post('animasi-judul', 'TitleAnimations::save', ['filter' => 'adminAuth:content']);
    $routes->get('homepage/bagian', 'Content::index/homepage', ['filter' => 'adminAuth:content']);
    $routes->get('homepage/judul-bagian', 'SectionTitles::index', ['as' => 'admin.section_titles', 'filter' => 'adminAuth:content']);
    $routes->post('homepage/judul-bagian', 'SectionTitles::save', ['filter' => 'adminAuth:content']);
    $routes->get('homepage/preview', 'HomepagePreview::index', ['as' => 'admin.homepage.preview', 'filter' => 'adminAuth:content']);
    $routes->post('homepage/preview', 'HomepagePreview::renderDraft', ['filter' => 'adminAuth:content']);
    $routes->get('preview/(tentang|layanan|promo)', 'Content::savedPreview/$1', ['as' => 'admin.content.preview', 'filter' => 'adminAuth:content']);
    $routes->get('preview/promo/(:num)', 'Content::previewPromo/$1', ['filter' => 'adminAuth:content']);
    $routes->post('preview/promo/(:num)', 'Content::previewPromo/$1', ['filter' => 'adminAuth:content']);
    $routes->post('preview/tentang', 'Content::previewAbout', ['filter' => 'adminAuth:content']);
    $routes->get('promo/banner-carousel/preview/(:num)', 'Content::previewCarousel/$1', ['filter' => 'adminAuth:content']);
    $routes->post('promo/banner-carousel/preview/(:num)', 'Content::previewCarousel/$1', ['filter' => 'adminAuth:content']);
    $routes->post('logout', 'Login::logout', ['as' => 'admin.logout', 'filter' => 'adminAuth:dashboard']);

    $routes->group('pengajuan-vendor', ['filter' => 'adminAuth:vendor'], static function (RouteCollection $routes): void {
        $routes->get('/', 'Vendors::index', ['as' => 'admin.vendors']);
        $routes->get('rekap', 'Vendors::recap', ['as' => 'admin.vendor.recap']);
        $routes->get('tambah', 'VendorManagement::form', ['filter' => 'adminAuth:vendor_manage']);
        $routes->post('tambah', 'VendorManagement::save', ['filter' => 'adminAuth:vendor_manage']);
        $routes->get('edit/(:num)', 'VendorManagement::form/$1', ['filter' => 'adminAuth:vendor_manage']);
        $routes->post('edit/(:num)', 'VendorManagement::save/$1', ['filter' => 'adminAuth:vendor_manage']);
        $routes->post('hapus', 'VendorManagement::archiveSelected', ['filter' => 'adminAuth:vendor_manage']);
        $routes->get('hapus/(:num)', 'VendorManagement::confirm/$1', ['filter' => 'adminAuth:vendor_manage']);
        $routes->post('hapus/(:num)', 'VendorManagement::archive/$1', ['filter' => 'adminAuth:vendor_manage']);
        $routes->post('pulihkan/(:num)', 'VendorManagement::restore/$1', ['filter' => 'adminAuth:vendor_manage']);
        $routes->post('kode-revisi/(:num)', 'VendorManagement::renewCode/$1', ['filter' => 'adminAuth:vendor_manage']);
        $routes->get('detail/(:num)', 'Vendors::detail/$1', ['as' => 'admin.vendor.detail']);
        $routes->get('detail/(:num)/laporan', 'Vendors::report/$1', ['as' => 'admin.vendor.report']);
        $routes->post('detail/(:num)/status', 'Vendors::status/$1');
        $routes->get('detail/(:num)/dokumen/(:num)', 'Vendors::document/$1/$2', ['as' => 'admin.vendor.document']);
    });
    $routes->get('promo/barang/(:num)', 'Content::pickProducts/$1', ['filter' => 'adminAuth:content']);
    $routes->post('promo/barang/(:num)', 'Content::savePicked/$1', ['filter' => 'adminAuth:content']);
    foreach (array_keys(\Config\AdminContent::RESOURCES) as $resource) {
        $path = \Config\AdminContent::path($resource);
        if ($resource === 'pengaturan-carousel') {
            $routes->get($path, 'Content::form/pengaturan-carousel/1', ['filter' => 'adminAuth:content']);
            $routes->post($path, 'Content::save/pengaturan-carousel/1', ['filter' => 'adminAuth:content']);
            continue;
        }
        if ($resource === 'latar-produk') {
            $routes->get($path, 'Content::form/latar-produk/1', ['filter' => 'adminAuth:content']);
            $routes->post($path, 'Content::save/latar-produk/1', ['filter' => 'adminAuth:content']);
            $routes->get($path . '/gambar/(:num)/(:segment)', 'Content::image/latar-produk/$1/$2', ['filter' => 'adminAuth:content']);
            continue;
        }
        if ($resource === 'tentang') {
            $routes->get($path, 'Content::form/tentang', ['filter' => 'adminAuth:content']);
        } elseif ($resource !== 'homepage') {
            $routes->get($path, 'Content::index/' . $resource, ['filter' => 'adminAuth:content']);
        }
        $routes->get($path . '/tambah', 'Content::form/' . $resource, ['filter' => 'adminAuth:content']);
        $routes->post($path . '/tambah', 'Content::save/' . $resource, ['filter' => 'adminAuth:content']);
        $routes->get($path . '/edit/(:num)', 'Content::form/' . $resource . '/$1', ['filter' => 'adminAuth:content']);
        $routes->get($path . '/gambar/(:num)/(:segment)', 'Content::image/' . $resource . '/$1/$2', ['filter' => 'adminAuth:content']);
        $routes->post($path . '/edit/(:num)', 'Content::save/' . $resource . '/$1', ['filter' => 'adminAuth:content']);
        if ($resource !== 'tentang') {
            $routes->post($path . '/hapus', 'Content::deleteSelected/' . $resource, ['filter' => 'adminAuth:content']);
        }
        $routes->get($path . '/hapus/(:num)', 'Content::confirm/' . $resource . '/$1', ['filter' => 'adminAuth:content']);
        $routes->post($path . '/hapus/(:num)', 'Content::delete/' . $resource . '/$1', ['filter' => 'adminAuth:content']);
    }
    $routes->group('pesan-masuk', ['filter' => 'adminAuth:messages'], static function (RouteCollection $routes): void {
        $routes->get('/', 'Messages::index');
        $routes->post('hapus', 'Messages::deleteSelected');
        $routes->get('(:num)', 'Messages::detail/$1');
        $routes->post('(:num)/status', 'Messages::status/$1');
        $routes->get('(:num)/hapus', 'Messages::confirm/$1');
        $routes->post('(:num)/hapus', 'Messages::delete/$1');
    });
    $routes->group('admin-users', ['filter' => 'adminAuth:admin_users'], static function (RouteCollection $routes): void {
        $routes->get('/', 'Accounts::index');
        $routes->get('tambah', 'Accounts::form');
        $routes->post('tambah', 'Accounts::save');
        $routes->get('edit/(:num)', 'Accounts::form/$1');
        $routes->post('edit/(:num)', 'Accounts::save/$1');
    });
});

$routes->group('', ['namespace' => 'App\Controllers\Vendor'], static function (RouteCollection $routes): void {
    $routes->get('layanan', 'Application::services', ['as' => 'public.services']);
    $routes->get('layanan/pengajuan/tahap/(:num)', 'Application::legacyStep/$1', ['as' => 'services.vendor.step']);
    // Old form submissions remain valid, and continue on the actual vendor portal.
    $routes->post('layanan/pengajuan/tahap/(:num)', 'Application::saveStep/$1');
    $routes->post('layanan/pengajuan/kirim', 'Application::submit', ['as' => 'services.vendor.submit']);
    $routes->get('pengajuan-vendor', 'Application::index', ['as' => 'public.vendor']);
    $routes->post('pengajuan-vendor/mulai', 'Application::start', ['as' => 'vendor.start']);
    $routes->get('pengajuan-vendor/tahap/(:num)', 'Application::step/$1', ['as' => 'vendor.step']);
    $routes->post('pengajuan-vendor/tahap/(:num)', 'Application::saveStep/$1');
    $routes->get('pengajuan-vendor/berkas/(:segment)', 'Application::file/$1', ['as' => 'vendor.file']);
    $routes->post('pengajuan-vendor/submit', 'Application::submit', ['as' => 'vendor.submit']);
    $routes->get('pengajuan-berhasil', 'Application::success', ['as' => 'vendor.success']);
    $routes->post('pengajuan-vendor/hapus-data', 'Application::forget', ['as' => 'vendor.forget']);
    $routes->get('cek-status', 'Tracking::index', ['as' => 'vendor.status']);
    $routes->post('cek-status', 'Tracking::lookup');
    $routes->get('cek-status/revisi', 'Tracking::revision', ['as' => 'vendor.revision']);
    $routes->post('cek-status/revisi', 'Tracking::unlockRevision');
    $routes->post('cek-status/revisi/kirim', 'Tracking::submitRevision', ['as' => 'vendor.revision.submit']);
    $routes->get('cek-status/revisi/berkas/(:segment)', 'Tracking::revisionFile/$1', ['as' => 'vendor.revision.file']);
});
