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

    /** Adds a catalog product and returns its ID. */
    private function catalog(string $name, array $replace = []): string
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('products')->insert($replace + ['name' => $name, 'slug' => 'uji-' . bin2hex(random_bytes(6)), 'category_id' => $this->categories['uji-makanan'], 'unit' => '1 liter',
            'normal_price' => 20000, 'image_key' => 'uji.png', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);

        return (string) $this->db->insertID();
    }

    private function fields(string $product, array $replace = []): array
    {
        return array_replace(['promo_id' => $this->promo, 'product_id' => $product, 'promo_price' => 'Rp 14.900', 'display_order' => '1', 'is_active' => '1', 'record_version' => '1'], $replace);
    }

    private function addItem(string $product, array $replace = []): int
    {
        $service = new AdminContent($this->db);
        [$data, $errors] = $service->validate('produk-promo', $this->fields($product, $replace), null);
        $this->assertSame([], $errors);

        return $service->save('produk-promo', $data, null, 1, $this->admins['content_editor']);
    }

    /** The products part of the homepage. */
    private function home(string $query): string
    {
        return explode('id="promo-terbaru"', explode('id="produk"', $this->withSession([])->get($query)->getBody(), 2)[1], 2)[0];
    }

    private function send(string $role, string $path, array $fields): TestResponse
    {
        return $this->auth($role)->post($path, $fields + [csrf_token() => csrf_hash()]);
    }

    private function auth(string $role): self
    {
        return $this->withSession([csrf_token() => csrf_hash(), 'jembermart_admin_auth' => ['id' => $this->admins[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600]]);
    }

    private function item(): ?array
    {
        return $this->db->table('promo_items')->orderBy('id', 'DESC')->get()->getRowArray();
    }

    public function testCrudPermissionsStaleFormsAndActivity(): void
    {
        $product = $this->catalog('Produk Uji');
        $this->auth('reviewer')->get(self::PATH)->assertStatus(403);
        $this->send('reviewer', self::PATH . '/tambah', $this->fields($product))->assertStatus(403);
        $this->send('content_editor', self::PATH . '/tambah', $this->fields($product))->assertStatus(303);
        $row = $this->item();
        $this->assertSame([14900, $this->promo, $product], [(int) $row['promo_price'], (string) $row['promo_id'], (string) $row['product_id']]);
        $edit = $this->auth('content_editor')->get(self::PATH . '/edit/' . $row['id'])->getBody();
        foreach (['value="14.900"', 'value="' . $this->promo . '" selected', 'value="' . $product . '" data-price="20000" selected'] as $text) {
            $this->assertStringContainsString($text, $edit);
        }
        $list = $this->auth('content_editor')->get(self::PATH . '?q=Produk+Uji')->getBody();
        $this->assertStringContainsString('Hemat 25%', $list);
        $this->assertStringContainsString('Produk Uji', $list);
        $this->assertStringNotContainsString('Hemat 25%', $this->auth('content_editor')->get(self::PATH . '?q=tidak-ada')->getBody());
        $this->send('super_admin', self::PATH . '/edit/' . $row['id'], $this->fields($product, ['promo_price' => '15000']))->assertStatus(303);
        $this->send('content_editor', self::PATH . '/edit/' . $row['id'], $this->fields($product))->assertStatus(422); // stale version
        $this->send('reviewer', self::PATH . '/hapus/' . $row['id'], ['record_version' => '2'])->assertStatus(403);
        $this->assertStringContainsString('Produk Uji', $this->auth('content_editor')->get(self::PATH . '/hapus/' . $row['id'])->getBody());
        $this->send('content_editor', self::PATH . '/hapus/' . $row['id'], ['record_version' => '2'])->assertStatus(303);
        $this->assertNull($this->item());
        $this->assertSame(1, $this->db->table('products')->where('id', $product)->countAllResults());
        $this->assertSame(3, $this->db->table('admin_activity_logs')->where('entity_type', 'promo_items')->countAllResults());
        $this->expectException(\CodeIgniter\Security\Exceptions\SecurityException::class);
        $this->auth('super_admin')->post(self::PATH . '/tambah', $this->fields($product));
    }

    public function testPricesMustBeValidAndPromoPriceLower(): void
    {
        $service = new AdminContent($this->db);
        $product = $this->catalog('Produk Uji');
        $unpriced = $this->catalog('Tanpa Harga', ['normal_price' => null]);
        foreach (['promo_price' => ['', '0', '20000', '20.001', '<b>1</b>'], 'product_id' => ['', '99999', 'x', $unpriced], 'promo_id' => ['', '99999', 'x']] as $field => $values) {
            foreach ($values as $value) {
                [, $errors] = $service->validate('produk-promo', $this->fields($product, [$field => $value]), null);
                $this->assertArrayHasKey($field, $errors, $field . '=' . $value);
            }
        }
        $this->send('content_editor', self::PATH . '/tambah', $this->fields($product, ['promo_price' => '25.000']))->assertStatus(422);
        $this->assertNull($this->item());
        foreach ([[20000, 14900, 25], [3000, 2000, 33], [10000, 9999, 0], [10000, 10000, 0], [0, 0, 0]] as [$normal, $promo, $percent]) {
            $this->assertSame($percent, jm_saving_percent($normal, $promo));
        }
        foreach ([[76000, 15, 64600], [12500, 15, 10600], [500, 10, 450], [5000, 30, 3500]] as [$normal, $percent, $price]) {
            $this->assertSame($price, jm_discounted_price($normal, $percent));
        }

        // The normal price is optional in the catalog, but stays above the promo price while a promo uses it.
        $fields = ['name' => 'Produk Uji', 'category_id' => $this->categories['uji-makanan'], 'display_order' => '0'];
        $old = fn (): array => $this->db->table('products')->where('id', $product)->get()->getRowArray();
        foreach (['0', '-5', '12,5', '12.50', '1e5', '9999999999', 'gratis'] as $value) {
            $this->assertArrayHasKey('normal_price', $service->validate('produk', $fields + ['normal_price' => $value], $old())[1], $value);
        }
        [$data, $errors] = $service->validate('produk', $fields + ['normal_price' => '', 'unit' => ''], $old());
        $this->assertSame([[], null, null], [$errors, $data['normal_price'], $data['unit']]);
        $this->addItem($product);
        foreach (['', '14.900'] as $value) {
            $this->assertStringContainsString('Promo induk', $service->validate('produk', $fields + ['normal_price' => $value], $old())[1]['normal_price']);
        }
        $this->assertSame([], $service->validate('produk', $fields + ['normal_price' => '15.000'], $old())[1]);
        $this->assertArrayHasKey('product_id', $service->validate('produk-promo', $this->fields($product), null)[1]); // already in this promo
    }

    public function testProductListShowsAndFiltersByCategory(): void
    {
        $this->catalog('Barang Pertama');
        $second = $this->categories['uji-minuman'];
        $this->catalog('Barang Kedua', ['category_id' => $second]);
        $list = fn (string $query): string => html_entity_decode((string) $this->auth('content_editor')->get('admin/homepage/produk' . $query)->response()->getBody());

        $all = $list('');
        $this->assertStringContainsString('<th>Kategori</th>', $all);
        $this->assertStringContainsString('<td>Uji Minuman</td>', $all);
        $filtered = $list('?category=' . $second);
        $this->assertStringContainsString('Barang Kedua', $filtered);
        $this->assertStringNotContainsString('Barang Pertama', $filtered);
        $this->assertStringContainsString('<option value="' . $second . '" selected>', $filtered);
        // The filter is kept while items are deleted, and an unknown category is ignored.
        $this->assertStringContainsString('hapus?category=' . $second, $filtered);
        $this->assertStringContainsString('Barang Pertama', $list('?category=999999'));
        $this->assertStringNotContainsString('name="category"', (string) $this->auth('content_editor')->get('admin/promo?category=' . $second)->response()->getBody());
    }

    public function testSeveralProductsArePickedForAPromoAtOnce(): void
    {
        $path = 'admin/promo/barang/' . $this->promo;
        $this->db->table('promos')->where('id', $this->promo)->update(['description' => 'Diskon 30% akhir pekan']);
        $ids = [$this->catalog('Beras <b>', ['normal_price' => 76000]), $this->catalog('Telur')];
        $unpriced = $this->catalog('Tanpa Harga', ['normal_price' => null]);
        $this->catalog('Barang Nonaktif', ['is_active' => 0]);
        $this->auth('reviewer')->get($path)->assertStatus(403);
        $this->send('reviewer', $path, ['products' => $ids, 'discount' => '30'])->assertStatus(403);
        $page = $this->auth('content_editor')->get($path)->getBody();
        foreach (['Beras &lt;b&gt;', 'Rp76.000', 'id="discount" name="discount" min="1" max="99" step="1" value="30"', 'value="' . $unpriced . '" disabled', 'Harga normal belum diisi'] as $text) {
            $this->assertStringContainsString($text, $page);
        }
        $this->assertStringNotContainsString('Barang Nonaktif', $page);
        $this->assertStringContainsString($path . '"', $this->auth('content_editor')->get('admin/promo')->getBody());
        // One invalid product or discount keeps the whole choice out of the promo.
        foreach ([[], ['products' => $ids], ['products' => $ids, 'discount' => '0'], ['products' => $ids, 'discount' => '100'], ['products' => 'x', 'discount' => '30'],
            ['products' => [...$ids, $unpriced], 'discount' => '30'], ['products' => [...$ids, '99999'], 'discount' => '30']] as $input) {
            $this->send('content_editor', $path, $input)->assertStatus(422);
        }
        $this->assertNull($this->item());
        $this->send('content_editor', $path, ['products' => $ids, 'discount' => '30'])->assertStatus(303);
        $this->assertSame([53200, 14000], array_map('intval', array_column($this->db->table('promo_items')->orderBy('id')->get()->getResultArray(), 'promo_price')));
        $this->assertSame(2, $this->db->table('admin_activity_logs')->where('entity_type', 'promo_items')->countAllResults());
        $this->assertStringContainsString('Sudah di promo ini, Rp53.200', $this->auth('content_editor')->get($path)->getBody());
        $this->send('content_editor', $path, ['products' => [$ids[0]], 'discount' => '10'])->assertStatus(422);
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->auth('content_editor')->get('admin/promo/barang/' . $this->promo . '0000');
    }

    public function testProductsAppearOnlyOnTheDetailOfTheirActivePromo(): void
    {
        $others = ['lewat' => $this->promo('lewat', '2020-01-01 00:00:00', '2020-02-01 00:00:00'), 'nanti' => $this->promo('nanti', '2098-01-01 00:00:00'), 'mati' => $this->promo('mati', active: 0), 'kosong' => $this->promo('kosong')];
        $this->assertStringNotContainsString('id="barang-promo"', $this->get('promo/induk')->getBody());
        $this->addItem($this->catalog('Kedua <b>', ['category_id' => $this->categories['uji-minuman']]), ['display_order' => '2']);
        $this->addItem($this->catalog('Pertama', ['image_key' => 'pertama.png']));
        $this->addItem($this->catalog('Dikeluarkan'), ['is_active' => '0']);
        $this->addItem($this->catalog('Nonaktif', ['is_active' => 0, 'image_key' => 'nonaktif.png']));
        foreach (['lewat', 'nanti', 'mati'] as $name) {
            $this->addItem($this->catalog(ucfirst($name)), ['promo_id' => $others[$name]]);
        }
        $public = new PublicContentModel($this->db);
        $this->assertSame(['Pertama', 'Kedua <b>'], array_column($public->promoProducts((int) $this->promo), 'name'));
        $this->assertTrue($public->hasPublishedMedia('produk', 'pertama.png'));
        $this->assertFalse($public->hasPublishedMedia('produk', 'nonaktif.png'));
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

    public function testProductsStayInTheirCategoryAfterThePromo(): void
    {
        $product = $this->catalog('Keripik <b>');
        $this->addItem($product);
        $this->catalog('Produk Biasa', ['normal_price' => null, 'description' => 'Uraian <i>biasa</i>']);
        $this->catalog('Jus Uji', ['category_id' => $this->categories['uji-minuman']]);
        $food = $this->home('/?kategori=uji-makanan');
        foreach (['Sedang Promo', 'Keripik &lt;b&gt;', 'Rp20.000</del>', 'Rp14.900</strong>', 'promo/induk"', 'Produk Lainnya'] as $text) {
            $this->assertStringContainsString($text, $food);
        }
        $this->assertTrue(strpos($food, 'Keripik') < strpos($food, 'Produk Lainnya') && strpos($food, 'Produk Lainnya') < strpos($food, 'Produk Biasa'));
        $this->assertSame(1, substr_count($food, 'Keripik'));
        // Products outside a promo use the same card.
        $this->assertSame([2, 0], [substr_count($food, '<article class="promo-product"'), substr_count($food, 'product-card')]);
        $this->assertStringContainsString('Uraian &lt;i&gt;biasa&lt;/i&gt;', $food);
        $this->assertStringNotContainsString('Jus Uji', $food);
        $this->assertStringContainsString('Belum ada produk aktif', $this->home('/?kategori=uji-kosong'));
        $this->assertStringNotContainsString('promo-product-link', $this->get('promo/induk')->getBody());

        // In two promos at once, the lowest price is shown.
        $this->addItem($product, ['promo_id' => $this->promo('murah'), 'promo_price' => '10000']);
        $food = $this->home('/?kategori=uji-makanan');
        $this->assertStringContainsString('Rp10.000</strong>', $food);
        $this->assertSame(1, substr_count($food, 'Keripik'));

        $this->db->table('promos')->update(['ends_at' => '2020-02-01 00:00:00'], '1 = 1');
        $food = $this->home('/?kategori=uji-makanan');
        foreach (['Keripik &lt;b&gt;', 'Rp20.000</strong>'] as $text) {
            $this->assertStringContainsString($text, $food);
        }
        foreach (['Sedang Promo', 'Produk Lainnya', 'Rp14.900', 'Rp10.000', '<del>'] as $text) {
            $this->assertStringNotContainsString($text, $food);
        }
    }

    public function testDeletingAPromoKeepsItsProducts(): void
    {
        $product = $this->catalog('Tetap Ada');
        $this->addItem($product);
        $this->send('super_admin', 'admin/homepage/produk/hapus/' . $product, ['record_version' => '1'])->assertStatus(303);
        $this->assertStringContainsString('Produk masih terdaftar di 1 promo', $_SESSION['admin_error']);
        $this->send('super_admin', 'admin/promo/hapus/' . $this->promo, ['record_version' => '1'])->assertStatus(303);
        $this->assertSame([0, 0, 1], [$this->db->table('promos')->countAllResults(), $this->db->table('promo_items')->countAllResults(), $this->db->table('products')->where('id', $product)->countAllResults()]);
        $this->send('super_admin', 'admin/homepage/produk/hapus/' . $product, ['record_version' => '1'])->assertStatus(303);
        $this->assertSame(0, $this->db->table('products')->where('id', $product)->countAllResults());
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

    public function testMigrationMovesPromoProductsIntoTheCatalog(): void
    {
        $this->addItem($this->catalog('Sudah Ada', ['slug' => 'beras-putih']));
        $migration = new \App\Database\Migrations\LinkPromosToProducts(\Config\Database::forge('tests'));
        $promos = $this->db->table('promos')->get()->getResultArray();
        $migration->down();
        $this->db->resetDataCache();
        $this->assertFalse($this->db->fieldExists('normal_price', 'products'));
        $this->assertSame('Sudah Ada', $this->db->table('promo_products')->get()->getRowArray()['name']);
        $this->db->table('promo_products')->truncate();
        $now = gmdate('Y-m-d H:i:s');
        foreach ([['Beras Putih', 1], ['Beras Putih', 0]] as $order => [$name, $active]) {
            $this->db->table('promo_products')->insert(['promo_id' => $this->promo, 'category_id' => $this->categories['uji-makanan'], 'name' => $name, 'unit' => '5 kg', 'image_key' => 'beras.png',
                'normal_price' => 76000, 'promo_price' => 64600 - $order, 'display_order' => $order + 1, 'is_active' => $active, 'created_at' => $now, 'updated_at' => $now]);
        }
        $before = $this->db->table('products')->orderBy('id')->get()->getResultArray();
        $migration->up();
        $this->db->resetDataCache();
        $this->assertFalse($this->db->tableExists('promo_products'));
        $this->assertEquals($promos, $this->db->table('promos')->get()->getResultArray());
        $products = $this->db->table('products')->orderBy('id')->get()->getResultArray();
        $this->assertCount(count($before) + 2, $products);
        foreach ($before as $index => $row) {
            $this->assertEquals($row + ['unit' => null, 'normal_price' => null], $products[$index]);
        }
        $moved = array_slice($products, -2);
        $this->assertSame(['beras-putih-2', 'beras-putih-3'], array_column($moved, 'slug'));
        $this->assertEquals(['5 kg', 76000, 'beras.png', 1, 0], [$moved[0]['unit'], $moved[0]['normal_price'], $moved[0]['image_key'], $moved[0]['is_active'], $moved[0]['is_featured']]);
        $items = $this->db->table('promo_items')->orderBy('id')->get()->getResultArray();
        $this->assertEquals([[$moved[0]['id'], 64600, 1], [$moved[1]['id'], 64599, 0]], array_map(static fn (array $row): array => [$row['product_id'], $row['promo_price'], $row['is_active']], $items));
    }
}
