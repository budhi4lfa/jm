<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAdminRecordVersions extends Migration
{
    private const TABLES = ['admins', 'homepage_contents', 'products', 'product_categories', 'promos', 'services', 'company_profiles'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            $this->forge->addColumn($table, ['record_version' => ['type' => 'INT', 'unsigned' => true, 'default' => 1]]);
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            $this->forge->dropColumn($table, 'record_version');
        }
    }
}
