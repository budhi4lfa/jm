<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateVendorApplications extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'company_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'registration_number' => ['type' => 'VARCHAR', 'constraint' => 40],
            'submission_key_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'revision_code_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'status' => ['type' => 'VARCHAR', 'constraint' => 24],
            'version' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'submitted_at' => ['type' => 'DATETIME'],
            'consented_at' => ['type' => 'DATETIME'],
        ]);

        $this->forge->addUniqueKey('company_id');
        $this->forge->addUniqueKey('registration_number');
        $this->forge->addUniqueKey('submission_key_hash');
        $this->forge->addKey(['status', 'submitted_at']);
        $this->forge->addKey('submitted_at');
        $this->forge->addForeignKey('company_id', 'companies', 'id', 'RESTRICT', 'RESTRICT');

        $this->createInnoDbTable('vendor_applications');
    }

    public function down(): void
    {
        $this->dropTable('vendor_applications');
    }
}
