<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateHomepageContents extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'section_key' => ['type' => 'VARCHAR', 'constraint' => 40],
            'item_key' => ['type' => 'VARCHAR', 'constraint' => 50],
            'title' => ['type' => 'VARCHAR', 'constraint' => 180],
            'body' => ['type' => 'TEXT', 'null' => true],
            'image_key' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'cta_label' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'cta_url' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'display_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'is_active' => ['type' => 'BOOLEAN', 'default' => 0],
        ]);

        $this->forge->addUniqueKey(['section_key', 'item_key']);
        $this->forge->addKey(['section_key', 'is_active', 'display_order']);

        $this->createInnoDbTable('homepage_contents');
    }

    public function down(): void
    {
        $this->dropTable('homepage_contents');
    }
}
