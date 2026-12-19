<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSecondaryHeroButton extends Migration
{
    public function up(): void
    {
        // NULL keeps the default "Ajukan Produk" button, so existing banners look the same.
        $this->forge->addColumn('homepage_contents', [
            'cta2_label' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'cta_url'],
            'cta2_url' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'cta2_label'],
        ]);
    }

    public function down(): void
    {
        $this->db->resetDataCache();
        foreach (['cta2_url', 'cta2_label'] as $field) {
            if ($this->db->fieldExists($field, 'homepage_contents')) {
                $this->forge->dropColumn('homepage_contents', $field);
            }
        }
    }
}
