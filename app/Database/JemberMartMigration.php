<?php

namespace App\Database;

use CodeIgniter\Database\Migration;
use RuntimeException;

abstract class JemberMartMigration extends Migration
{
    protected function addTableFields(array $fields): void
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            ...$fields,
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
    }

    protected function createInnoDbTable(string $table): void
    {
        $attributes = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : [];
        if ($this->forge->createTable($table, false, $attributes) === false) {
            throw new RuntimeException("Gagal membuat tabel {$table}.");
        }
    }

    protected function dropTable(string $table): void
    {
        if ($this->forge->dropTable($table, true) === false) {
            throw new RuntimeException("Gagal menghapus tabel {$table}.");
        }
    }
}
