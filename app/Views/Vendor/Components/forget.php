<details class="vendor-forget">
    <summary>Memakai perangkat bersama? Hapus data dari perangkat ini</summary>
    <p class="vendor-hint">Draf yang belum dikirim, kode revisi yang tampil, dan akses Cek Status akan dihapus dari perangkat ini. Pengajuan yang sudah dikirim tetap kami proses. Simpan nomor registrasi dan kode revisi Anda terlebih dahulu.</p>
    <form action="<?= esc(url_to('vendor.forget'), 'attr') ?>" method="post" data-vendor-form>
        <?= csrf_field() ?>
        <button class="btn jm-btn jm-btn-secondary" type="submit">Selesai, hapus data dari perangkat ini</button>
    </form>
</details>
