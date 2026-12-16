<?php

namespace App\Commands;

use App\Services\VendorFiles;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\VendorPortal;

class PruneVendorDrafts extends BaseCommand
{
    protected $group = 'Vendor';
    protected $name = 'vendor:prune-drafts';
    protected $description = 'Menghapus berkas sementara dari draf pengajuan yang sudah lama kedaluwarsa.';

    public function run(array $params): void
    {
        $config = config(VendorPortal::class);
        $removed = (new VendorFiles($config))->pruneStaging(time() - max(86400, $config->draftLifetime + 3600));
        CLI::write("Draf sementara yang dibersihkan: {$removed}.");
    }
}
