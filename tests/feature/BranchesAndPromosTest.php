<?php

use App\Database\Migrations\CreateCompanyBranches;
use App\Database\Seeds\ContentSeeder;
use App\Models\PublicContentModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class BranchesAndPromosTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private array $roles = [];

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        $now = gmdate('Y-m-d H:i:s');
        foreach (['super_admin', 'content_editor', 'reviewer'] as $role) {
            $this->db->table('admins')->insert(['name' => $role, 'email' => $role . '@example.test', 'role' => $role, 'password_hash' => password_hash('TestPassword!123', PASSWORD_DEFAULT, ['cost' => 4]), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $this->roles[$role] = (int) $this->db->insertID();
        }
    }

    private function auth(string $role): self
    {
        return $this->withSession(['jembermart_admin_auth' => ['id' => $this->roles[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600], csrf_token() => csrf_hash()]);
    }

    private function submit(string $role, string $path, array $data): \CodeIgniter\Test\TestResponse
    {
        return $this->auth($role)->post($path, $data + [csrf_token() => csrf_hash()]);
    }

    public function testBranchCrudOrderMapAndAuthorization(): void
    {
        $path = 'admin/tentang/cabang';
        $alpha = ['name' => 'Cabang Uji A', 'address' => 'Alamat sintetis A', 'map_coordinates' => '2.168684, 117.454069', 'display_order' => '2', 'is_active' => '1', 'contact_phone' => '081234567890', 'opening_hours' => '08.00–21.00 WITA'];
        $this->submit('content_editor', $path . '/tambah', $alpha)->assertStatus(303);
        $alphaId = (int) $this->db->table('company_branches')->where('name', $alpha['name'])->get()->getRowArray()['id'];
        $beta = array_replace($alpha, ['name' => 'Cabang Uji B', 'address' => 'Alamat sintetis B', 'map_coordinates' => '-8.172357, 113.700302', 'display_order' => '1']);
        $this->submit('super_admin', $path . '/tambah', $beta)->assertStatus(303);
        $betaId = (int) $this->db->table('company_branches')->where('name', $beta['name'])->get()->getRowArray()['id'];
        $public = new PublicContentModel($this->db);
        $this->assertSame(['Cabang Uji B', 'Cabang Uji A'], array_column($public->branches(), 'name'));
        $body = $this->get('tentang')->getBody();
        $this->assertStringContainsString('q=-8.172357%2C113.700302', $body);
        $this->assertStringContainsString('query=-8.172357%2C113.700302', $body);
        $this->assertStringContainsString('q=2.168684%2C117.454069', $body);
        $this->assertStringContainsString('08.00', $body);
        foreach (['tambah', 'edit/' . $alphaId, 'hapus/' . $alphaId] as $route) {
            $this->auth('reviewer')->get($path . '/' . $route)->assertStatus(403);
            $this->submit('reviewer', $path . '/' . $route, $alpha + ['record_version' => '1'])->assertStatus(403);
        }
        $this->submit('content_editor', $path . '/edit/' . $betaId, array_replace($beta, ['is_active' => '0', 'record_version' => '1']))->assertStatus(303);
        $this->assertSame(['Cabang Uji A'], array_column($public->branches(), 'name'));
        $edited = array_replace($alpha, ['name' => 'Cabang Uji A Diperbarui', 'record_version' => '1']);
        $this->submit('content_editor', $path . '/edit/' . $alphaId, $edited)->assertStatus(303);
        $this->submit('content_editor', $path . '/edit/' . $alphaId, $edited)->assertStatus(422);
        $this->submit('content_editor', $path . '/hapus/' . $alphaId, ['record_version' => '2'])->assertStatus(303);
        $this->submit('super_admin', $path . '/hapus/' . $betaId, ['record_version' => '2'])->assertStatus(303);
        $this->assertSame([], $public->branches());
        $this->get('tentang')->assertSee('Lokasi cabang sedang dilengkapi.');
    }

    public function testInvalidCoordinatesAndMissingAddressCannotPublish(): void
    {
        foreach (['91, 117', '-8, 181', 'https://maps.app.goo.gl/example', 'salah'] as $point) {
            $result = $this->submit('content_editor', 'admin/tentang/cabang/tambah', ['name' => 'Cabang invalid', 'address' => 'Alamat uji', 'map_coordinates' => $point, 'display_order' => '0', 'is_active' => '1']);
            $result->assertStatus(422);
            $result->assertSee('Tempel dua angka lokasi');
            preg_match('/name="map_coordinates"[^>]*value="([^"]*)"/', $result->getBody(), $retained);
            $this->assertSame($point, html_entity_decode($retained[1] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        $this->submit('content_editor', 'admin/tentang/cabang/tambah', ['name' => 'Tanpa alamat', 'address' => '', 'display_order' => '0'])->assertStatus(422);
        $this->assertSame(0, $this->db->table('company_branches')->countAllResults());
    }

    public function testMigrationCopiesExistingLocationWithoutChangingProfile(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('company_profiles')->where('profile_key', 'main')->update(['address' => 'Alamat awal uji', 'latitude' => '-8.172357', 'longitude' => '113.700302', 'contact_phone' => '081234567890', 'updated_at' => $now]);
        $profile = $this->db->table('company_profiles')->where('profile_key', 'main')->get()->getRowArray();
        $migration = new CreateCompanyBranches(\Config\Database::forge('tests'));
        $migration->down();
        $migration->up();
        $branch = $this->db->table('company_branches')->get()->getRowArray();
        $this->assertSame(1, $this->db->table('company_branches')->countAllResults());
        $this->assertSame($profile['address'], $branch['address']);
        $this->assertSame((float) $profile['latitude'], (float) $branch['latitude']);
        $this->assertSame($profile, $this->db->table('company_profiles')->where('id', $profile['id'])->get()->getRowArray());
    }

    public function testHomepageShowsFourLatestCurrentPromosThenTheVendorCallout(): void
    {
        $now = time();
        for ($i = 0; $i < 6; $i++) {
            $this->db->table('promos')->insert(['title' => 'Promo Uji ' . $i, 'slug' => 'promo-uji-' . $i, 'description' => 'Deskripsi promo uji', 'banner_key' => 'missing.png', 'starts_at' => gmdate('Y-m-d H:i:s', $now - 86400 * ($i + 1)), 'ends_at' => gmdate('Y-m-d H:i:s', $now + 86400), 'is_active' => 1, 'created_at' => gmdate('Y-m-d H:i:s'), 'updated_at' => gmdate('Y-m-d H:i:s')]);
        }
        foreach (['future' => [86400, 172800, 1], 'expired' => [-172800, -86400, 1], 'inactive' => [-60, 86400, 0]] as $key => [$start, $end, $active]) {
            $this->db->table('promos')->insert(['title' => $key, 'slug' => $key, 'description' => $key, 'banner_key' => 'missing.png', 'starts_at' => gmdate('Y-m-d H:i:s', $now + $start), 'ends_at' => gmdate('Y-m-d H:i:s', $now + $end), 'is_active' => $active, 'created_at' => gmdate('Y-m-d H:i:s'), 'updated_at' => gmdate('Y-m-d H:i:s')]);
        }
        $this->assertSame(['Promo Uji 0', 'Promo Uji 1', 'Promo Uji 2', 'Promo Uji 3'], array_column((new PublicContentModel($this->db))->homepage()['promos'], 'title'));
        $body = $this->get('/')->getBody();
        // The active vendor invitation sits below Promo Terbaru, and disappears when it is switched off.
        $this->assertGreaterThan(strpos($body, 'id="promo-terbaru"'), strpos($body, 'class="vendor-callout"'));
        $this->db->table('homepage_contents')->where('section_key', 'vendor_cta')->update(['is_active' => 0]);
        $this->assertStringNotContainsString('vendor-callout', $this->get('/')->getBody());
        preg_match('/<section[^>]*id="promo-terbaru"[^>]*>(.*?)<\/section>/s', $body, $section);
        $this->assertSame(4, substr_count($section[1], 'class="latest-promo-banner'));
        $this->assertStringNotContainsString('<img', $section[1]);
        $this->assertStringContainsString('Lihat Semua Promo', $section[1]);
        $this->assertStringNotContainsString('Promo Uji 4', $section[1]);
        $this->get('promo/promo-uji-0')->assertStatus(200);
        $this->db->table('promos')->update(['is_active' => 0]);
        $this->get('/')->assertSee('Belum ada promo yang sedang berlangsung.');
    }

    public function testPromoPageListsEachPromoOnceWithDaysLeft(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $end = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->modify('+2 days')->setTime(23, 59)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $this->db->table('promos')->insert(['title' => 'Promo Sisa Hari', 'slug' => 'sisa-hari', 'description' => 'Uji', 'banner_key' => 'missing.png', 'starts_at' => '2020-01-01 00:00:00', 'ends_at' => $end, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $body = $this->get('promo')->getBody();
        $this->assertStringNotContainsString('promo-highlight', $body);
        $this->assertSame(1, substr_count($body, '>Promo Sisa Hari<'));
        $this->assertStringContainsString('Berakhir 2 hari lagi', $body);
        // 17:30 UTC is already the next day in WIB.
        $clock = new DateTimeImmutable('2026-12-18 17:30:00', new DateTimeZone('UTC'));
        foreach (['2026-12-19 16:59:00' => ['Berakhir hari ini', true], '2026-12-20 16:59:00' => ['Berakhir besok', true], '2026-12-22 16:59:00' => ['Berakhir 3 hari lagi', true], '2026-12-31 16:59:00' => ['Berakhir 12 hari lagi', false]] as $endsAt => [$label, $urgent]) {
            $this->assertSame(compact('label', 'urgent'), jm_promo_remaining($endsAt, $clock));
        }
    }

    public function testExploreAlwaysLinksToThePromoList(): void
    {
        $page = $this->get('promo');
        $page->assertStatus(200);
        $this->assertStringContainsString('href="#promo-aktif">Jelajahi', $page->getBody());
        $this->assertStringContainsString('id="promo-aktif"', $page->getBody());
    }
}
