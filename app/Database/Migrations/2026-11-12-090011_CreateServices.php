<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateServices extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'title' => ['type' => 'VARCHAR', 'constraint' => 180],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 180],
            'description' => ['type' => 'TEXT'],
            'icon_name' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'image_key' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'display_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'is_active' => ['type' => 'BOOLEAN', 'default' => 0],
        ]);

        $this->forge->addUniqueKey('slug');
        $this->forge->addKey(['is_active', 'display_order']);

        $this->createInnoDbTable('services');
    }

    public function down(): void
    {
        $this->dropTable('services');
    }
}
