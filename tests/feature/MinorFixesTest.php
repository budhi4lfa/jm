<?php

use App\Database\Seeds\ContentSeeder;
use App\Models\VendorApplicationModel;
use App\Services\AdminVendorManagement;
use App\Services\AdminVendorReview;
use App\Services\VendorFiles;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\VendorPortal;

final class MinorFixesTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private int $admin;
    private array $batches = [];

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('admins')->insert(['name' => 'Super', 'email' => 'super@minor.test', 'role' => 'super_admin', 'password_hash' => 'unused', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $this->admin = (int) $this->db->insertID();
    }

    protected function tearDown(): void
    {
        foreach ($this->batches as $batch) {
            (new VendorFiles(config(VendorPortal::class)))->discardArchive($batch);
        }
        parent::tearDown();
    }

    private function login(): self
    {
        return $this->withSession([csrf_token() => csrf_hash(), 'jembermart_admin_auth' => ['id' => $this->admin, 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600]]);
    }

    public function testNewContentStartsActiveButAnUntickedBoxStaysUnticked(): void
    {
        foreach (['layanan', 'promo', 'homepage/kategori', 'homepage/produk', 'tentang/cabang', 'homepage'] as $path) {
            $this->assertMatchesRegularExpression('/name="is_active" value="1" checked/', $this->login()->get('admin/' . $path . '/tambah')->getBody(), $path);
        }
        $this->assertMatchesRegularExpression('/name="is_featured" value="1" checked/', $this->login()->get('admin/homepage/produk/tambah')->getBody());
        $failed = $this->login()->post('admin/layanan/tambah', [csrf_token() => csrf_hash(), 'title' => '', 'record_version' => '1']);
        $failed->assertStatus(422);
        $this->assertDoesNotMatchRegularExpression('/name="is_active" value="1" checked/', $failed->getBody());
    }

    public function testDeletingPromoNamesTheSlidesThatUseIt(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $ids = [];
        foreach (['dipakai', 'bebas'] as $slug) {
            $this->db->table('promos')->insert(['title' => 'Promo ' . $slug, 'slug' => $slug, 'description' => 'Uji', 'banner_key' => 'x.png', 'starts_at' => $now, 'ends_at' => $now, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $ids[$slug] = (int) $this->db->insertID();
        }
        $this->db->table('promo_slides')->insert(['title' => 'Slide <b>utama</b>', 'button_label' => 'Lihat', 'button_target' => 'promo', 'promo_id' => $ids['dipakai'], 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);

        $used = $this->login()->get('admin/promo/hapus/' . $ids['dipakai'])->getBody();
        $this->assertStringContainsString('Masih dipakai 1 slide', $used);
        $this->assertStringContainsString('Slide &lt;b&gt;utama&lt;/b&gt;', $used);
        $this->assertStringNotContainsString('Masih dipakai', $this->login()->get('admin/promo/hapus/' . $ids['bebas'])->getBody());
        $selected = $this->login()->post('admin/promo/hapus', [csrf_token() => csrf_hash(), 'items' => array_fill_keys($ids, '1')]);
        $this->assertStringContainsString('Masih dipakai 1 slide', $selected->getBody());
    }

    public function testInvalidFormIsRecordedAsANormalPage(): void
    {
        $failed = $this->login()->post('admin/layanan/tambah', [csrf_token() => csrf_hash(), 'title' => '', 'record_version' => '1'])->getBody();
        $this->assertStringContainsString('data-form-page=', $failed);
        $this->assertStringNotContainsString('data-form-page=', $this->login()->get('admin/layanan/tambah')->getBody());
        $this->assertStringContainsString('data-form-page=', $this->withSession([csrf_token() => csrf_hash()])->post('cek-status', [csrf_token() => csrf_hash(), 'registration_number' => 'x', 'email' => 'x'])->getBody());
    }

    private function draft(): array
    {
        $files = new VendorFiles(config(VendorPortal::class));
        $id = bin2hex(random_bytes(16));
        $folder = WRITEPATH . 'uploads/staging/' . $id;
        mkdir($folder, 0700, true);
        $file = static function (string $extension, string $mime) use ($folder): array {
            $key = bin2hex(random_bytes(16)) . '.' . $extension;
            file_put_contents($folder . '/' . $key, 'uji');

            return ['key' => $key, 'token' => bin2hex(random_bytes(16)), 'original_name' => 'uji.' . $extension, 'mime_type' => $mime, 'size_bytes' => 3];
        };
        $category = (int) $this->db->table('product_categories')->get()->getRowArray()['id'];
        $photo = $file('png', 'image/png');

        return [
            'id' => $id, 'remove_documents' => [], 'documents' => ['ktp' => $file('pdf', 'application/pdf')],
            'company' => ['name' => 'Usaha Uji', 'business_type' => 'Pangan', 'legal_form' => 'CV', 'nib' => '', 'npwp' => '', 'address' => 'Alamat', 'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates', 'postal_code' => '68131', 'contact_name' => 'Uji', 'contact_title' => 'Pemilik', 'phone' => '081234567890', 'email' => 'vendor@minor.test'],
            'products' => [['id' => 0, 'name' => 'Keripik', 'category_id' => (string) $category, 'description' => 'Uji', 'brand' => '', 'offer_price' => '12.500', 'unit' => 'pak', 'supply_capacity' => '100', 'additional_info' => '', 'photo' => $photo, 'new_photo' => $photo]],
        ];
    }

    private function archived(): array
    {
        return array_map('basename', glob(WRITEPATH . 'uploads/vendor/*', GLOB_ONLYDIR) ?: []);
    }

    public function testFilesStayWhenTheConnectionDropsAfterTheCommit(): void
    {
        $before = $this->archived();
        $service = new class ($this->db) extends AdminVendorManagement {
            public function transaction(callable $operation): mixed
            {
                parent::transaction($operation);
                throw new RuntimeException('Connection lost after commit.');
            }
        };
        $saved = $service->save($this->draft(), null, 1, $this->admin);
        $this->batches = array_values(array_diff($this->archived(), $before));
        $documents = $this->db->table('vendor_documents')->where('application_id', $saved['id'])->get()->getResultArray();
        $this->assertCount(2, $documents);
        foreach ($documents as $document) {
            $this->assertFileExists(WRITEPATH . 'uploads/vendor/' . $document['storage_key']);
        }
    }

    public function testFilesAreRemovedWhenNothingWasSaved(): void
    {
        $before = $this->archived();
        $service = new class ($this->db) extends AdminVendorManagement {
            public function audit(int $admin, string $action, string $entity, int $id, string $summary): void
            {
                throw new RuntimeException('Save failed.');
            }
        };
        try {
            $service->save($this->draft(), null, 1, $this->admin);
            $this->fail('A failed save was accepted.');
        } catch (RuntimeException $error) {
            $this->assertSame('Save failed.', $error->getMessage());
        }
        $this->assertSame([], array_diff($this->archived(), $before));
        $this->assertSame(0, $this->db->table('vendor_applications')->countAllResults());
    }

    public function testNoteContainingOnlyZeroIsKept(): void
    {
        $saved = (new AdminVendorManagement($this->db))->save($this->draft(), null, 1, $this->admin);
        $this->batches = [explode('/', $this->db->table('vendor_documents')->get()->getRowArray()['storage_key'])[0]];
        $review = new AdminVendorReview($this->db);
        $review->change($saved['id'], 1, 'in_review', '', '', [], $this->admin);
        $review->change($saved['id'], 2, 'rejected', ' 0 ', '0', [], $this->admin);
        $rows = $this->db->table('application_status_histories')->orderBy('id')->get()->getResultArray();
        $this->assertNull($rows[1]['public_note']);
        $this->assertSame(['0', '0'], [$rows[2]['public_note'], $rows[2]['internal_note']]);
        $this->assertStringContainsString('<p class="preserve-lines">0</p>', $this->login()->get('admin/pengajuan-vendor/detail/' . $saved['id'])->getBody());
    }
}
