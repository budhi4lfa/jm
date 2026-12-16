<?php

namespace App\Commands;

use App\Services\ImageOptimizer;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class OptimizeMedia extends BaseCommand
{
    protected $group = 'Content';
    protected $name = 'media:optimize';
    protected $description = 'Memperkecil foto website yang terlalu besar. Berkas asli disalin ke writable/uploads/media-asli.';

    public function run(array $params): void
    {
        helper('public_site');
        $backup = WRITEPATH . 'uploads/media-asli';
        if (! is_dir($backup) && ! mkdir($backup, 0700, true)) {
            CLI::error('Folder cadangan tidak dapat dibuat.');

            return;
        }
        $before = $after = $count = 0;
        foreach (glob(WRITEPATH . 'uploads/media/*') ?: [] as $path) {
            $name = basename($path);
            $info = jm_media_key_is_valid($name) ? @getimagesize($path) : false;
            if ($info === false || max($info[0], $info[1]) <= ImageOptimizer::MAX_SIDE) {
                continue;
            }
            $size = filesize($path);
            $copy = $backup . '/' . $name;
            if (! is_file($copy) && (! copy($path, $copy) || filesize($copy) !== $size)) {
                CLI::error("Cadangan {$name} gagal dibuat. Berkas dilewati.");
                continue;
            }
            if ((new ImageOptimizer())->shrink($path)) {
                clearstatcache();
                $count++;
                $before += $size;
                $after += filesize($path);
            }
        }
        CLI::write(sprintf('Foto diperkecil: %d. Ukuran: %.1f MB menjadi %.1f MB.', $count, $before / 1048576, $after / 1048576));
    }
}
