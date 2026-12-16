<?php use Config\VendorPortal; ?>
<ul class="vendor-targets">
    <?php if ($scope['company']): ?><li>Identitas perusahaan dan penanggung jawab</li><?php endif ?>
    <?php if ($scope['products']): ?><li>Data produk atau layanan yang diajukan</li><?php endif ?>
    <?php foreach ($scope['documents'] as $type): ?><li><?= esc(VendorPortal::DOCUMENTS[$type]['label']) ?></li><?php endforeach ?>
</ul>
