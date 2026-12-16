<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateProductCategories extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 120],
            'image_key' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'display_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'is_active' => ['type' => 'BOOLEAN', 'default' => 0],
        ]);

        $this->forge->addUniqueKey('slug');
        $this->forge->addKey(['is_active', 'display_order']);

        $this->createInnoDbTable('product_categories');
    }

    public function down(): void
    {
        $this->dropTable('product_categories');
    }
}
