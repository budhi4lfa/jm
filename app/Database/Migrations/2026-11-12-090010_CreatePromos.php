<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreatePromos extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'title' => ['type' => 'VARCHAR', 'constraint' => 180],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 180],
            'description' => ['type' => 'TEXT'],
            'banner_key' => ['type' => 'VARCHAR', 'constraint' => 255],
            'starts_at' => ['type' => 'DATETIME'],
            'ends_at' => ['type' => 'DATETIME'],
            'is_active' => ['type' => 'BOOLEAN', 'default' => 0],
        ]);

        $this->forge->addUniqueKey('slug');
        $this->forge->addKey(['is_active', 'starts_at', 'ends_at']);

        $this->createInnoDbTable('promos');
    }

    public function down(): void
    {
        $this->dropTable('promos');
    }
}
