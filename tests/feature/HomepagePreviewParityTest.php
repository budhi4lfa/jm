<?php

use App\Database\Seeds\ContentSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class HomepagePreviewParityTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private int $admin;
    private int $category;
    private int $product;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('admins')->insert(['name' => 'Editor preview', 'email' => 'preview-parity@example.test', 'role' => 'content_editor',
            'password_hash' => 'unused', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $this->admin = (int) $this->db->insertID();
        $this->category = (int) $this->db->table('product_categories')->where('slug', 'makanan')->get()->getRowArray()['id'];
        for ($i = 0; $i < 11; $i++) {
            $this->db->table('products')->insert(['category_id' => $this->category, 'name' => 'Produk kategori ' . $i, 'slug' => 'produk-kategori-' . $i,
                'description' => 'Deskripsi produk ' . $i, 'normal_price' => 20000, 'unit' => '1 pak', 'is_active' => 1, 'is_featured' => 0,
                'display_order' => $i, 'created_at' => $now, 'updated_at' => $now]);
            if ($i === 0) $this->product = (int) $this->db->insertID();
        }
        $other = $this->db->table('product_categories')->where('slug', 'minuman')->get()->getRowArray();
        $this->db->table('products')->insert(['category_id' => $other['id'], 'name' => 'Produk kategori lain', 'slug' => 'produk-kategori-lain',
            'description' => 'Minuman', 'normal_price' => 10000, 'is_active' => 1, 'is_featured' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $this->db->table('promos')->insert(['title' => 'Promo kategori', 'slug' => 'promo-kategori', 'description' => 'Promo uji', 'banner_key' => 'missing.png',
            'starts_at' => gmdate('Y-m-d H:i:s', time() - 3600), 'ends_at' => gmdate('Y-m-d H:i:s', time() + 86400),
            'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $promo = (int) $this->db->insertID();
        $this->db->table('promo_items')->insert(['promo_id' => $promo, 'product_id' => $this->product, 'promo_price' => 15000,
            'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
    }

    private function auth(): self
    {
        return $this->withSession([csrf_token() => csrf_hash(), 'jembermart_admin_auth' => [
            'id' => $this->admin, 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600,
        ]]);
    }

    private function section(string $html): string
    {
        $doc = new DOMDocument();
        @$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
        foreach ((new DOMXPath($doc))->query('//*[@data-preview-edit]') as $node) $node->removeAttribute('data-preview-edit');
        foreach ((new DOMXPath($doc))->query('//*[@data-section-title]') as $node) $node->removeAttribute('data-section-title');
        return $doc->saveHTML($doc->getElementById('produk'));
    }

    private function draft(array $fields): string
    {
        $response = $this->auth()->post('admin/homepage/preview', $fields + [csrf_token() => csrf_hash()]);
        $response->assertStatus(200);
        return json_decode($response->getJSON(), true)['html'];
    }

    public function testProductPreviewDefaultsToAPopulatedCategoryWithoutManualSelection(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('product_categories')->insert(['name' => 'Kategori kosong', 'slug' => 'kategori-kosong', 'display_order' => 0,
            'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        foreach (['admin/homepage/latar-produk', 'admin/homepage/produk', 'admin/homepage/kategori'] as $path) {
            $html = $this->auth()->get($path)->getBody();
            $doc = new DOMDocument();
            @$doc->loadHTML($html);
            $xpath = new DOMXPath($doc);
            $frame = $xpath->query('//*[@data-home-preview]//iframe')->item(0);
            $this->assertStringContainsString('kategori=makanan', $frame->getAttribute('src'), $path);
            $this->assertSame('makanan', $xpath->query('//select[@id="preview-category"]/option[@selected]')->item(0)->getAttribute('value'));
            $this->assertTrue($xpath->query('//*[@data-preview-follow-frontend]')->item(0)->hasAttribute('checked'));
        }
        $preview = $this->auth()->get('admin/homepage/preview', ['kategori' => 'makanan'])->getBody();
        $this->assertSame(11, substr_count($this->section($preview), 'class="promo-product"'));
    }

    public function testProductEditorUsesTheProductsOwnCategoryByDefault(): void
    {
        $other = $this->db->table('products')->where('slug', 'produk-kategori-lain')->get()->getRowArray();
        $html = $this->auth()->get('admin/homepage/produk/edit/' . $other['id'])->getBody();
        $doc = new DOMDocument();
        @$doc->loadHTML($html);
        $frame = (new DOMXPath($doc))->query('//*[@data-home-preview]//iframe')->item(0);
        $this->assertStringContainsString('kategori=minuman', $frame->getAttribute('src'));
    }

    public function testExplicitHomepagePreviewStillUsesTheActualFeaturedProducts(): void
    {
        $html = $this->auth()->get('admin/homepage/latar-produk', ['preview_category' => ''])->getBody();
        $doc = new DOMDocument();
        @$doc->loadHTML($html);
        $xpath = new DOMXPath($doc);
        $this->assertStringNotContainsString('kategori=', $xpath->query('//*[@data-home-preview]//iframe')->item(0)->getAttribute('src'));
        $this->assertFalse($xpath->query('//*[@data-preview-follow-frontend]')->item(0)->hasAttribute('checked'));
    }

    public function testSavedCategoryPreviewUsesExactlyThePublicProductMarkup(): void
    {
        $public = $this->get('/', ['kategori' => 'makanan'])->getBody();
        $preview = $this->auth()->get('admin/homepage/preview', ['kategori' => 'makanan'])->getBody();
        $this->assertSame($this->section($public), $this->section($preview));
        $this->assertSame(11, substr_count($this->section($preview), 'class="promo-product"'));
        $this->assertStringContainsString('Sedang Promo', $preview);
        $this->assertStringContainsString('Rp15.000', $preview);
        $this->assertStringNotContainsString('Produk kategori lain', $this->section($preview));
    }

    public function testBackgroundDraftKeepsCategoryProductsAndDoesNotSave(): void
    {
        $before = $this->db->table('homepage_product_backgrounds')->where('id', 1)->get()->getRowArray();
        $html = $this->draft(['preview_resource' => 'latar-produk', 'preview_id' => '1', 'preview_category' => 'makanan',
            'background_mode' => 'color', 'background_color' => '#fff0cc']);
        $section = $this->section($html);
        $this->assertStringContainsString('data-products-background="color"', $section);
        $this->assertStringContainsString('--products-background:#fff0cc', $section);
        $this->assertSame(11, substr_count($section, 'class="promo-product"'));
        $this->assertStringContainsString('>Makanan</h2>', $section);
        $this->assertSame($before, $this->db->table('homepage_product_backgrounds')->where('id', 1)->get()->getRowArray());
    }

    public function testNonFeaturedProductDraftAppearsInItsCategoryWithItsPreviewPhoto(): void
    {
        $before = $this->db->table('products')->where('id', $this->product)->get()->getRowArray();
        $html = $this->draft(['preview_resource' => 'produk', 'preview_id' => (string) $this->product, 'preview_category' => 'makanan',
            'category_id' => (string) $this->category, 'name' => 'Produk draf kategori', 'slug' => $before['slug'], 'description' => 'Deskripsi draf',
            'normal_price' => '25000', 'unit' => '2 pak', 'display_order' => '0', 'is_active' => '1', 'is_featured' => '0', 'preview_image' => '1']);
        $section = $this->section($html);
        foreach (['Produk draf kategori', 'Deskripsi draf', 'data-draft-image', 'Rp25.000', 'Rp15.000'] as $text) $this->assertStringContainsString($text, $section);
        $this->assertSame(11, substr_count($section, 'class="promo-product"'));
        $this->assertSame($before, $this->db->table('products')->where('id', $this->product)->get()->getRowArray());
    }

    public function testCategoryRenameRetainsItsProductsInTheDraft(): void
    {
        $before = $this->db->table('product_categories')->where('id', $this->category)->get()->getRowArray();
        $html = $this->draft(['preview_resource' => 'kategori', 'preview_id' => (string) $this->category, 'preview_category' => 'makanan',
            'name' => 'Makanan Draf', 'slug' => 'makanan-draf', 'description' => '', 'display_order' => '0', 'is_active' => '1']);
        $section = $this->section($html);
        $this->assertStringContainsString('>Makanan Draf</h2>', $section);
        $this->assertSame(11, substr_count($section, 'class="promo-product"'));
        $this->assertStringNotContainsString('Produk kategori lain', $section);
        $this->assertSame($before, $this->db->table('product_categories')->where('id', $this->category)->get()->getRowArray());
    }

    public function testSavingBackgroundRetainsThePreviewCategory(): void
    {
        $row = $this->db->table('homepage_product_backgrounds')->where('id', 1)->get()->getRowArray();
        $response = $this->auth()->post('admin/homepage/latar-produk?preview_category=makanan', [
            'background_mode' => 'color', 'background_color' => '#fff0cc', 'record_version' => (string) $row['record_version'], csrf_token() => csrf_hash(),
        ]);
        $response->assertRedirectTo(site_url('admin/homepage/latar-produk') . '?preview_category=makanan');
        $html = $this->get('/', ['kategori' => 'makanan'])->getBody();
        $this->assertStringContainsString('--products-background:#fff0cc', $this->section($html));
    }
}
