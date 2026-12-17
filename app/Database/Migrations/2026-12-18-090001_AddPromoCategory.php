<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPromoCategory extends Migration
{
    public function up(): void
    {
        // NULL means the promo is not tied to one category, so existing promos stay as they are.
        $this->forge->addColumn('promos', [
            'category_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
        ]);
    }

    public function down(): void
    {
        $this->db->resetDataCache();
        if ($this->db->fieldExists('category_id', 'promos')) {
            $this->forge->dropColumn('promos', 'category_id');
        }
    }
}
