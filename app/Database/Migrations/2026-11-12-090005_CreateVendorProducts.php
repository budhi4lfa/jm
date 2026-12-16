<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateVendorProducts extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'application_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'category_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'description' => ['type' => 'TEXT'],
            'brand' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'offer_price' => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'unit' => ['type' => 'VARCHAR', 'constraint' => 50],
            'supply_capacity' => ['type' => 'VARCHAR', 'constraint' => 120],
            'additional_info' => ['type' => 'TEXT', 'null' => true],
            'removed_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addUniqueKey(['application_id', 'id']);
        $this->forge->addKey('category_id');
        $this->forge->addForeignKey('application_id', 'vendor_applications', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('category_id', 'product_categories', 'id', 'RESTRICT', 'RESTRICT');

        $this->createInnoDbTable('vendor_products');
    }

    public function down(): void
    {
        $this->dropTable('vendor_products');
    }
}
