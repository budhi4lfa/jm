<?php
use App\Models\AdminModel;
$path = trim(service('uri')->getPath(), '/');
$links = ['admin/dashboard' => ['Dashboard', 'bi-grid']];
if ($canReview) {
    $links['admin/pengajuan-vendor'] = ['Pengajuan Vendor', 'bi-inbox'];
}
if ($canEditContent) {
    $links += [
        'admin/homepage' => ['Kelola Homepage', 'bi-house'],
        'admin/promo' => ['Kelola Promo', 'bi-percent'],
        'admin/tentang' => ['Halaman Tentang', 'bi-info-circle'],
        'admin/layanan' => ['Halaman Layanan', 'bi-tools'],
        'admin/animasi-judul' => ['Animasi Judul', 'bi-magic'],
    ];
}
$unreadMessages = 0;
if (AdminModel::can($admin, 'messages')) {
    $links['admin/pesan-masuk'] = ['Pesan Masuk', 'bi-envelope'];
    $unreadMessages = model(\App\Models\ContactMessageModel::class)->unreadCount();
}
if (AdminModel::can($admin, 'admin_users')) {
    $links['admin/admin-users'] = ['Akun Admin', 'bi-people'];
}
if (AdminModel::can($admin, 'activity')) {
    $links['admin/aktivitas'] = ['Aktivitas Admin', 'bi-clock-history'];
}
if (AdminModel::can($admin, 'settings')) {
    $links['admin/pengaturan-waktu'] = ['Pengaturan Waktu', 'bi-globe'];
}
?>
<aside class="admin-sidebar" id="admin-sidebar">
    <a class="brand" href="<?= esc(url_to('admin.dashboard'), 'attr') ?>"><span class="brand-symbol" aria-hidden="true">JM</span> Jember Mart</a>
    <nav class="admin-nav" aria-label="Navigasi administrator">
        <?php foreach ($links as $url => [$label, $icon]): ?>
            <a href="<?= esc(site_url($url), 'attr') ?>"<?= ($path === $url || str_starts_with($path, $url . '/')) ? ' aria-current="page"' : '' ?>><i class="bi <?= esc($icon, 'attr') ?>" aria-hidden="true"></i> <?= esc($label) ?><?php if ($url === 'admin/pesan-masuk' && $unreadMessages > 0): ?> <span class="admin-nav-count"><?= $unreadMessages > 99 ? '99+' : $unreadMessages ?><span class="visually-hidden"> belum dibaca</span></span><?php endif ?></a>
        <?php endforeach ?>
        <a href="<?= esc(url_to('public.home'), 'attr') ?>"><i class="bi bi-arrow-up-right" aria-hidden="true"></i> Website publik</a>
    </nav>
</aside>
