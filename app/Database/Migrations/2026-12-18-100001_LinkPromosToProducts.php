<?php

namespace App\Database\Migrations;

use App\Database\JemberMartMigration;
use RuntimeException;

/** Products live in one catalog; a promo only picks some of them and sets their promo price. */
class LinkPromosToProducts extends JemberMartMigration
{
    public function up(): void
    {
        $this->forge->addColumn('products', [
            'unit' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            // Whole rupiah. NULL means the price is not filled in yet.
            'normal_price' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        ]);
        $this->addTableFields([
            'promo_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'product_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'promo_price' => ['type' => 'INT', 'unsigned' => true],
            'display_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'is_active' => ['type' => 'BOOLEAN', 'default' => 0],
            'record_version' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
        ]);
        $this->forge->addUniqueKey(['promo_id', 'product_id']);
        $this->forge->addKey('product_id');
        $this->forge->addForeignKey('promo_id', 'promos', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'RESTRICT');
        $this->createInnoDbTable('promo_items');

        // Every existing promo product becomes a catalog product, including its photo and normal price.
        $old = $this->db->table('promo_products')->orderBy('id')->get()->getResultArray();
        foreach ($old as $row) {
            $this->db->table('products')->insert([
                'category_id' => $row['category_id'], 'name' => $row['name'], 'slug' => $this->slug($row['name']), 'unit' => $row['unit'],
                'normal_price' => $row['normal_price'], 'image_key' => $row['image_key'], 'is_featured' => 0, 'display_order' => $row['display_order'],
                'is_active' => 1, 'created_at' => $row['created_at'], 'updated_at' => $row['updated_at'],
            ]);
            $this->db->table('promo_items')->insert([
                'promo_id' => $row['promo_id'], 'product_id' => $this->db->insertID(), 'promo_price' => $row['promo_price'],
                'display_order' => $row['display_order'], 'is_active' => $row['is_active'], 'created_at' => $row['created_at'], 'updated_at' => $row['updated_at'],
            ]);
        }
        if ($this->db->table('promo_items')->countAllResults() !== count($old)) {
            throw new RuntimeException('Produk promo gagal dipindahkan. Tabel lama tidak dihapus.');
        }
        $this->dropTable('promo_products');
    }

    /** Restores the old table. The catalog keeps the products that were moved into it. */
    public function down(): void
    {
        require_once __DIR__ . '/2026-12-18-090002_CreatePromoProducts.php';
        (new CreatePromoProducts($this->forge))->up();
        $rows = $this->db->table('promo_items i')->join('products p', 'p.id = i.product_id')->where('p.normal_price >', 0)
            ->select('i.promo_id, p.category_id, p.name, p.unit, p.image_key, p.normal_price, i.promo_price, i.display_order, i.is_active, i.created_at, i.updated_at')
            ->orderBy('i.id')->get()->getResultArray();
        foreach ($rows as $row) {
            $this->db->table('promo_products')->insert($row);
        }
        $this->dropTable('promo_items');
        $this->forge->dropColumn('products', ['unit', 'normal_price']);
    }

    private function slug(string $name): string
    {
        helper(['text', 'url']);
        $base = trim(substr(url_title(convert_accented_characters($name), '-', true), 0, 170), '-') ?: 'produk';
        $slug = $base;
        for ($n = 2; $this->db->table('products')->where('slug', $slug)->countAllResults() > 0; $n++) {
            $slug = $base . '-' . $n;
        }

        return $slug;
    }
}
