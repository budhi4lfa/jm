<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateHomepageProductBackgrounds extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'background_mode' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'auto'],
            'background_color' => ['type' => 'VARCHAR', 'constraint' => 7, 'null' => true],
            'image_key' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'record_version' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
        ]);
        $this->createInnoDbTable('homepage_product_backgrounds');
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('homepage_product_backgrounds')->insert([
            'id' => 1, 'background_mode' => 'auto', 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        $this->dropTable('homepage_product_backgrounds');
    }
}
