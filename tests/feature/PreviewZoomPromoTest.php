<?php

use App\Database\Seeds\ContentSeeder;
use App\Models\PublicContentModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class PreviewZoomPromoTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private array $admins = [];
    private int $promo;
    private int $product;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        $now = gmdate('Y-m-d H:i:s');
        foreach (['content_editor', 'reviewer'] as $role) {
            $this->db->table('admins')->insert(['name' => $role, 'email' => $role . '@preview-zoom.test', 'role' => $role,
                'password_hash' => 'unused', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $this->admins[$role] = (int) $this->db->insertID();
        }
        $category = (int) $this->db->table('product_categories')->where('slug', 'makanan')->get()->getRowArray()['id'];
        for ($i = 1; $i <= 6; $i++) {
            $this->db->table('products')->insert(['category_id' => $category, 'name' => 'Produk zoom ' . $i, 'slug' => 'produk-zoom-' . $i,
                'description' => 'Deskripsi produk', 'normal_price' => 20000, 'is_active' => 1, 'is_featured' => $i === 1 ? 1 : 0,
                'display_order' => $i, 'created_at' => $now, 'updated_at' => $now]);
            if ($i === 1) $this->product = (int) $this->db->insertID();
        }
        $this->db->table('promos')->insert(['title' => 'Promo terjadwal', 'slug' => 'promo-terjadwal', 'description' => 'Belum dipublikasikan',
            'banner_key' => 'missing.png', 'starts_at' => '2030-01-01 00:00:00', 'ends_at' => '2030-01-03 00:00:00', 'is_active' => 0,
            'created_at' => $now, 'updated_at' => $now]);
        $this->promo = (int) $this->db->insertID();
        $this->db->table('promo_items')->insert(['promo_id' => $this->promo, 'product_id' => $this->product, 'promo_price' => 15000, 'is_active' => 1,
            'created_at' => $now, 'updated_at' => $now]);
    }

    private function auth(string $role = 'content_editor'): self
    {
        return $this->withSession([csrf_token() => csrf_hash(), 'jembermart_admin_auth' => [
            'id' => $this->admins[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600,
        ]]);
    }

    public function testHeroAndSectionListAlsoDefaultToThePopulatedFrontendCategory(): void
    {
        foreach (['admin/homepage', 'admin/homepage/bagian'] as $path) {
            $html = $this->auth()->get($path)->getBody();
            $doc = new DOMDocument(); @$doc->loadHTML($html);
            $xpath = new DOMXPath($doc);
            $this->assertStringContainsString('kategori=makanan', $xpath->query('//*[@data-home-preview]//iframe')->item(0)->getAttribute('src'));
            $this->assertTrue($xpath->query('//*[@data-preview-follow-frontend]')->item(0)->hasAttribute('checked'));
            foreach (['data-preview-zoom-in', 'data-preview-zoom-out', 'data-preview-zoom-fit', 'data-preview-fullscreen'] as $control) {
                $this->assertStringContainsString($control, $html);
            }
        }
    }

    public function testPromoListsAndEditorExposeTheirActualPagePreviews(): void
    {
        foreach (['admin/promo', 'admin/promo/produk', 'admin/promo/banner-carousel'] as $path) {
            $response = $this->auth()->get($path); $response->assertStatus(200);
            $doc = new DOMDocument(); @$doc->loadHTML($response->getBody());
            $this->assertStringEndsWith('/admin/preview/promo', (new DOMXPath($doc))->query('//*[@data-home-preview]//iframe')->item(0)->getAttribute('src'));
        }
        $response = $this->auth()->get('admin/preview/promo'); $response->assertStatus(200);
        $this->assertSame('SAMEORIGIN', $response->response()->getHeaderLine('X-Frame-Options'));
        $html = $this->auth()->get('admin/promo/edit/' . $this->promo)->getBody();
        $doc = new DOMDocument(); @$doc->loadHTML($html);
        $this->assertStringEndsWith('/admin/preview/promo/' . $this->promo, (new DOMXPath($doc))->query('//*[@data-home-preview]//iframe')->item(0)->getAttribute('src'));
        $this->assertStringContainsString('data-promo-latest-preview', $html);
    }

    public function testScheduledPromoPreviewIsPrivateAndDraftingDoesNotPublishIt(): void
    {
        $path = 'admin/preview/promo/' . $this->promo;
        $before = $this->db->table('promos')->where('id', $this->promo)->get()->getRowArray();
        $this->auth('reviewer')->get($path)->assertStatus(403);
        $this->auth('reviewer')->post($path, [csrf_token() => csrf_hash()])->assertStatus(403);
        $response = $this->auth()->get($path); $response->assertStatus(200);
        $this->assertSame('SAMEORIGIN', $response->response()->getHeaderLine('X-Frame-Options'));
        $this->assertStringContainsString('private, no-store', $response->response()->getHeaderLine('Cache-Control'));
        $this->assertStringContainsString('Produk zoom 1', $response->getBody());
        $fields = ['title' => 'Promo <b>Draf</b>', 'description' => 'Deskripsi draf', 'slug' => 'promo-terjadwal',
            'starts_at' => '2030-01-01T08:00', 'ends_at' => '2030-01-03T08:00', 'input_timezone' => 'WIB',
            'display_order' => '0', 'preview_image' => '1', csrf_token() => csrf_hash()];
        $response = $this->auth()->post($path, $fields); $response->assertStatus(200);
        $html = json_decode($response->getJSON(), true)['html'];
        $this->assertStringContainsString('Promo &lt;b&gt;Draf&lt;/b&gt;', $html);
        $this->assertStringContainsString('data-draft-image', $html);
        $this->assertStringNotContainsString('<b>Draf</b>', $html);
        $fields['starts_at'] = '';
        $fields[csrf_token()] = csrf_hash();
        $this->auth()->post($path, $fields)->assertStatus(200);
        $this->assertSame($before, $this->db->table('promos')->where('id', $this->promo)->get()->getRowArray());
        $this->assertNull((new PublicContentModel($this->db))->promo('promo-terjadwal'));
    }
}
