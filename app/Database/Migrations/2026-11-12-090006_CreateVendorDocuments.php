<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateVendorDocuments extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'application_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'vendor_product_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'supersedes_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'document_type' => ['type' => 'VARCHAR', 'constraint' => 30],
            'storage_key' => ['type' => 'VARCHAR', 'constraint' => 255],
            'original_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'mime_type' => ['type' => 'VARCHAR', 'constraint' => 100],
            'size_bytes' => ['type' => 'INT', 'unsigned' => true],
            'retired_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addUniqueKey('storage_key');
        $this->forge->addUniqueKey(['application_id', 'id']);
        $this->forge->addKey(['application_id', 'document_type', 'retired_at']);
        $this->forge->addForeignKey('application_id', 'vendor_applications', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey(['application_id', 'vendor_product_id'], 'vendor_products', ['application_id', 'id'], 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey(['application_id', 'supersedes_id'], 'vendor_documents', ['application_id', 'id'], 'RESTRICT', 'RESTRICT');

        $this->createInnoDbTable('vendor_documents');
    }

    public function down(): void
    {
        $this->dropTable('vendor_documents');
    }
}
