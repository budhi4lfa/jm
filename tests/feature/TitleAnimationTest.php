<?php

use App\Database\Seeds\ContentSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\TitleAnimation;

final class TitleAnimationTest extends CIUnitTestCase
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
        $now = gmdate('Y-m-d H:i:s');
        foreach (['super_admin', 'content_editor', 'reviewer'] as $role) {
            $this->db->table('admins')->insert(['name' => $role, 'email' => $role . '@title.test', 'role' => $role, 'password_hash' => password_hash('Test123!password', PASSWORD_DEFAULT, ['cost' => 4]), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $this->admins[$role] = (int) $this->db->insertID();
        }
    }

    private function login(string $role): self
    {
        return $this->withSession([csrf_token() => csrf_hash(), 'jembermart_admin_auth' => ['id' => $this->admins[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600]]);
    }

    private function send(string $role, mixed $animation, string $version): \CodeIgniter\Test\TestResponse
    {
        return $this->login($role)->post('admin/animasi-judul', ['animation' => $animation, 'record_version' => $version, csrf_token() => csrf_hash()]);
    }

    private function saved(): array
    {
        return $this->db->table('homepage_contents')->where('section_key', TitleAnimation::SECTION)->get()->getResultArray();
    }

    public function testAdminChoosesAnAnimationPerPage(): void
    {
        $choice = ['home' => 'typewriter', 'promos' => 'none', 'about' => 'blur', 'services' => 'words'];
        $this->assertStringContainsString('data-title-animation="fade-marker"', $this->get('/')->getBody());
        $this->send('reviewer', $choice, '0')->assertStatus(403);
        $this->login('reviewer')->get('admin/animasi-judul')->assertStatus(403);
        $this->send('content_editor', $choice, '0')->assertStatus(303);
        $this->send('super_admin', $choice, '0')->assertStatus(422);
        foreach (['/' => 'typewriter', 'promo' => 'none', 'tentang' => 'blur', 'layanan' => 'words'] as $path => $effect) {
            $this->assertStringContainsString('title-reveal" data-title-animation="' . $effect . '"', $this->get($path)->getBody());
        }
        $this->send('super_admin', array_replace($choice, ['home' => 'reveal']), '1')->assertStatus(303);
        $this->assertCount(1, $this->saved());
        $this->assertSame('2', (string) $this->saved()[0]['record_version']);
        $this->assertSame(2, $this->db->table('admin_activity_logs')->where('summary', 'Animasi judul halaman disimpan.')->countAllResults());
        $page = $this->login('content_editor')->get('admin/animasi-judul');
        $page->assertStatus(200);
        $this->assertMatchesRegularExpression('/<option value="reveal"[^>]* selected>/', $page->getBody());
    }

    public function testInvalidChoicesAndSettingsRowStayContained(): void
    {
        foreach ([['home' => 'evil"', 'promos' => 'none', 'about' => 'blur', 'services' => 'words'], ['home' => 'blur'], 'blur', ['home' => ['x']]] as $invalid) {
            $this->send('content_editor', $invalid, '0')->assertStatus(422);
        }
        $this->assertSame([], $this->saved());
        $this->send('content_editor', array_fill_keys(array_keys(TitleAnimation::PAGES), 'fade-up'), '0')->assertStatus(303);
        $this->login('content_editor')->get('admin/homepage/bagian')->assertDontSee('Animasi judul halaman');
        $this->assertNull(model(\App\Models\AdminContentModel::class)->record('homepage', (int) $this->saved()[0]['id']));
        $this->assertSame('fade-marker', TitleAnimation::resolve('{"home":"x"')['home']);
    }

    public function testAnimatedTitlesKeepTheirTextAndAreEscaped(): void
    {
        foreach (array_keys(TitleAnimation::EFFECTS) as $effect) {
            $html = jm_animated_title('h1', 'Promo <b> & Anda', $effect, '', 'judul');
            $this->assertSame('Promo <b> & Anda', html_entity_decode(strip_tags($html)));
            $this->assertStringNotContainsString('<b>', $html);
        }
        $this->assertStringContainsString('aria-label=', jm_animated_title('h1', 'Jember Mart', 'typewriter'));
    }
}
