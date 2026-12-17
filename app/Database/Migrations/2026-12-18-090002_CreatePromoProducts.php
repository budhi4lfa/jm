<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreatePromoProducts extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'category_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'unit' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'image_key' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            // Whole rupiah. The saving percentage is always calculated from these two prices.
            'normal_price' => ['type' => 'INT', 'unsigned' => true],
            'promo_price' => ['type' => 'INT', 'unsigned' => true],
            'starts_at' => ['type' => 'DATETIME'],
            'ends_at' => ['type' => 'DATETIME'],
            'display_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'is_active' => ['type' => 'BOOLEAN', 'default' => 0],
            'record_version' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
        ]);
        $this->forge->addKey(['is_active', 'starts_at', 'ends_at']);
        $this->forge->addKey('category_id');
        $this->forge->addForeignKey('category_id', 'product_categories', 'id', 'RESTRICT', 'RESTRICT');
        $this->createInnoDbTable('promo_products');
    }

    public function down(): void
    {
        $this->dropTable('promo_products');
    }
}
