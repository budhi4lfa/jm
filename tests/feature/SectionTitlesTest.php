<?php

use App\Database\Seeds\ContentSeeder;
use App\Services\AdminContent;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/** Judul bagian, tombol kedua banner, dan editor di panel samping. */
final class SectionTitlesTest extends CIUnitTestCase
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
        foreach (['content_editor', 'reviewer'] as $role) {
            $this->db->table('admins')->insert(['name' => $role, 'email' => $role . '@titles.test', 'role' => $role,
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

    public function testDefaultsShowUntilTitlesAreSaved(): void
    {
        $html = $this->get('/')->getBody();
        $this->assertStringContainsString('Kategori Produk</h2>', $html);
        $this->assertStringContainsString('Promo Terbaru</h2>', $html);
        $this->assertStringNotContainsString('data-section-title', $html);
    }

    public function testEditorSavesTitlesThatAppearEscapedOnPublicPages(): void
    {
        $this->auth('reviewer')->get('admin/homepage/judul-bagian')->assertStatus(403);
        $form = $this->auth()->get('admin/homepage/judul-bagian');
        $form->assertStatus(200);
        $this->assertSame('SAMEORIGIN', $form->response()->getHeaderLine('X-Frame-Options'));
        $this->assertStringContainsString('name="home_categories"', $form->getBody());

        $this->auth()->post('admin/homepage/judul-bagian', [csrf_token() => csrf_hash(), 'record_version' => '0',
            'home_categories' => 'Belanja <b>Kategori</b>', 'promo_active' => '  Promo   Pilihan ', 'home_strengths' => 'Keunggulan Kami'])->assertRedirect();
        $row = $this->db->table('homepage_contents')->where('section_key', 'section_titles')->get()->getRowArray();
        // Default text is not stored, so it keeps following the built-in text.
        $this->assertSame(['home_categories' => 'Belanja <b>Kategori</b>', 'promo_active' => 'Promo Pilihan'], json_decode($row['body'], true));
        $this->assertSame(1, $this->db->table('admin_activity_logs')->where('entity_type', 'homepage_contents')->where('entity_id', $row['id'])->countAllResults());

        $this->assertStringContainsString('Belanja &lt;b&gt;Kategori&lt;/b&gt;</h2>', $this->get('/')->getBody());
        $this->assertStringContainsString('Promo Pilihan</h2>', $this->get('promo')->getBody());

        // A stale form is refused instead of overwriting newer titles.
        $this->auth()->post('admin/homepage/judul-bagian', [csrf_token() => csrf_hash(), 'record_version' => '0', 'home_categories' => 'Lama'])->assertStatus(422);
        $this->auth()->post('admin/homepage/judul-bagian', [csrf_token() => csrf_hash(), 'record_version' => '1', 'home_categories' => str_repeat('a', 121)])->assertStatus(422);

        // The titles row has its own tab, so the generic "Bagian halaman" list cannot show, edit, or delete it.
        $this->assertStringNotContainsString('Judul bagian halaman', $this->auth()->get('admin/homepage/bagian')->getBody());
        $this->assertNull(model(\App\Models\AdminContentModel::class)->record('homepage', (int) $row['id']));
        $this->assertSame([], model(\App\Models\AdminContentModel::class)->records('homepage', [(int) $row['id']]));
    }

    public function testPreviewMarksTitlesAsEditable(): void
    {
        $html = $this->auth()->get('admin/homepage/preview')->getBody();
        $this->assertStringContainsString('data-section-title="home_categories"', $html);
        $this->assertStringContainsString('judul-bagian#edit-field=home_categories', html_entity_decode($html));
        $html = $this->auth()->get('admin/preview/layanan')->getBody();
        $this->assertStringContainsString('data-section-title="services_list"', $html);
    }

    public function testSecondBannerButtonIsValidatedAndShown(): void
    {
        $service = new AdminContent($this->db);
        $base = ['section_key' => 'hero', 'item_key' => 'main', 'title' => 'Hero', 'display_order' => '0', 'is_active' => '1'];
        [, $errors] = $service->validate('homepage', $base + ['cta2_label' => 'Gabung', 'cta2_url' => 'https://luar.test'], null);
        $this->assertArrayHasKey('cta2_url', $errors);
        [, $errors] = $service->validate('homepage', $base + ['cta2_label' => 'Gabung', 'cta2_url' => ''], null);
        $this->assertArrayHasKey('cta2_url', $errors);
        [$data, $errors] = $service->validate('homepage', ['section_key' => 'strength', 'item_key' => 'cepat', 'title' => 'Cepat',
            'display_order' => '0', 'is_active' => '1', 'cta2_label' => 'Abaikan', 'cta2_url' => '/promo'], null);
        $this->assertArrayNotHasKey('cta2_url', $errors);
        $this->assertSame('', $data['cta2_label']);

        $this->assertStringContainsString('/pengajuan-vendor">Ajukan Produk', $this->get('/')->getBody());
        $this->db->table('homepage_contents')->where('section_key', 'hero')->update(['cta2_label' => 'Lihat <Promo>', 'cta2_url' => '/promo']);
        $html = $this->get('/')->getBody();
        $this->assertStringContainsString('/promo">Lihat &lt;Promo&gt;', $html);
        $this->assertStringContainsString('name="cta2_label"', $this->auth()->get('admin/homepage')->getBody());
    }

    public function testAboutPreviewShowsAMapStandInBecauseScriptsAreBlocked(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('company_branches')->insert(['name' => 'Cabang Peta', 'address' => 'Jl. Uji 1, Jember', 'latitude' => '-8.17', 'longitude' => '113.70',
            'display_order' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $public = $this->get('tentang')->getBody();
        $this->assertStringContainsString('google.com/maps?', $public);
        $this->assertStringNotContainsString('map-preview-placeholder', $public);
        $preview = $this->auth()->get('admin/preview/tentang')->getBody();
        $this->assertStringContainsString('class="map-preview-placeholder"', $preview);
        $this->assertStringNotContainsString('google.com/maps?', $preview);
    }

    public function testVendorPagesStayUnframeable(): void
    {
        $this->assertSame('DENY', $this->auth('reviewer')->get('admin/pengajuan-vendor')->response()->getHeaderLine('X-Frame-Options'));
    }
}
