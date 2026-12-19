<aside class="admin-page-guide" aria-label="Bantuan halaman">
    <p class="admin-guide-purpose"><?= esc($guide['purpose']) ?></p>
    <details class="admin-guide-details">
        <summary>Panduan penggunaan</summary>
        <div class="admin-guide-body">
            <p class="admin-guide-impact"><strong>Dampak perubahan:</strong> <?= esc($guide['impact']) ?></p>
            <div class="admin-guide-tasks">
                <?php foreach ($guide['tasks'] as $heading => $steps): ?>
                    <section>
                        <h2><?= esc($heading) ?></h2>
                        <ol><?php foreach ($steps as $step): ?><li><?= esc($step) ?></li><?php endforeach ?></ol>
                    </section>
                <?php endforeach ?>
            </div>
            <?php if ($guide['notes'] !== []): ?>
                <section class="admin-guide-notes">
                    <h2>Catatan penting</h2>
                    <ul><?php foreach ($guide['notes'] as $note): ?><li><?= esc($note) ?></li><?php endforeach ?></ul>
                </section>
            <?php endif ?>
        </div>
    </details>
</aside>
