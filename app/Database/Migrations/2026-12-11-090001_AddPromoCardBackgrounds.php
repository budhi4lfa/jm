<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPromoCardBackgrounds extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('promos', [
            'card_background_mode' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true, 'default' => 'auto'],
            'card_background_color' => ['type' => 'VARCHAR', 'constraint' => 7, 'null' => true],
            'card_background_key' => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('promos', ['card_background_mode', 'card_background_color', 'card_background_key']);
    }
}
