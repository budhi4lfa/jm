<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddVendorArchiveAndAccessVersion extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('vendor_applications', [
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
            'access_version' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('vendor_applications', ['deleted_at', 'access_version']);
    }
}
