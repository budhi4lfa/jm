<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPromoSlideDuration extends Migration
{
    public function up(): void
    {
        // NULL follows the shared duration in promo_carousel_settings.
        $this->forge->addColumn('promo_slides', [
            'duration_seconds' => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true],
        ]);
    }

    public function down(): void
    {
        $this->db->resetDataCache();
        if ($this->db->fieldExists('duration_seconds', 'promo_slides')) {
            $this->forge->dropColumn('promo_slides', 'duration_seconds');
        }
    }
}
