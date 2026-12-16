<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreateCompanyBranches extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'address' => ['type' => 'TEXT'],
            'latitude' => ['type' => 'DECIMAL', 'constraint' => '9,6', 'null' => true],
            'longitude' => ['type' => 'DECIMAL', 'constraint' => '9,6', 'null' => true],
            'contact_phone' => ['type' => 'VARCHAR', 'constraint' => 25, 'null' => true],
            'opening_hours' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'display_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'record_version' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
        ]);
        $this->forge->addKey(['is_active', 'display_order', 'id']);
        $this->createInnoDbTable('company_branches');

        // Copy only the existing main location; do not invent additional branches.
        $profile = $this->db->table('company_profiles')->where('profile_key', 'main')->get()->getRowArray();
        if ($profile === null) {
            return;
        }
        $hasPoint = is_numeric($profile['latitude']) && is_numeric($profile['longitude'])
            && abs((float) $profile['latitude']) <= 90 && abs((float) $profile['longitude']) <= 180;
        if (trim($profile['address'] ?? '') === '' && ! $hasPoint) {
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        if (! $this->db->table('company_branches')->insert([
            'name' => $profile['display_name'], 'address' => $profile['address'] ?? '',
            'latitude' => $hasPoint ? $profile['latitude'] : null, 'longitude' => $hasPoint ? $profile['longitude'] : null,
            'contact_phone' => $profile['contact_phone'] ?: null, 'opening_hours' => null,
            'created_at' => $now, 'updated_at' => $now,
        ])) {
            throw new \RuntimeException('Lokasi perusahaan lama belum dapat disalin.');
        }
    }

    public function down(): void
    {
        $this->dropTable('company_branches');
    }
}
