<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateAdminActivityLogs extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'admin_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'action' => ['type' => 'VARCHAR', 'constraint' => 64],
            'entity_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'entity_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'summary' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);

        $this->forge->addKey(['admin_id', 'created_at']);
        $this->forge->addKey('created_at');
        $this->forge->addKey(['entity_type', 'entity_id']);
        $this->forge->addForeignKey('admin_id', 'admins', 'id', 'RESTRICT', 'RESTRICT');

        $this->createInnoDbTable('admin_activity_logs');
    }

    public function down(): void
    {
        $this->dropTable('admin_activity_logs');
    }
}
