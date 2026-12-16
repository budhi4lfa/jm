<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPromoSlideTextAnimation extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('promo_slides', [
            'text_animation' => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'none'],
        ]);
        // Apply the new defaults only while an admin has never saved these settings.
        $this->db->table('promo_carousel_settings')->where('id', 1)->where('record_version', 1)
            ->update(['autoplay' => 1, 'interval_seconds' => 5, 'updated_at' => gmdate('Y-m-d H:i:s')]);
    }

    public function down(): void
    {
        $this->db->resetDataCache();
        if ($this->db->fieldExists('text_animation', 'promo_slides')) {
            $this->forge->dropColumn('promo_slides', 'text_animation');
        }
    }
}
