<?php

use App\Database\Seeds\ContentSeeder;
use App\Models\PublicContentModel;
use App\Services\AdminContent;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;

final class PromoProductsTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private const PATH = 'admin/promo/produk';
    private array $admins = [];
    private array $categories = [];
    private string $promo;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        $now = gmdate('Y-m-d H:i:s');
        foreach (['super_admin', 'content_editor', 'reviewer'] as $role) {
            $this->db->table('admins')->insert(['name' => $role, 'email' => $role . '@produk.test', 'role' => $role, 'password_hash' => password_hash('Test123!password', PASSWORD_DEFAULT, ['cost' => 4]), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $this->admins[$role] = (int) $this->db->insertID();
        }
        foreach (['uji-makanan', 'uji-minuman', 'uji-kosong'] as $order => $slug) {
            $this->db->table('product_categories')->insert(['name' => ucwords(str_replace('-', ' ', $slug)), 'slug' => $slug, 'display_order' => 900 + $order, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $this->categories[$slug] = (string) $this->db->insertID();
        }
        $this->promo = $this->promo('induk');
    }

    private function promo(string $slug, string $start = '2020-01-01 00:00:00', string $end = '2099-01-01 00:00:00', int $active = 1): string
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('promos')->insert(['title' => 'Promo ' . $slug, 'slug' => $slug, 'description' => 'Uji', 'banner_key' => 'x.png', 'starts_at' => $start, 'ends_at' => $end, 'is_active' => $active, 'created_at' => $now, 'updated_at' => $now]);

        return (string) $this->db->insertID();
    }

    private function fields(array $replace = []): array
    {
        return array_replace(['promo_id' => $this->promo, 'name' => 'Produk Uji', 'category_id' => $this->categories['uji-makanan'], 'unit' => '1 liter', 'normal_price' => '20.000', 'promo_price' => 'Rp 14.900',
            'display_order' => '1', 'is_active' => '1', 'record_version' => '1'], $replace);
    }

    private function send(string $role, string $path, array $fields): TestResponse
    {
        return $this->auth($role)->post($path, $fields + [csrf_token() => csrf_hash()]);
    }

    private function auth(string $role): self
    {
        return $this->withSession([csrf_token() => csrf_hash(), 'jembermart_admin_auth' => ['id' => $this->admins[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600]]);
    }

    private function product(): ?array
    {
        return $this->db->table('promo_products')->orderBy('id', 'DESC')->get()->getRowArray();
    }

    public function testCrudPermissionsStaleFormsAndActivity(): void
    {
        $this->auth('reviewer')->get(self::PATH)->assertStatus(403);
        $this->send('reviewer', self::PATH . '/tambah', $this->fields())->assertStatus(403);
        $this->send('content_editor', self::PATH . '/tambah', $this->fields())->assertStatus(303);
        $row = $this->product();
        $this->assertSame([20000, 14900, $this->promo], [(int) $row['normal_price'], (int) $row['promo_price'], (string) $row['promo_id']]);
        $edit = $this->auth('content_editor')->get(self::PATH . '/edit/' . $row['id'])->getBody();
        $this->assertStringContainsString('value="20.000"', $edit);
        $this->assertStringContainsString('value="' . $this->promo . '" selected', $edit);
        $this->assertStringContainsString('value="' . $this->promo . '" selected', $this->auth('content_editor')->get(self::PATH . '/tambah?promo=' . $this->promo)->getBody());
        $this->assertStringContainsString('Hemat 25%', $this->auth('content_editor')->get(self::PATH)->getBody());
        $this->send('super_admin', self::PATH . '/edit/' . $row['id'], $this->fields(['promo_price' => '15000', 'unit' => '']))->assertStatus(303);
        $this->assertNull($this->product()['unit']);
        $this->send('content_editor', self::PATH . '/edit/' . $row['id'], $this->fields())->assertStatus(422); // stale version
        $this->send('reviewer', self::PATH . '/hapus/' . $row['id'], ['record_version' => '2'])->assertStatus(403);
        $this->send('content_editor', self::PATH . '/hapus/' . $row['id'], ['record_version' => '2'])->assertStatus(303);
        $this->assertNull($this->product());
        $this->assertSame(3, $this->db->table('admin_activity_logs')->where('entity_type', 'promo_products')->countAllResults());
        $this->expectException(\CodeIgniter\Security\Exceptions\SecurityException::class);
        $this->auth('super_admin')->post(self::PATH . '/tambah', $this->fields());
    }

    public function testPricesMustBeValidAndPromoPriceLower(): void
    {
        $service = new AdminContent($this->db);
        foreach ([
            'normal_price' => ['', '0', '-5', '12,5', '12.50', '1e5', '9999999999', 'gratis'],
            'promo_price' => ['', '0', '20000', '20.001', '<b>1</b>'],
            'category_id' => ['', '99999'],
            'promo_id' => ['', '99999', 'x'],
        ] as $field => $values) {
            foreach ($values as $value) {
                [, $errors] = $service->validate('produk-promo', $this->fields([$field => $value]), null);
                $this->assertArrayHasKey($field, $errors, $field . '=' . $value);
            }
        }
        $this->send('content_editor', self::PATH . '/tambah', $this->fields(['promo_price' => '25.000']))->assertStatus(422);
        $this->assertNull($this->product());
        foreach ([[20000, 14900, 25], [3000, 2000, 33], [10000, 9999, 0], [10000, 10000, 0], [0, 0, 0]] as [$normal, $promo, $percent]) {
            $this->assertSame($percent, jm_saving_percent($normal, $promo));
        }
    }

    public function testProductsAppearOnlyOnTheDetailOfTheirActivePromo(): void
    {
        $service = new AdminContent($this->db);
        $others = ['lewat' => $this->promo('lewat', '2020-01-01 00:00:00', '2020-02-01 00:00:00'), 'nanti' => $this->promo('nanti', '2098-01-01 00:00:00'), 'mati' => $this->promo('mati', active: 0), 'kosong' => $this->promo('kosong')];
        $this->assertStringNotContainsString('id="barang-promo"', $this->get('promo/induk')->getBody());
        foreach ([['name' => 'Kedua <b>', 'display_order' => '2', 'category_id' => $this->categories['uji-minuman']], ['name' => 'Pertama'], ['name' => 'Nonaktif', 'is_active' => '0'],
            ['name' => 'Lewat', 'promo_id' => $others['lewat']], ['name' => 'Nanti', 'promo_id' => $others['nanti']], ['name' => 'Mati', 'promo_id' => $others['mati']]] as $row) {
            [$data, $errors] = $service->validate('produk-promo', $this->fields($row), null);
            $this->assertSame([], $errors);
            $service->save('produk-promo', $data + ['image_key' => strtolower(preg_replace('/\W/', '', $row['name'])) . '.png'], null, 1, $this->admins['content_editor']);
        }
        $public = new PublicContentModel($this->db);
        $this->assertSame(['Pertama', 'Kedua <b>'], array_column($public->promoProducts((int) $this->promo), 'name'));
        $this->assertTrue($public->hasPublishedMedia('promo-produk', 'pertama.png'));
        foreach (['nonaktif.png', 'lewat.png', 'nanti.png', 'mati.png'] as $key) {
            $this->assertFalse($public->hasPublishedMedia('promo-produk', $key));
        }
        $section = explode('id="barang-promo"', $this->get('promo/induk')->getBody(), 2)[1];
        foreach (['Kedua &lt;b&gt;', 'Rp20.000</del>', 'Rp14.900</strong>', 'Hemat 25%', 'data-filter="uji-makanan"', 'data-category="uji-minuman"'] as $text) {
            $this->assertStringContainsString($text, $section);
        }
        $this->assertStringNotContainsString('data-filter="uji-kosong"', $section);
        $this->assertStringNotContainsString('id="barang-promo"', $this->get('promo/kosong')->getBody());
        // The promo list shows the number of products and finds the promo through their categories.
        $list = $this->get('promo')->getBody();
        $this->assertSame(1, substr_count($list, '</i> 2 barang promo'));
        $this->assertStringContainsString('active-promo-card" data-category="uji-makanan uji-minuman"', $list);
        $this->assertStringNotContainsString('Pertama', $list);
    }

    public function testCategoryOnHomeShowsItsRunningPromoProducts(): void
    {
        $service = new AdminContent($this->db);
        $ended = $this->promo('lewat', '2020-01-01 00:00:00', '2020-02-01 00:00:00');
        foreach ([['name' => 'Keripik <b>'], ['name' => 'Barang Lewat', 'promo_id' => $ended], ['name' => 'Barang Nonaktif', 'is_active' => '0'], ['name' => 'Jus Uji', 'category_id' => $this->categories['uji-minuman']]] as $row) {
            [$data] = $service->validate('produk-promo', $this->fields($row), null);
            $service->save('produk-promo', $data + ['image_key' => 'uji.png'], null, 1, $this->admins['content_editor']);
        }
        $home = fn (string $query): string => explode('id="promo-terbaru"', explode('id="produk"', $this->withSession([])->get($query)->getBody(), 2)[1], 2)[0];
        $food = $home('/?kategori=uji-makanan');
        foreach (['Sedang Promo', 'Keripik &lt;b&gt;', 'Rp20.000</del>', 'Rp14.900</strong>', 'promo/induk"'] as $text) {
            $this->assertStringContainsString($text, $food);
        }
        foreach (['Barang Lewat', 'Barang Nonaktif', 'Jus Uji', 'Belum ada produk aktif', 'Produk Lainnya'] as $text) {
            $this->assertStringNotContainsString($text, $food);
        }
        $this->assertStringContainsString('Jus Uji', $home('/?kategori=uji-minuman'));
        $this->assertStringContainsString('Belum ada produk aktif', $home('/?kategori=uji-kosong'));
        $this->assertStringNotContainsString('Sedang Promo', $home('/'));
        $this->assertStringNotContainsString('promo-product-link', $this->get('promo/induk')->getBody());

        // Regular products of the category stay, below the promo products.
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('products')->insert(['name' => 'Produk Biasa', 'slug' => 'produk-biasa', 'category_id' => $this->categories['uji-makanan'], 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $food = $home('/?kategori=uji-makanan');
        $this->assertTrue(strpos($food, 'Keripik') < strpos($food, 'Produk Lainnya') && strpos($food, 'Produk Lainnya') < strpos($food, 'Produk Biasa'));
    }

    public function testPromoWithProductsCannotBeDeleted(): void
    {
        $service = new AdminContent($this->db);
        [$data] = $service->validate('produk-promo', $this->fields(), null);
        $service->save('produk-promo', $data, null, 1, $this->admins['super_admin']);
        $this->send('super_admin', 'admin/promo/hapus/' . $this->promo, ['record_version' => '1'])->assertStatus(303);
        $this->assertStringContainsString('masih berisi 1 produk promo', $_SESSION['admin_error']);
        $this->assertSame(1, $this->db->table('promos')->where('id', $this->promo)->countAllResults());
        $service->delete('produk-promo', (int) $this->product()['id'], 1, $this->admins['super_admin']);
        $service->delete('promo', (int) $this->promo, 1, $this->admins['super_admin']);
        $this->assertSame(0, $this->db->table('promos')->countAllResults());
    }

    public function testPromoCategoryIsOptionalAndDrivesTheFilter(): void
    {
        $service = new AdminContent($this->db);
        $input = ['title' => 'Promo Kategori', 'slug' => '', 'description' => 'Uji', 'starts_at' => '2020-01-01T07:00', 'ends_at' => '2099-01-01T07:00', 'is_active' => '1'];
        [$data, $errors] = $service->validate('promo', $input, null);
        $this->assertSame([], $errors);
        $this->assertNull($data['category_id']);
        $id = $service->save('promo', $data + ['banner_key' => 'x.png'], null, 1, $this->admins['content_editor']);
        $this->assertStringNotContainsString('data-promo-filter', $this->get('promo')->getBody());
        [, $errors] = $service->validate('promo', $input + ['category_id' => '99999'], null);
        $this->assertArrayHasKey('category_id', $errors);
        $this->send('content_editor', 'admin/promo/edit/' . $id, $input + ['category_id' => $this->categories['uji-makanan'], 'record_version' => '1'])->assertStatus(303);
        $body = $this->get('promo')->getBody();
        $this->assertStringContainsString('data-filter="uji-makanan"', $body);
        $this->assertStringContainsString('active-promo-card" data-category="uji-makanan"', $body);
        // A form without the field keeps the saved category.
        [$kept] = $service->validate('promo', $input, $this->db->table('promos')->where('id', $id)->get()->getRowArray());
        $this->assertSame($this->categories['uji-makanan'], $kept['category_id']);
    }

    public function testUsedCategoryCannotBeDeleted(): void
    {
        $service = new AdminContent($this->db);
        [$data] = $service->validate('produk-promo', $this->fields(), null);
        $service->save('produk-promo', $data, null, 1, $this->admins['super_admin']);
        $this->send('super_admin', 'admin/homepage/kategori/hapus/' . $this->categories['uji-makanan'], ['record_version' => '1'])->assertStatus(303);
        $this->assertStringContainsString('masih digunakan produk promo', $_SESSION['admin_error']);
        $this->assertSame(1, $this->db->table('product_categories')->where('id', $this->categories['uji-makanan'])->countAllResults());
    }

    public function testMigrationsKeepExistingPromos(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('promos')->insert(['title' => 'Promo lama', 'slug' => 'promo-lama', 'description' => 'Uji', 'banner_key' => 'x.png', 'starts_at' => $now, 'ends_at' => $now, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $before = $this->db->table('promos')->get()->getResultArray();
        $forge = \Config\Database::forge('tests');
        foreach ([new \App\Database\Migrations\CreatePromoProducts($forge), new \App\Database\Migrations\AddPromoCategory($forge)] as $migration) {
            $migration->down();
            $migration->up();
        }
        $this->assertEquals($before, $this->db->table('promos')->get()->getResultArray());
    }
}
