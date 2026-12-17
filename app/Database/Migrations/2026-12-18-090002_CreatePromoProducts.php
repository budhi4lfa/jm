<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreatePromoProducts extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            // Products follow the schedule of their promo and appear on its detail page.
            'promo_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'category_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'unit' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'image_key' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            // Whole rupiah. The saving percentage is always calculated from these two prices.
            'normal_price' => ['type' => 'INT', 'unsigned' => true],
            'promo_price' => ['type' => 'INT', 'unsigned' => true],
            'display_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'is_active' => ['type' => 'BOOLEAN', 'default' => 0],
            'record_version' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
        ]);
        $this->forge->addKey(['promo_id', 'is_active', 'display_order']);
        $this->forge->addKey('category_id');
        $this->forge->addForeignKey('promo_id', 'promos', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('category_id', 'product_categories', 'id', 'RESTRICT', 'RESTRICT');
        $this->createInnoDbTable('promo_products');
    }

    public function down(): void
    {
        $this->dropTable('promo_products');
    }
}
