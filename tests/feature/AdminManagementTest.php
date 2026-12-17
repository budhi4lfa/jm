<?php

use App\Database\Seeds\ContentSeeder;
use App\Models\AdminVendorModel;
use App\Models\PublicContentModel;
use App\Models\VendorApplicationModel;
use App\Services\AdminAccounts;
use App\Services\AdminContent;
use App\Services\AdminVendorReview;
use App\Services\VendorFiles;
use App\Services\VendorRevision;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\VendorPortal;

final class AdminManagementTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;

    private int $super;
    private int $reviewer;
    private int $editor;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        $now = gmdate('Y-m-d H:i:s');
        foreach (['super_admin' => 'super', 'reviewer' => 'reviewer', 'content_editor' => 'editor'] as $role => $property) {
            $this->db->table('admins')->insert([
                'name' => $property, 'email' => $property . '@example.test',
                'password_hash' => password_hash('TestPassword!123', PASSWORD_DEFAULT, ['cost' => 4]),
                'role' => $role, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->{$property} = (int) $this->db->insertID();
        }
    }

    private function auth(int $id, array $extra = []): self
    {
        return $this->withSession($extra + ['jembermart_admin_auth' => [
            'id' => $id, 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600,
        ]]);
    }

    private function submitAs(int $admin, string $url, array $data): \CodeIgniter\Test\TestResponse
    {
        $hash = csrf_hash();

        return $this->auth($admin, [csrf_token() => $hash])->post($url, $data + [csrf_token() => $hash]);
    }

    private function application(string $status = 'pending_review'): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('companies')->insert([
            'name' => 'Usaha Uji <script>alert(1)</script>', 'business_type' => 'Pangan', 'legal_form' => 'CV',
            'address' => 'Alamat uji', 'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates', 'postal_code' => '68131',
            'contact_name' => 'Kontak Uji', 'contact_title' => 'Pemilik', 'phone' => '081234567890', 'email' => 'vendor@example.test',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $company = $this->db->insertID();
        $this->db->table('vendor_applications')->insert([
            'company_id' => $company, 'registration_number' => 'JM-' . strtoupper(bin2hex(random_bytes(12))),
            'submission_key_hash' => hash('sha256', random_bytes(32)), 'revision_code_hash' => password_hash('code', PASSWORD_DEFAULT, ['cost' => 4]),
            'status' => $status, 'submitted_at' => $now, 'consented_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    public function testEveryAdminModuleRendersWithRealDatabase(): void
    {
        $id = $this->application();
        foreach (['dashboard', 'pengajuan-vendor', 'pengajuan-vendor/detail/' . $id, 'admin-users', 'admin-users/tambah', 'admin-users/edit/' . $this->reviewer] as $path) {
            $this->auth($this->super)->get('admin/' . $path)->assertStatus(200);
        }
        foreach (\Config\AdminContent::RESOURCES as $resource => $definition) {
            $path = 'admin/' . \Config\AdminContent::path($resource);
            $this->auth($this->super)->get($path)->assertStatus(200);
            if (in_array($resource, ['latar-produk', 'pengaturan-carousel'], true)) {
                continue; // One settings page; it has no add/edit/delete listing routes.
            }
            $result = $this->auth($this->super)->get($path . '/tambah');
            $result->assertStatus($resource === 'tentang' ? 303 : 200);
            $row = $this->db->table($definition['table'])->get()->getRowArray();
            if ($row !== null) {
                $this->auth($this->super)->get($path . '/edit/' . $row['id'])->assertStatus(200);
                if ($resource !== 'tentang') {
                    $this->auth($this->super)->get($path . '/hapus/' . $row['id'])->assertStatus(200);
                }
            }
        }
        $body = $this->auth($this->reviewer)->get('admin/pengajuan-vendor/detail/' . $id)->getBody();
        $this->assertStringContainsString('&lt;script&gt;', $body);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $body);
    }

    public function testRoleFiltersProtectReadWriteAndDocumentRoutes(): void
    {
        $id = $this->application();
        $this->withSession([])->get('admin/pengajuan-vendor')->assertRedirectTo(url_to('admin.login'));
        foreach (['homepage', 'promo', 'homepage/produk', 'homepage/kategori', 'layanan', 'tentang', 'admin-users'] as $path) {
            $this->auth($this->reviewer)->get('admin/' . $path)->assertStatus(403);
            $this->submitAs($this->reviewer, 'admin/' . $path . '/tambah', [])->assertStatus(403);
        }
        $this->auth($this->editor)->get('admin/pengajuan-vendor')->assertStatus(403);
        $this->auth($this->editor)->get('admin/pengajuan-vendor/detail/' . $id . '/dokumen/1')->assertStatus(403);
        $this->submitAs($this->editor, 'admin/pengajuan-vendor/detail/' . $id . '/status', ['version' => '1', 'status' => 'in_review'])->assertStatus(403);
        $this->auth($this->editor)->get('admin/admin-users')->assertStatus(403);
    }

    public function testCsrfBlocksWritesWithoutToken(): void
    {
        $this->assertSame(1, $this->db->table('services')->countAllResults());
        $this->expectException(\CodeIgniter\Security\Exceptions\SecurityException::class);
        $this->auth($this->editor)->post('admin/layanan/tambah', ['title' => 'Tanpa token']);
    }

    public function testContentCrudPublishesAndRemovesPublicService(): void
    {
        $input = ['title' => 'Layanan Uji', 'slug' => 'layanan-uji', 'description' => 'Deskripsi uji', 'icon_name' => 'bi-shop', 'display_order' => '2', 'is_active' => '1', 'record_version' => '1'];
        $this->submitAs($this->editor, 'admin/layanan/tambah', $input)->assertStatus(303);
        $row = $this->db->table('services')->where('slug', 'layanan-uji')->get()->getRowArray();
        $this->assertNotNull($row);
        $this->assertCount(1, (new PublicContentModel($this->db))->services());
        $this->withSession([])->get('layanan')->assertSee('Layanan Uji');
        $input['title'] = 'Layanan Diperbarui';
        $input['is_active'] = '0';
        $this->submitAs($this->editor, 'admin/layanan/edit/' . $row['id'], $input)->assertStatus(303);
        $this->assertSame([], (new PublicContentModel($this->db))->services());
        $this->submitAs($this->editor, 'admin/layanan/hapus/' . $row['id'], ['record_version' => '2'])->assertStatus(303);
        $this->assertNull($this->db->table('services')->where('id', $row['id'])->get()->getRowArray());
        $this->assertSame(3, $this->db->table('admin_activity_logs')->where('entity_type', 'services')->countAllResults());
    }

    public function testContentValidationRejectsUnsafeLinksDuplicatesAndInvalidDates(): void
    {
        $service = new AdminContent($this->db);
        [, $errors] = $service->validate('homepage', ['section_key' => 'hero', 'item_key' => 'main', 'title' => 'Hero', 'display_order' => '0', 'cta_label' => 'Klik', 'cta_url' => 'javascript:alert(1)'], null);
        $this->assertArrayHasKey('cta_url', $errors);
        $this->assertArrayHasKey('item_key', $errors);
        [, $errors] = $service->validate('promo', ['title' => 'Promo', 'slug' => 'promo', 'description' => 'Uji', 'starts_at' => '2026-11-13T12:00', 'ends_at' => '2026-11-12T12:00'], null);
        $this->assertArrayHasKey('ends_at', $errors);
        $this->submitAs($this->editor, 'admin/promo/tambah', ['title' => 'Promo'])->assertStatus(422);
        $this->submitAs($this->editor, 'admin/homepage/produk/tambah', ['name' => ['invalid']])->assertStatus(422);
    }

    public function testStaleContentUpdateAndReferencedCategoryDeleteAreRejected(): void
    {
        $row = $this->db->table('services')->get()->getRowArray();
        $service = new AdminContent($this->db);
        $service->save('layanan', ['title' => 'Versi terbaru'], $row, 1, $this->editor);
        try {
            $service->save('layanan', ['title' => 'Versi lama'], $row, 1, $this->editor);
            $this->fail('Stale update accepted');
        } catch (InvalidArgumentException) {
            $this->assertSame('Versi terbaru', $this->db->table('services')->where('id', $row['id'])->get()->getRowArray()['title']);
        }
        $category = $this->db->table('product_categories')->where('slug', 'lainnya')->get()->getRowArray();
        $this->expectException(InvalidArgumentException::class);
        $service->delete('kategori', (int) $category['id'], 1, $this->editor);
    }

    public function testReviewRevisionAndVendorResubmissionShareHistory(): void
    {
        $id = $this->application();
        $review = new AdminVendorReview($this->db);
        $review->change($id, 1, 'in_review', 'Mulai ditinjau', 'Rahasia internal', [], $this->super);
        $review->change($id, 2, 'needs_revision', 'Perbaiki alamat', 'Catatan internal rahasia', ['company' => true], $this->super);
        $application = (new VendorApplicationModel($this->db))->trackingById($id);
        $request = (new VendorApplicationModel($this->db))->lastRevisionRequest($id);
        $scope = VendorRevision::scope($request['revision_targets']);
        $this->assertTrue($scope['company']);
        $revision = new VendorRevision($this->db, new VendorFiles(new VendorPortal()));
        $draft = $revision->createDraft($application, $scope);
        $draft['company']['address'] = 'Alamat diperbaiki';
        $this->assertTrue($revision->apply($application, $draft));
        $record = $this->db->table('vendor_applications')->where('id', $id)->get()->getRowArray();
        $this->assertSame('in_review', $record['status']);
        $this->assertSame(4, (int) $record['version']);
        $review->change($id, 4, 'approved', 'Selamat bergabung', '', [], $this->reviewer);
        $timeline = (new VendorApplicationModel($this->db))->publicTimeline($id);
        $this->assertCount(4, $timeline);
        $this->assertStringNotContainsString('internal', json_encode($timeline));
        $this->auth($this->reviewer)->get('admin/pengajuan-vendor/detail/' . $id)->assertSee('Catatan internal rahasia');
        $this->withSession(['vendor_tracking_access' => ['application_id' => $id, 'expires_at' => time() + 300]])->get('cek-status')->assertDontSee('Catatan internal rahasia');
    }

    public function testReviewRejectsInvalidTransitionsAndStaleVersions(): void
    {
        $id = $this->application();
        $review = new AdminVendorReview($this->db);
        foreach ([[1, 'approved', 'Ok', []], [1, 'needs_revision', '', []]] as [$version, $status, $note, $scope]) {
            try {
                $review->change($id, $version, $status, $note, '', $scope, $this->super);
                $this->fail('Invalid transition accepted');
            } catch (InvalidArgumentException) {
                $this->assertSame(0, $this->db->table('application_status_histories')->countAllResults());
            }
        }
        $review->change($id, 1, 'in_review', '', '', [], $this->super);
        try {
            $review->change($id, 1, 'rejected', 'Alasan', '', [], $this->reviewer);
            $this->fail('Stale version accepted');
        } catch (InvalidArgumentException) {
            $this->assertSame(1, $this->db->table('application_status_histories')->countAllResults());
            $this->assertSame(1, $this->db->table('admin_activity_logs')->where('entity_type', 'vendor_application')->countAllResults());
        }
    }

    public function testReviewPostAndWibDateFilters(): void
    {
        $id = $this->application();
        $this->submitAs($this->super, 'admin/pengajuan-vendor/detail/' . $id . '/status', ['version' => '1', 'status' => 'in_review'])->assertStatus(303);
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
        $model = new AdminVendorModel($this->db);
        $this->assertSame(1, $model->listing(['q' => 'Usaha Uji', 'status' => 'in_review', 'from' => $today, 'to' => $today], 1)['total']);
        $this->assertSame(0, $model->listing(['q' => '', 'status' => 'approved', 'from' => '', 'to' => ''], 1)['total']);
    }

    public function testAccountsHashPasswordsInvalidateSessionsAndPreventSelfLockout(): void
    {
        $service = new AdminAccounts($this->db);
        [$data, $errors] = $service->validate(['name' => 'Baru', 'email' => 'BARU@example.test', 'role' => 'reviewer', 'is_active' => '1', 'password' => 'NewPassword!123', 'password_confirm' => 'NewPassword!123'], true);
        $this->assertSame([], $errors);
        $id = $service->save($data, null, 1, $this->super);
        $row = $this->db->table('admins')->where('id', $id)->get()->getRowArray();
        $this->assertTrue(password_verify('NewPassword!123', $row['password_hash']));
        $this->assertSame('baru@example.test', $row['email']);
        $data['password'] = '';
        $data['is_active'] = '0';
        $service->save($data, $id, 1, $this->super);
        $this->auth($id)->get('admin/dashboard')->assertStatus(303);
        $self = ['name' => 'super', 'email' => 'super@example.test', 'role' => 'reviewer', 'is_active' => '1', 'password' => ''];
        $this->expectException(InvalidArgumentException::class);
        $service->save($self, $this->super, 1, $this->super);
    }

    public function testAccountValidationAndPostNeverEchoPasswords(): void
    {
        $invalid = $this->submitAs($this->super, 'admin/admin-users/tambah', ['from_directory' => '1', 'name' => 'Uji', 'email' => 'bad', 'role' => 'unknown', 'password' => 'secret-visible']);
        $invalid->assertStatus(422);
        $invalid->assertSee('Daftar Akun Admin Terdaftar');
        $invalid->assertSee('Tambah Akun Admin Baru');
        $invalid->assertDontSee('secret-visible');
        $result = $this->submitAs($this->super, 'admin/admin-users/tambah', ['name' => 'Uji', 'email' => 'new@example.test', 'role' => 'reviewer', 'is_active' => '1', 'password' => 'ValidPassword!12', 'password_confirm' => 'ValidPassword!12']);
        $result->assertStatus(303);
        $this->assertSame(1, $this->db->table('admins')->where('email', 'new@example.test')->countAllResults());
        $this->auth($this->super)->get('admin/admin-users')->assertDontSee('password_hash');
    }

    public function testCmsHomepageCategoryProductAndProfileRoundTrip(): void
    {
        $service = new AdminContent($this->db);
        $resources = [
            'homepage' => ['section_key' => 'strength', 'item_key' => 'uji', 'title' => 'Keunggulan uji', 'body' => 'Konten uji', 'display_order' => '1', 'is_active' => '1'],
            'kategori' => ['name' => 'Kategori uji', 'slug' => 'kategori-uji', 'display_order' => '1', 'is_active' => '1'],
        ];
        $ids = [];
        foreach ($resources as $resource => $input) {
            [$data, $errors] = $service->validate($resource, $input, null);
            $this->assertSame([], $errors);
            $ids[$resource] = $service->save($resource, $data, null, 1, $this->editor);
        }
        $input = ['category_id' => (string) $ids['kategori'], 'name' => 'Produk uji', 'slug' => 'produk-uji', 'description' => 'Uji', 'display_order' => '1', 'is_active' => '1', 'is_featured' => '1'];
        [$data, $errors] = $service->validate('produk', $input, null);
        $this->assertSame([], $errors);
        $productId = $service->save('produk', $data, null, 1, $this->editor);
        $public = new PublicContentModel($this->db);
        $this->assertSame('Keunggulan uji', $public->section('strength')[0]['title']);
        $this->assertSame('Produk uji', $public->products()[0]['name']);
        $profile = $this->db->table('company_profiles')->where('profile_key', 'main')->get()->getRowArray();
        [$data, $errors] = $service->validate('tentang', ['display_name' => 'Nama Uji', 'latitude' => '-8.172357', 'longitude' => '113.700302', 'contact_email' => 'info@example.test'], $profile);
        $this->assertSame([], $errors);
        $service->save('tentang', $data, $profile, 1, $this->editor);
        $this->assertSame('Nama Uji', $public->profile()['display_name']);
        $service->delete('produk', $productId, 1, $this->editor);
        $service->delete('kategori', $ids['kategori'], 1, $this->editor);
        $service->delete('homepage', $ids['homepage'], 1, $this->editor);
        $this->assertSame([], $public->products());
        $this->assertSame([], $public->section('strength'));
    }

    public function testPromoDateConversionAndExpiredPublication(): void
    {
        $service = new AdminContent($this->db);
        [$data, $errors] = $service->validate('promo', ['title' => 'Promo lama', 'slug' => 'promo-lama', 'description' => 'Uji', 'starts_at' => '2020-01-01T07:00', 'ends_at' => '2020-01-02T07:00', 'is_active' => '1'], null);
        $this->assertSame([], $errors);
        $this->assertSame('2020-01-01 00:00:00', $data['starts_at']);
        $id = $service->save('promo', $data + ['banner_key' => 'example.png'], null, 1, $this->editor);
        $this->assertSame([], (new PublicContentModel($this->db))->promos());
        $this->auth($this->editor)->get('admin/promo/edit/' . $id)->assertSee('2020-01-01T07:00');
        $service->delete('promo', $id, 1, $this->editor);
    }

    public function testAutomaticContentLinksAreUniqueAndKeepExistingLinks(): void
    {
        $service = new AdminContent($this->db);
        $input = ['name' => 'Kopi & Teh Pilihan', 'display_order' => '1', 'is_active' => '1'];
        [$first, $errors] = $service->validate('kategori', $input, null);
        $this->assertSame([], $errors);
        $this->assertSame('kopi-teh-pilihan', $first['slug']);
        $id = $service->save('kategori', $first, null, 1, $this->editor);
        [$second, $errors] = $service->validate('kategori', $input, null);
        $this->assertSame([], $errors);
        $this->assertSame('kopi-teh-pilihan-2', $second['slug']);
        $old = $this->db->table('product_categories')->where('id', $id)->get()->getRowArray();
        [$edited, $errors] = $service->validate('kategori', array_replace($input, ['name' => 'Nama Baru', 'slug' => '']), $old);
        $this->assertSame([], $errors);
        $this->assertSame('kopi-teh-pilihan', $edited['slug']);
        [$accented] = $service->validate('kategori', array_replace($input, ['name' => 'Café Sehat']), null);
        $this->assertSame('cafe-sehat', $accented['slug']);
        [$long, $errors] = $service->validate('produk', ['name' => str_repeat('a', 180), 'category_id' => (string) $id, 'display_order' => '1'], null);
        $this->assertSame([], $errors);
        $this->assertSame(180, strlen($long['slug']));
        [, $invalid] = $service->validate('kategori', $input + ['slug' => '//jmk.com'], null);
        $this->assertStringContainsString('huruf kecil', $invalid['slug']);
    }

    public function testNewContentCanBeSavedWithoutEnteringALink(): void
    {
        $this->submitAs($this->editor, 'admin/homepage/kategori/tambah', [
            'name' => 'Kategori Tanpa Tautan', 'display_order' => '1', 'is_active' => '1',
        ])->assertStatus(303);
        $this->assertSame(1, $this->db->table('product_categories')->where('slug', 'kategori-tanpa-tautan')->countAllResults());
        $form = $this->auth($this->editor)->get('admin/promo/tambah');
        $form->assertSee('Dibuat otomatis');
        $form->assertDontSee('Slug');
        $this->assertDoesNotMatchRegularExpression('/<input\b[^>]*name="slug"[^>]*\brequired\b/', $form->getBody());
        $invalid = $this->submitAs($this->editor, 'admin/homepage/kategori/tambah', ['name' => '', 'display_order' => '1']);
        $invalid->assertStatus(422);
        $invalid->assertSee('Nama kategori wajib diisi.');
    }

    public function testLegacyProfileCoordinatesRemainValidatedAndCanBeCleared(): void
    {
        $profile = $this->db->table('company_profiles')->where('profile_key', 'main')->get()->getRowArray();
        $path = 'admin/tentang/edit/' . $profile['id'];
        $this->submitAs($this->editor, $path, [
            'display_name' => 'Jember Mart', 'map_coordinates' => ' -8.172357123, 113.700302456 ', 'record_version' => '1',
        ])->assertStatus(303);
        $saved = (new PublicContentModel($this->db))->profile();
        $this->assertSame(-8.172357, (float) $saved['latitude']);
        $this->assertSame(113.700302, (float) $saved['longitude']);
        $form = $this->auth($this->editor)->get('admin/tentang');
        $form->assertSee('Lokasi Cabang');
        $this->assertStringContainsString('name="latitude"', $form->getBody());
        foreach (['91, 113', '-8, 181', 'https://maps.app.goo.gl/example', 'bukan lokasi', '-8.1, 113.2, 4'] as $invalid) {
            $failed = $this->submitAs($this->editor, $path, [
                'display_name' => 'Jember Mart', 'map_coordinates' => $invalid, 'record_version' => '2',
            ]);
            $failed->assertStatus(422);
            $failed->assertSee('Tempel dua angka lokasi');
            $unchanged = (new PublicContentModel($this->db))->profile();
            $this->assertSame(-8.172357, (float) $unchanged['latitude']);
        }
        $this->submitAs($this->editor, $path, ['display_name' => 'Jember Mart', 'map_coordinates' => '', 'record_version' => '2'])->assertStatus(303);
        $empty = (new PublicContentModel($this->db))->profile();
        $this->assertNull($empty['latitude']);
        $this->assertNull($empty['longitude']);
    }

    public function testPaginationSearchAndActiveFilters(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        for ($i = 1; $i <= 18; $i++) {
            $this->db->table('services')->insert(['title' => 'Uji ' . $i, 'slug' => 'uji-' . $i, 'description' => 'Uji', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }
        $model = new \App\Models\AdminContentModel($this->db);
        $first = $model->listing('layanan', 'Uji ', '1', 1);
        $second = $model->listing('layanan', 'Uji ', '1', 2);
        $this->assertSame(18, $first['total']);
        $this->assertCount(15, $first['rows']);
        $this->assertCount(3, $second['rows']);
        $this->assertSame(1, $model->listing('layanan', '', '0', 1)['total']);
        $this->auth($this->editor)->get('admin/layanan?page=2&active=1&q=Uji')->assertSee('Halaman 2 dari 2');
    }

    public function testAccountUpdatesRevokeAnAlreadyAuthenticatedSession(): void
    {
        $this->auth($this->reviewer)->get('admin/dashboard')->assertStatus(200);
        $service = new AdminAccounts($this->db);
        $data = ['name' => 'Peninjau Baru', 'email' => 'reviewer@example.test', 'role' => 'content_editor', 'is_active' => '1', 'password' => 'UpdatedPassword!123'];
        $service->save($data, $this->reviewer, 1, $this->super);
        $this->auth($this->reviewer)->get('admin/dashboard')->assertRedirectTo(url_to('admin.login'));
        $row = $this->db->table('admins')->where('id', $this->reviewer)->get()->getRowArray();
        $this->assertSame(2, (int) $row['session_version']);
        $this->assertTrue(password_verify('UpdatedPassword!123', $row['password_hash']));
        $this->expectException(InvalidArgumentException::class);
        $service->save($data, $this->reviewer, 1, $this->super);
    }

    public function testLastSuperAdminCannotBeDisabledByAnotherActor(): void
    {
        $service = new AdminAccounts($this->db);
        $this->expectException(InvalidArgumentException::class);
        $service->save(['name' => 'super', 'email' => 'super@example.test', 'role' => 'super_admin', 'is_active' => '0', 'password' => ''], $this->super, 1, $this->reviewer);
    }

    public function testRejectedApplicationRequiresReasonAndCannotBeReopened(): void
    {
        $id = $this->application('in_review');
        $service = new AdminVendorReview($this->db);
        try {
            $service->change($id, 1, 'rejected', '', '', [], $this->reviewer);
            $this->fail('Rejection without reason accepted');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, $this->db->table('application_status_histories')->countAllResults());
        }
        $service->change($id, 1, 'rejected', 'Belum memenuhi persyaratan', '', [], $this->reviewer);
        $this->expectException(\App\Services\AdminAccessDenied::class);
        $service->change($id, 2, 'in_review', '', '', [], $this->reviewer);
    }

    public function testReviewRollsBackStatusWhenHistoryCannotBeWritten(): void
    {
        $id = $this->application();
        $review = new class($this->db) extends AdminVendorReview {
            public function audit(int $admin, string $action, string $entity, int $id, string $summary): void
            {
                throw new RuntimeException('Simulated audit storage failure');
            }
        };
        try {
            $review->change($id, 1, 'in_review', '', '', [], $this->super);
            $this->fail('Failed audit must roll back the transaction');
        } catch (\CodeIgniter\Database\Exceptions\DatabaseException|RuntimeException) {
            $row = $this->db->table('vendor_applications')->where('id', $id)->get()->getRowArray();
            $this->assertSame('pending_review', $row['status']);
            $this->assertSame(1, (int) $row['version']);
            $this->assertSame(0, $this->db->table('application_status_histories')->where('application_id', $id)->countAllResults());
        }
    }

    public function testIdleAndAbsoluteSessionExpiry(): void
    {
        foreach ([['last_activity' => time() - 1801, 'expires' => time() + 3600], ['last_activity' => time(), 'expires' => time() - 1]] as $times) {
            $this->withSession(['jembermart_admin_auth' => ['id' => $this->super, 'version' => 1] + $times])
                ->get('admin/dashboard')->assertRedirectTo(url_to('admin.login'));
        }
    }

    public function testOnlySuperAdminReadsActivity(): void
    {
        $this->auth($this->super)->get('admin/aktivitas')->assertStatus(200);
        $this->auth($this->super)->get('admin/dashboard')->assertSeeElement('#aktivitas');
        foreach ([$this->reviewer, $this->editor] as $id) {
            $this->auth($id)->get('admin/aktivitas')->assertStatus(403);
            $dashboard = $this->auth($id)->get('admin/dashboard');
            $dashboard->assertStatus(200);
            $dashboard->assertDontSeeElement('#aktivitas');
            $this->assertStringNotContainsString('Aktivitas Admin</a>', $dashboard->response()->getBody());
        }
    }

    public function testHomepagePreviewRendersDraftWithoutPublishing(): void
    {
        $hero = $this->db->table('homepage_contents')->where('section_key', 'hero')->get()->getRowArray();
        $result = $this->submitAs($this->editor, 'admin/homepage/preview', [
            'preview_resource' => 'homepage', 'preview_id' => (string) $hero['id'],
            'section_key' => 'hero', 'item_key' => 'main', 'title' => 'Judul draf homepage',
            'body' => 'Deskripsi draf', 'cta_label' => 'Coba Layanan', 'cta_url' => '/layanan',
            'display_order' => '0', 'is_active' => '1', 'preview_image' => '1',
        ]);
        $result->assertStatus(200);
        $payload = json_decode($result->getJSON(), true);
        $this->assertStringContainsString('Judul draf homepage', strip_tags($payload['html']));
        $this->assertStringContainsString('Coba Layanan', $payload['html']);
        $this->assertStringContainsString('data-draft-image', $payload['html']);
        $this->assertSame($hero['title'], $this->db->table('homepage_contents')->where('id', $hero['id'])->get()->getRowArray()['title']);
        $this->auth($this->reviewer)->get('admin/homepage/preview')->assertStatus(403);
    }

    public function testHomepageCatalogRoutesSavePreviewAndDelete(): void
    {
        $categoryPath = 'admin/homepage/kategori';
        $productPath = 'admin/homepage/produk';
        $category = ['name' => 'Kategori Uji Homepage', 'slug' => 'kategori-uji-homepage', 'display_order' => '3', 'is_active' => '1'];
        $this->submitAs($this->editor, $categoryPath . '/tambah', $category)->assertStatus(303);
        $categoryId = (string) $this->db->table('product_categories')->where('slug', $category['slug'])->get()->getRowArray()['id'];
        $product = ['name' => 'Produk Uji Homepage', 'slug' => 'produk-uji-homepage', 'category_id' => $categoryId, 'display_order' => '4', 'is_active' => '1', 'is_featured' => '1'];
        $this->submitAs($this->editor, $productPath . '/tambah', $product)->assertStatus(303);
        $productId = (string) $this->db->table('products')->where('slug', $product['slug'])->get()->getRowArray()['id'];
        $this->auth($this->editor)->get($productPath)->assertSee('Produk Uji Homepage');

        $edited = array_replace($product, ['name' => 'Nama Draf Produk', 'display_order' => '1']);
        $preview = $this->submitAs($this->editor, 'admin/homepage/preview', $edited + ['preview_resource' => 'produk', 'preview_id' => $productId]);
        $preview->assertStatus(200);
        $this->assertStringContainsString('Nama Draf Produk', json_decode($preview->getJSON(), true)['html']);
        $this->assertSame($product['name'], $this->db->table('products')->where('id', $productId)->get()->getRowArray()['name']);
        $this->submitAs($this->editor, $productPath . '/edit/' . $productId, $edited + ['record_version' => '1'])->assertStatus(303);
        $this->auth($this->editor)->get($productPath)->assertSee('Nama Draf Produk');
        $this->submitAs($this->editor, $categoryPath . '/hapus/' . $categoryId, ['record_version' => '1'])->assertStatus(303);
        $this->assertSame(1, $this->db->table('product_categories')->where('id', $categoryId)->countAllResults());
        $this->submitAs($this->editor, $productPath . '/hapus/' . $productId, ['record_version' => '2'])->assertStatus(303);
        $this->submitAs($this->editor, $categoryPath . '/hapus/' . $categoryId, ['record_version' => '1'])->assertStatus(303);
        $this->assertSame(0, $this->db->table('product_categories')->where('id', $categoryId)->countAllResults());
        $this->assertSame(0, $this->db->table('products')->where('id', $productId)->countAllResults());
    }

    public function testPromoBackgroundValidationAndPreservation(): void
    {
        $service = new AdminContent($this->db);
        $input = ['title' => 'Latar Promo', 'slug' => 'latar-promo', 'description' => 'Penawaran uji',
            'starts_at' => '2020-01-01T07:00', 'ends_at' => '2035-01-01T07:00', 'is_active' => '1'];
        [$data, $errors] = $service->validate('promo', $input, null);
        $this->assertSame([], $errors);
        $this->assertSame('auto', $data['card_background_mode']);
        $this->assertNull($data['card_background_color']);
        $id = $service->save('promo', $data + ['banner_key' => 'banner.png', 'card_background_key' => 'photo.png'], null, 1, $this->editor);
        $old = $this->db->table('promos')->where('id', $id)->get()->getRowArray();
        [$color, $errors] = $service->validate('promo', $input + ['card_background_mode' => 'color', 'card_background_color' => '#FAF0D0'], $old);
        $this->assertSame([], $errors);
        $this->assertSame('#faf0d0', $color['card_background_color']);
        $service->save('promo', $color, $old, 1, $this->editor);
        $saved = $this->db->table('promos')->where('id', $id)->get()->getRowArray();
        [$preserved, $errors] = $service->validate('promo', $input, $saved);
        $this->assertSame([], $errors);
        $this->assertSame('color', $preserved['card_background_mode']);
        $this->assertSame('#faf0d0', $preserved['card_background_color']);
        $this->assertSame('banner.png', $saved['banner_key']);
        $this->assertSame('photo.png', $saved['card_background_key']);
        foreach (['', 'red', '#fff', '#ffffff;background:url(https://example.test)', ['#ffffff']] as $invalid) {
            [$fallback, $errors] = $service->validate('promo', $input + ['card_background_mode' => 'color', 'card_background_color' => $invalid], $saved);
            $this->assertSame([], $errors);
            $this->assertNull($fallback['card_background_color']);
            $this->assertSame('auto', jm_promo_card_background($fallback)['mode']);
        }
        [, $errors] = $service->validate('promo', $input + ['card_background_mode' => 'javascript:alert(1)'], $saved);
        $this->assertArrayHasKey('card_background_mode', $errors);
        $this->auth($this->editor)->get('admin/promo/edit/' . $id)->assertSee('Pratinjau kartu promo');
        $this->submitAs($this->reviewer, 'admin/promo/edit/' . $id, $input + ['record_version' => '2'])->assertStatus(403);
        $this->submitAs($this->super, 'admin/promo/edit/' . $id, $input + ['card_background_mode' => 'photo', 'record_version' => '2'])->assertStatus(303);
        $saved = $this->db->table('promos')->where('id', $id)->get()->getRowArray();
        $this->assertSame('photo', $saved['card_background_mode']);
        $this->assertSame('banner.png', $saved['banner_key']);
        $this->assertSame('photo.png', $saved['card_background_key']);
    }

    public function testPromoCardFallbackAndReadableColors(): void
    {
        foreach ([[], ['card_background_mode' => 'photo', 'card_background_key' => 'missing.png'],
            ['card_background_mode' => 'photo', 'card_background_key' => '../private.jpg'],
            ['card_background_mode' => 'color', 'card_background_color' => 'red;display:none']] as $offer) {
            $this->assertSame('auto', jm_promo_card_background($offer)['mode']);
        }
        foreach (['#ffffff' => '#000000', '#ffff00' => '#000000', '#000000' => '#ffffff', '#b91830' => '#ffffff'] as $color => $ink) {
            $background = jm_promo_card_background(['card_background_mode' => 'color', 'card_background_color' => $color]);
            $this->assertSame('color', $background['mode']);
            $this->assertSame($ink, $background['ink']);
        }
        $html = view('Public/Components/promo_banner', ['promo' => ['title' => '<script>bad()</script>', 'slug' => 'promo-uji', 'description' => '', 'banner_key' => null,
            'starts_at' => '2026-01-01', 'ends_at' => '2026-02-01', 'card_background_mode' => 'color',
            'card_background_color' => '#fff;url(evil)'], 'promoBannerPreview' => false], ['saveData' => false]);
        $this->assertStringContainsString('data-background="auto"', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('url(evil)', $html);
        $this->assertStringContainsString('promo/promo-uji', html_entity_decode($html));
    }

    public function testProductsSectionBackgroundSettingsAreScopedAndProtected(): void
    {
        $path = 'admin/homepage/latar-produk';
        $oldProducts = $this->db->table('products')->get()->getResultArray();
        $oldCategories = $this->db->table('product_categories')->get()->getResultArray();
        $oldPromos = $this->db->table('promos')->get()->getResultArray();
        $form = $this->auth($this->editor)->get($path);
        $form->assertStatus(200);
        $form->assertSee('Background Bagian Produk');
        $this->auth($this->reviewer)->get($path)->assertStatus(403);
        $this->submitAs($this->reviewer, $path, ['background_mode' => 'color', 'background_color' => '#ffffff', 'record_version' => '1'])->assertStatus(403);
        $this->submitAs($this->editor, $path, ['background_mode' => 'color', 'background_color' => '#FAF0D0', 'record_version' => '1', 'image_key' => '../secret.png'])->assertStatus(303);
        $saved = $this->db->table('homepage_product_backgrounds')->where('id', 1)->get()->getRowArray();
        $this->assertSame('#faf0d0', $saved['background_color']);
        $this->assertNull($saved['image_key']);
        $this->assertSame('#000000', jm_products_section_background($saved)['ink']);
        $this->submitAs($this->super, $path, ['background_mode' => 'auto', 'record_version' => '1'])->assertStatus(422);
        $this->assertSame('color', $this->db->table('homepage_product_backgrounds')->where('id', 1)->get()->getRowArray()['background_mode']);
        $this->submitAs($this->super, $path, ['background_mode' => 'invalid', 'record_version' => '2'])->assertStatus(422);
        $this->submitAs($this->super, $path, ['background_mode' => 'color', 'background_color' => '#fff;background:url(evil)', 'record_version' => '2'])->assertStatus(303);
        $saved = $this->db->table('homepage_product_backgrounds')->where('id', 1)->get()->getRowArray();
        $this->assertNull($saved['background_color']);
        $this->assertSame('auto', jm_products_section_background($saved)['mode']);
        $this->assertSame($oldProducts, $this->db->table('products')->get()->getResultArray());
        $this->assertSame($oldCategories, $this->db->table('product_categories')->get()->getResultArray());
        $this->assertSame($oldPromos, $this->db->table('promos')->get()->getResultArray());
    }

    public function testProductsBackgroundPreviewDoesNotSaveAndCategoryUsesSameBackground(): void
    {
        $service = new AdminContent($this->db);
        $category = $this->db->table('product_categories')->where('slug', 'makanan')->get()->getRowArray();
        [$product, $errors] = $service->validate('produk', ['category_id' => (string) $category['id'], 'name' => 'Produk Tetap', 'slug' => 'produk-tetap', 'description' => 'Deskripsi asli', 'is_featured' => '1', 'is_active' => '1', 'display_order' => '0'], null);
        $this->assertSame([], $errors);
        $service->save('produk', $product, null, 1, $this->editor);
        $before = $this->get('/')->getBody();
        $this->assertStringContainsString('data-products-background="auto"', $before);
        $preview = $this->submitAs($this->editor, 'admin/homepage/preview', ['preview_resource' => 'latar-produk', 'preview_id' => '1', 'background_mode' => 'color', 'background_color' => '#fff0cc']);
        $preview->assertStatus(200);
        $draftHtml = json_decode($preview->getJSON(), true)['html'];
        $this->assertStringContainsString('data-products-background="color"', $draftHtml);
        $this->assertStringContainsString('Produk Tetap', $draftHtml);
        $this->assertSame('auto', $this->db->table('homepage_product_backgrounds')->where('id', 1)->get()->getRowArray()['background_mode']);
        $this->submitAs($this->editor, 'admin/homepage/latar-produk', ['background_mode' => 'color', 'background_color' => '#fff0cc', 'record_version' => '1'])->assertStatus(303);
        foreach (['/', '/?kategori=makanan', '/?kategori=minuman'] as $url) {
            $this->assertStringContainsString('data-products-background="color"', $this->get($url)->getBody());
        }
        $after = $this->get('/')->getBody();
        preg_match('/<article class="surface-card product-card">.*?<\/article>/s', $before, $originalCard);
        preg_match('/<article class="surface-card product-card">.*?<\/article>/s', $after, $savedCard);
        $this->assertSame($originalCard[0], $savedCard[0]);
        $preview = $this->submitAs($this->editor, 'admin/homepage/preview', ['preview_resource' => 'latar-produk', 'preview_id' => '1', 'background_mode' => 'photo', 'preview_image' => '1']);
        $this->assertStringContainsString('data-draft-image', json_decode($preview->getJSON(), true)['html']);
        $this->assertSame('color', $this->db->table('homepage_product_backgrounds')->where('id', 1)->get()->getRowArray()['background_mode']);
        $this->submitAs($this->editor, 'admin/homepage/preview', ['preview_resource' => 'latar-produk', 'preview_id' => '9'])->assertStatus(404);
        $this->assertSame('auto', jm_products_section_background(['background_mode' => 'photo', 'image_key' => 'missing.png'])['mode']);
    }

    public function testLoginAndDisabledAccountAuthentication(): void
    {
        $auth = new \App\Services\AdminSession();
        $this->assertFalse($auth->authenticate('super@example.test', 'WrongPassword!123'));
        $this->assertTrue($auth->authenticate('super@example.test', 'TestPassword!123'));
        $this->assertSame($this->super, (int) $auth->current()['id']);
        $this->db->table('admins')->where('id', $this->super)->update(['is_active' => 0]);
        $this->assertNull($auth->current());
        $this->assertFalse($auth->authenticate('super@example.test', 'TestPassword!123'));
    }
}
