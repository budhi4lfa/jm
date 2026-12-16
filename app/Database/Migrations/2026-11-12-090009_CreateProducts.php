<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateProducts extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'category_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 180],
            'description' => ['type' => 'TEXT', 'null' => true],
            'image_key' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_featured' => ['type' => 'BOOLEAN', 'default' => 0],
            'display_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'is_active' => ['type' => 'BOOLEAN', 'default' => 0],
        ]);

        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('category_id');
        $this->forge->addKey(['is_active', 'is_featured', 'display_order']);
        $this->forge->addForeignKey('category_id', 'product_categories', 'id', 'RESTRICT', 'RESTRICT');

        $this->createInnoDbTable('products');
    }

    public function down(): void
    {
        $this->dropTable('products');
    }
}
