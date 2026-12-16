<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateCompanies extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'business_type' => ['type' => 'VARCHAR', 'constraint' => 100],
            'legal_form' => ['type' => 'VARCHAR', 'constraint' => 100],
            'nib' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'npwp' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'address' => ['type' => 'TEXT'],
            'province' => ['type' => 'VARCHAR', 'constraint' => 100],
            'regency' => ['type' => 'VARCHAR', 'constraint' => 100],
            'district' => ['type' => 'VARCHAR', 'constraint' => 100],
            'postal_code' => ['type' => 'CHAR', 'constraint' => 5],
            'contact_name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'contact_title' => ['type' => 'VARCHAR', 'constraint' => 100],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 25],
            'email' => ['type' => 'VARCHAR', 'constraint' => 254],
        ]);

        $this->forge->addKey('name');

        $this->createInnoDbTable('companies');
    }

    public function down(): void
    {
        $this->dropTable('companies');
    }
}
