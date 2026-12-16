<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateContactMessages extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'email' => ['type' => 'VARCHAR', 'constraint' => 254],
            'message' => ['type' => 'TEXT'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'unread'],
            'record_version' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
        ]);
        $this->forge->addKey('status');
        $this->createInnoDbTable('contact_messages');
    }

    public function down(): void
    {
        $this->dropTable('contact_messages');
    }
}
