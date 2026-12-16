<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAboutHeroBackground extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('company_profiles', [
            'hero_background_mode' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true, 'default' => 'auto'],
            'hero_gradient_start' => ['type' => 'VARCHAR', 'constraint' => 7, 'null' => true],
            'hero_gradient_end' => ['type' => 'VARCHAR', 'constraint' => 7, 'null' => true],
            'hero_gradient_angle' => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true, 'default' => 125],
            'hero_background_key' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('company_profiles', ['hero_background_mode', 'hero_gradient_start', 'hero_gradient_end', 'hero_gradient_angle', 'hero_background_key']);
    }
}
