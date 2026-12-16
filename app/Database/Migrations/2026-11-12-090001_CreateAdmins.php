<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateAdmins extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'email' => ['type' => 'VARCHAR', 'constraint' => 254],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'role' => ['type' => 'VARCHAR', 'constraint' => 24],
            'is_active' => ['type' => 'BOOLEAN', 'default' => 1],
            'session_version' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
        ]);

        $this->forge->addUniqueKey('email');
        $this->forge->addKey(['role', 'is_active']);

        $this->createInnoDbTable('admins');
    }

    public function down(): void
    {
        $this->dropTable('admins');
    }
}
