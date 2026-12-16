<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;

class CreatePromoCarousel extends JemberMartMigration
{
    public function up(): void
    {
        $this->addTableFields([
            'title' => ['type' => 'VARCHAR', 'constraint' => 180],
            'description' => ['type' => 'TEXT', 'null' => true],
            'image_key' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'image_alt' => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
            'background_mode' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'auto'],
            'gradient_start' => ['type' => 'VARCHAR', 'constraint' => 7, 'null' => true],
            'gradient_end' => ['type' => 'VARCHAR', 'constraint' => 7, 'null' => true],
            'gradient_angle' => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 125],
            'background_key' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'text_position' => ['type' => 'VARCHAR', 'constraint' => 5, 'default' => 'left'],
            'button_label' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'Jelajahi'],
            'button_target' => ['type' => 'VARCHAR', 'constraint' => 5, 'default' => 'list'],
            'promo_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'display_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'is_active' => ['type' => 'BOOLEAN', 'default' => 1],
            'record_version' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
        ]);
        $this->forge->addKey(['is_active', 'display_order']);
        $this->createInnoDbTable('promo_slides');
        $now = gmdate('Y-m-d H:i:s');
        foreach ($this->db->table('homepage_contents')->where('section_key', 'promo_hero')->orderBy('display_order')->orderBy('id')->get()->getResultArray() as $hero) {
            $this->db->table('promo_slides')->insert([
                'title' => $hero['title'], 'description' => $hero['body'], 'image_key' => $hero['image_key'],
                'image_alt' => $hero['title'], 'display_order' => $hero['display_order'], 'is_active' => $hero['is_active'],
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $this->addTableFields([
            'autoplay' => ['type' => 'BOOLEAN', 'default' => 0],
            'interval_seconds' => ['type' => 'INT', 'unsigned' => true, 'default' => 7],
            'record_version' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
        ]);
        $this->createInnoDbTable('promo_carousel_settings');
        $this->db->table('promo_carousel_settings')->insert(['id' => 1, 'created_at' => $now, 'updated_at' => $now]);
    }

    public function down(): void
    {
        $this->dropTable('promo_carousel_settings');
        $this->dropTable('promo_slides');
    }
}
