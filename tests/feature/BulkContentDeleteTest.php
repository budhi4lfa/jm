<?php

use App\Database\Seeds\ContentSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;

final class BulkContentDeleteTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private array $roles = [];
    private string $now;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        $this->now = gmdate('Y-m-d H:i:s');
        foreach (['super_admin', 'content_editor', 'reviewer'] as $role) {
            $this->db->table('admins')->insert(['name' => $role, 'email' => $role . '@bulk.test', 'role' => $role, 'password_hash' => 'unused', 'is_active' => 1, 'created_at' => $this->now, 'updated_at' => $this->now]);
            $this->roles[$role] = (int) $this->db->insertID();
        }
    }

    private function auth(string $role): self
    {
        return $this->withSession([csrf_token() => csrf_hash(), 'jembermart_admin_auth' => ['id' => $this->roles[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600]]);
    }

    private function submit(string $role, string $path, array $data): TestResponse
    {
        return $this->auth($role)->post($path, $data + [csrf_token() => csrf_hash()]);
    }

    private function add(string $table, array $row): int
    {
        $this->db->table($table)->insert($row + ['created_at' => $this->now, 'updated_at' => $this->now]);

        return (int) $this->db->insertID();
    }

    private function remaining(string $table, array $ids): int
    {
        return $this->db->table($table)->whereIn('id', $ids)->countAllResults();
    }

    public function testEveryContentListDeletesTheSelectionAfterConfirmation(): void
    {
        $category = $this->add('product_categories', ['name' => 'Induk', 'slug' => 'induk']);
        $promo = $this->add('promos', ['title' => 'Promo Induk', 'slug' => 'promo-induk', 'description' => 'Uji', 'banner_key' => 'x.png', 'starts_at' => '2026-12-01 00:00:00', 'ends_at' => '2026-12-31 00:00:00']);
        $slug = fn (string $name): string => strtolower(str_replace(' ', '-', $name));
        $lists = [
            'promo' => ['promos', 'admin/promo', fn ($n) => ['title' => $n, 'slug' => $slug($n), 'description' => 'Uji', 'banner_key' => str_repeat('a', 32) . '.png', 'starts_at' => '2026-12-01 00:00:00', 'ends_at' => '2026-12-31 00:00:00']],
            'banner' => ['promo_slides', 'admin/promo/banner-carousel', fn ($n) => ['title' => $n]],
            'produk-promo' => ['promo_items', 'admin/promo/produk', fn ($n) => ['promo_id' => $promo, 'product_id' => $this->add('products', ['name' => $n, 'slug' => 'barang-' . $slug($n), 'category_id' => $category, 'normal_price' => 2000]), 'promo_price' => 1000]],
            'layanan' => ['services', 'admin/layanan', fn ($n) => ['title' => $n, 'slug' => $slug($n), 'description' => 'Uji']],
            'cabang' => ['company_branches', 'admin/tentang/cabang', fn ($n) => ['name' => $n, 'address' => 'Alamat uji']],
            'kategori' => ['product_categories', 'admin/homepage/kategori', fn ($n) => ['name' => $n, 'slug' => $slug($n)]],
            'produk' => ['products', 'admin/homepage/produk', fn ($n) => ['name' => $n, 'slug' => $slug($n), 'category_id' => $category]],
            'homepage' => ['homepage_contents', 'admin/homepage', fn ($n) => ['section_key' => 'strength', 'item_key' => $slug($n), 'title' => $n]],
        ];
        foreach ($lists as $key => [$table, $path, $row]) {
            $list = $path . ($key === 'homepage' ? '/bagian' : '');
            $ids = [$this->add($table, $row('Uji Satu')), $this->add($table, $row('Uji Dua'))];
            $selection = [$ids[0] => '1', $ids[1] => '1'];
            $logs = $this->db->table('admin_activity_logs')->where('action', 'delete')->countAllResults();

            $page = $this->auth('content_editor')->get($list)->getBody();
            $this->assertStringContainsString('name="items[' . $ids[0] . ']"', $page, $key);
            $this->submit('reviewer', $path . '/hapus', ['items' => $selection, 'confirm' => '1'])->assertStatus(403);
            $confirmation = $this->submit('content_editor', $path . '/hapus', ['items' => $selection]);
            $confirmation->assertStatus(200);
            $this->assertStringContainsString('Ya, hapus 2 konten', $confirmation->getBody(), $key);
            // One outdated or missing item keeps the whole selection.
            foreach ([[], ['items' => 'x'], ['items' => [$ids[0] => '1', $ids[1] => '9']], ['items' => $selection + [99999 => '1']]] as $invalid) {
                $this->submit('content_editor', $path . '/hapus', $invalid + ['confirm' => '1'])->assertStatus(303);
            }
            $this->assertSame(2, $this->remaining($table, $ids), $key);

            $this->submit('content_editor', $path . '/hapus', ['items' => $selection, 'confirm' => '1'])->assertRedirectTo(site_url($list));
            $this->assertSame(0, $this->remaining($table, $ids), $key);
            $this->assertSame($logs + 2, $this->db->table('admin_activity_logs')->where('action', 'delete')->countAllResults(), $key);
        }
    }

    public function testUsedCategoryStopsTheWholeSelection(): void
    {
        $used = $this->add('product_categories', ['name' => 'Dipakai', 'slug' => 'dipakai']);
        $free = $this->add('product_categories', ['name' => 'Kosong', 'slug' => 'kosong']);
        $this->add('products', ['name' => 'Produk Uji', 'slug' => 'produk-uji', 'category_id' => $used]);
        $this->submit('super_admin', 'admin/homepage/kategori/hapus', ['items' => [$used => '1', $free => '1'], 'confirm' => '1'])->assertStatus(303);
        $this->assertStringContainsString('"Dipakai": Kategori masih digunakan produk.', $_SESSION['admin_error']);
        $this->assertSame(2, $this->remaining('product_categories', [$used, $free]));
        $this->assertSame(0, $this->db->table('admin_activity_logs')->countAllResults());
    }

    public function testTitleAnimationCannotBeDeletedFromTheHomepageList(): void
    {
        $id = $this->add('homepage_contents', ['section_key' => \Config\TitleAnimation::SECTION, 'item_key' => 'uji', 'title' => 'Animasi']);
        $this->submit('super_admin', 'admin/homepage/hapus', ['items' => [$id => '1'], 'confirm' => '1'])->assertStatus(303);
        $this->assertSame(1, $this->remaining('homepage_contents', [$id]));
    }

    public function testOnlySuperAdminDeletesActivitiesAndTheDeletionIsRecorded(): void
    {
        $add = fn (string $summary): int => $this->add('admin_activity_logs', ['admin_id' => $this->roles['content_editor'], 'action' => 'update', 'entity_type' => 'uji', 'summary' => $summary]);
        [$first, $second, $third] = [$add('Satu'), $add('Dua'), $add('Tiga')];
        $path = 'admin/aktivitas/hapus';
        $both = [$first => '1', $second => '1'];
        foreach (['content_editor', 'reviewer'] as $role) {
            $this->submit($role, $path, ['activities' => $both, 'confirm' => '1'])->assertStatus(403);
        }
        $this->assertStringContainsString('name="activities[' . $first . ']"', $this->auth('super_admin')->get('admin/aktivitas')->getBody());
        $confirmation = $this->submit('super_admin', $path, ['activities' => $both]);
        $confirmation->assertStatus(200);
        $this->assertStringContainsString('Ya, hapus 2 catatan', $confirmation->getBody());
        foreach ([[], ['activities' => 'x'], ['activities' => $both + [99999 => '1']]] as $invalid) {
            $this->submit('super_admin', $path, $invalid + ['confirm' => '1'])->assertStatus(303);
        }
        $this->assertSame(3, $this->db->table('admin_activity_logs')->countAllResults());

        $this->submit('super_admin', $path, ['activities' => $both, 'confirm' => '1'])->assertRedirectTo(url_to('admin.activity'));
        $rows = $this->db->table('admin_activity_logs')->orderBy('id')->get()->getResultArray();
        $this->assertSame(['Tiga', '2 catatan aktivitas dihapus.'], array_column($rows, 'summary'));
        $this->assertSame($this->roles['super_admin'], (int) $rows[1]['admin_id']);

        $this->expectException(\App\Services\AdminAccessDenied::class);
        (new \App\Services\AdminActivityLog($this->db))->delete([$third], $this->roles['content_editor']);
    }

    public function testAccountFormsOpenInAFreshRequest(): void
    {
        foreach (['admin/admin-users/edit/' . $this->roles['reviewer'], 'admin/admin-users/tambah'] as $path) {
            // Data saved by an earlier page in the same process would hide missing view variables.
            \Config\Services::resetSingle('renderer');
            $page = $this->auth('super_admin')->get($path);
            $page->assertStatus(200);
            $this->assertStringContainsString('Simpan akun', $page->getBody());
        }
    }

    public function testAccountAndActivityFilters(): void
    {
        $this->db->table('admins')->where('id', $this->roles['reviewer'])->update(['is_active' => 0]);
        foreach (['role=content_editor' => ['content_editor'], 'active=0' => ['reviewer'], 'role=lainnya' => ['super_admin', 'content_editor', 'reviewer']] as $query => $expected) {
            parse_str($query, $filters);
            $page = $this->auth('super_admin')->get('admin/admin-users', $filters)->getBody();
            foreach (array_keys($this->roles) as $role) {
                $this->assertSame(in_array($role, $expected, true), str_contains($page, '<td>' . $role . '@bulk.test'), $query . ' ' . $role);
            }
        }
        foreach (['Catatan pertama' => '2026-12-01 18:00:00', 'Catatan kedua' => '2026-12-05 03:00:00'] as $summary => $created) { // The first is 2 December in WIB.
            $this->db->table('admin_activity_logs')->insert(['admin_id' => $this->roles['super_admin'], 'action' => 'update', 'entity_type' => 'uji', 'summary' => $summary, 'created_at' => $created, 'updated_at' => $created]);
        }
        foreach (['q=pertama' => [true, false], 'from=2026-12-02&to=2026-12-02' => [true, false], 'from=2026-12-03' => [false, true], 'q=super_admin' => [true, true]] as $query => [$first, $second]) {
            parse_str($query, $filters);
            $page = $this->auth('super_admin')->get('admin/aktivitas', $filters)->getBody();
            $this->assertSame([$first, $second], [str_contains($page, 'Catatan pertama'), str_contains($page, 'Catatan kedua')], $query);
        }
    }
}
