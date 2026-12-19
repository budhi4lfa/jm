<?php

use App\Database\Seeds\ContentSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class PreviewGuideTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private array $admins = [];

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        foreach (['super_admin', 'content_editor', 'reviewer'] as $role) {
            $this->db->table('admins')->insert(['name' => $role, 'email' => $role . '@preview.test', 'role' => $role,
                'password_hash' => 'unused', 'is_active' => 1, 'created_at' => gmdate('Y-m-d H:i:s'), 'updated_at' => gmdate('Y-m-d H:i:s')]);
            $this->admins[$role] = (int) $this->db->insertID();
        }
    }

    private function auth(string $role = 'content_editor'): self
    {
        return $this->withSession([csrf_token() => csrf_hash(), 'jembermart_admin_auth' => [
            'id' => $this->admins[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600,
        ]]);
    }

    private function targets(string $html): array
    {
        $doc = new DOMDocument();
        @$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
        $targets = [];
        foreach ((new DOMXPath($doc))->query('//*[@data-preview-edit]') as $node) {
            $targets[] = json_decode($node->getAttribute('data-preview-edit'), true, flags: JSON_THROW_ON_ERROR);
        }
        return $targets;
    }

    public function testPublicPagesDoNotContainAdminEditingLinksEvenAfterPreviewRendering(): void
    {
        foreach (['/', 'tentang', 'layanan', 'promo'] as $public) {
            $this->auth()->get('admin/homepage/preview')->assertStatus(200);
            $html = $this->withSession([])->get($public)->getBody();
            $this->assertSame([], $this->targets($html), $public);
            $this->assertStringNotContainsString('preview-guide.js', $html);
        }
        $this->auth('reviewer')->get('admin/homepage/preview')->assertStatus(403);
        $this->auth('reviewer')->get('admin/preview/tentang')->assertStatus(403);
    }

    public function testSavedPreviewsPointToTheCorrectRecordAndFieldWithoutSaving(): void
    {
        $before = $this->db->table('homepage_contents')->orderBy('id')->get()->getResultArray();
        $html = $this->auth()->get('admin/homepage/preview')->getBody();
        $hero = array_values(array_filter($this->targets($html), static fn (array $target): bool => $target['resource'] === 'homepage' && $target['field'] === 'title'))[0];
        $row = $this->db->table('homepage_contents')->where('section_key', 'hero')->get()->getRowArray();
        $this->assertSame((int) $row['id'], $hero['id']);
        $this->assertStringContainsString('/admin/homepage/edit/' . $row['id'] . '#edit-field=title', $hero['url']);
        $this->assertSame('Beranda → Banner utama', $hero['location']);
        foreach (['admin/homepage', 'admin/homepage/kategori', 'admin/homepage/produk', 'admin/homepage/latar-produk', 'admin/tentang', 'admin/layanan', 'admin/promo/tambah', 'admin/promo/banner-carousel/tambah', 'admin/animasi-judul'] as $path) {
            $page = $this->auth()->get($path);
            $page->assertStatus(200);
            $this->assertStringContainsString('data-preview-edit-info', $page->getBody(), $path);
        }
        $this->assertSame($before, $this->db->table('homepage_contents')->orderBy('id')->get()->getResultArray());
    }

    public function testUnsavedDraftHasItsOwnIdentityAndEscapedDescriptions(): void
    {
        $before = $this->db->table('product_categories')->countAllResults();
        $response = $this->auth()->post('admin/homepage/preview', ['preview_resource' => 'kategori', 'preview_id' => '0',
            'name' => 'Kategori "<script>uji</script>"', 'slug' => 'kategori-draf-petunjuk', 'description' => 'Draf',
            'display_order' => '0', 'is_active' => '1', csrf_token() => csrf_hash()]);
        $response->assertStatus(200);
        $html = json_decode($response->getJSON(), true)['html'];
        $targets = array_values(array_filter($this->targets($html), static fn (array $target): bool => $target['resource'] === 'kategori' && $target['id'] === 0));
        $this->assertNotEmpty($targets);
        $this->assertSame('name', $targets[0]['field']);
        $this->assertStringContainsString('Kategori "<script>uji</script>"', $targets[0]['location']);
        $this->assertStringNotContainsString('<script>uji</script>', $html);
        $this->assertSame($before, $this->db->table('product_categories')->countAllResults());
    }

    public function testBannerPreviewUsesItsActualPageAndPreservesTheSavedRecord(): void
    {
        foreach (['services_hero' => 'services-hero', 'promo_hero' => 'promo-page-hero'] as $section => $class) {
            $row = $this->db->table('homepage_contents')->where('section_key', $section)->get()->getRowArray();
            $response = $this->auth()->post('admin/homepage/preview', ['preview_resource' => 'homepage', 'preview_id' => (string) ($row['id'] ?? 0),
                'section_key' => $section, 'item_key' => 'main', 'title' => 'Banner draf petunjuk', 'body' => 'Deskripsi draf',
                'cta_label' => '', 'cta_url' => '', 'display_order' => '0', 'is_active' => '1', csrf_token() => csrf_hash()]);
            $response->assertStatus(200);
            $html = json_decode($response->getJSON(), true)['html'];
            $this->assertTrue(str_contains($html, $class), $section . ' page');
            $this->assertTrue(str_contains(html_entity_decode(strip_tags($html)), 'Banner draf petunjuk'), $section . ' draft title');
            $targets = array_filter($this->targets($html), static fn (array $target): bool => $target['resource'] === 'homepage' && $target['field'] === 'title');
            $this->assertNotEmpty($targets);
            $this->assertSame($row, $this->db->table('homepage_contents')->where('section_key', $section)->get()->getRowArray());
        }
    }
}
