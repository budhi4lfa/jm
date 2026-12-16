<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateApplicationStatusHistories extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'application_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'admin_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'actor_type' => ['type' => 'VARCHAR', 'constraint' => 12],
            'previous_status' => ['type' => 'VARCHAR', 'constraint' => 24, 'null' => true],
            'new_status' => ['type' => 'VARCHAR', 'constraint' => 24],
            'public_note' => ['type' => 'TEXT', 'null' => true],
            'internal_note' => ['type' => 'TEXT', 'null' => true],
            'revision_targets' => ['type' => 'JSON', 'null' => true],
        ]);

        $this->forge->addKey(['application_id', 'created_at', 'id']);
        $this->forge->addKey('admin_id');
        $this->forge->addForeignKey('application_id', 'vendor_applications', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('admin_id', 'admins', 'id', 'RESTRICT', 'RESTRICT');

        $this->createInnoDbTable('application_status_histories');
    }

    public function down(): void
    {
        $this->dropTable('application_status_histories');
    }
}
