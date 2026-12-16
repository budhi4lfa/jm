<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateCompanyProfiles extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'profile_key' => ['type' => 'VARCHAR', 'constraint' => 32],
            'display_name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'description' => ['type' => 'TEXT', 'null' => true],
            'history' => ['type' => 'TEXT', 'null' => true],
            'vision' => ['type' => 'TEXT', 'null' => true],
            'mission' => ['type' => 'TEXT', 'null' => true],
            'values_text' => ['type' => 'TEXT', 'null' => true],
            'address' => ['type' => 'TEXT', 'null' => true],
            'contact_phone' => ['type' => 'VARCHAR', 'constraint' => 25, 'null' => true],
            'contact_email' => ['type' => 'VARCHAR', 'constraint' => 254, 'null' => true],
            'latitude' => ['type' => 'DECIMAL', 'constraint' => '9,6', 'null' => true],
            'longitude' => ['type' => 'DECIMAL', 'constraint' => '9,6', 'null' => true],
            'logo_key' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'about_image_key' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);

        $this->forge->addUniqueKey('profile_key');

        $this->createInnoDbTable('company_profiles');
    }

    public function down(): void
    {
        $this->dropTable('company_profiles');
    }
}
