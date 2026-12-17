<?php

use App\Database\Seeds\ContentSeeder;
use App\Models\AdminVendorModel;
use App\Models\VendorApplicationModel;
use App\Services\AdminAccessDenied;
use App\Services\AdminVendorManagement;
use App\Services\AdminVendorReview;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class VendorPermissionsTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private array $roles = [];
    private int $application;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        $now = gmdate('Y-m-d H:i:s');
        foreach (['super_admin', 'reviewer', 'content_editor'] as $role) {
            $this->db->table('admins')->insert(['name' => $role, 'email' => $role . '@example.test', 'role' => $role, 'password_hash' => password_hash('TestPassword!123', PASSWORD_DEFAULT, ['cost' => 4]), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $this->roles[$role] = (int) $this->db->insertID();
        }
        $this->db->table('companies')->insert(['name' => 'Usaha Uji Izin', 'business_type' => 'Pangan', 'legal_form' => 'CV', 'address' => 'Alamat', 'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates', 'postal_code' => '68131', 'contact_name' => 'Uji', 'contact_title' => 'Pemilik', 'phone' => '081234567890', 'email' => 'vendor@example.test', 'created_at' => $now, 'updated_at' => $now]);
        $this->db->table('vendor_applications')->insert(['company_id' => $this->db->insertID(), 'registration_number' => 'JM-' . str_repeat('C', 24), 'submission_key_hash' => hash('sha256', 'permission-test'), 'revision_code_hash' => 'test', 'status' => 'pending_review', 'submitted_at' => $now, 'consented_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
        $this->application = (int) $this->db->insertID();
    }

    private function auth(string $role): self
    {
        return $this->withSession(['jembermart_admin_auth' => ['id' => $this->roles[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600], csrf_token() => csrf_hash()]);
    }

    private function postAs(string $role, string $path, array $data): \CodeIgniter\Test\TestResponse
    {
        $this->auth($role);
        return $this->post($path, $data + [csrf_token() => csrf_hash()]);
    }

    public function testVendorAdminCannotCreateEditDeleteRestoreOrRequestRevision(): void
    {
        $base = 'admin/pengajuan-vendor/';
        foreach (['reviewer', 'content_editor'] as $role) {
            foreach (['tambah', 'edit/' . $this->application, 'hapus/' . $this->application] as $path) {
                $this->auth($role)->get($base . $path)->assertStatus(403);
                $this->postAs($role, $base . $path, ['version' => '1'])->assertStatus(403);
            }
            $this->postAs($role, $base . 'pulihkan/' . $this->application, ['version' => '1'])->assertStatus(403);
        }
        foreach (['in_review', 'needs_revision', 'pending_review'] as $status) {
            $this->postAs('reviewer', $base . 'detail/' . $this->application . '/status', ['version' => '1', 'status' => $status, 'public_note' => 'Uji', 'revision_company' => '1'])->assertStatus(403);
        }
        $this->assertSame(1, (int) $this->db->table('vendor_applications')->where('id', $this->application)->get()->getRowArray()['version']);
        $this->auth('reviewer')->get($base . 'detail/' . $this->application)->assertDontSee('Edit data pengajuan');
        $this->auth('super_admin')->get($base . 'detail/' . $this->application)->assertSee('Edit data pengajuan');
        $this->auth('super_admin')->get($base . 'tambah')->assertStatus(200);
    }

    public function testVendorAdminCanDecidePendingAndSuperAdminCanReopenWithReason(): void
    {
        $service = new AdminVendorReview($this->db);
        $service->change($this->application, 1, 'approved', 'Disetujui', '', [], $this->roles['reviewer']);
        $this->assertSame('approved', (new VendorApplicationModel($this->db))->trackingById($this->application)['status']);
        $service->change($this->application, 2, 'in_review', 'Peninjauan ulang diperlukan', '', [], $this->roles['super_admin']);
        $service->change($this->application, 3, 'rejected', 'Persyaratan belum sesuai', '', [], $this->roles['reviewer']);
        $this->assertCount(3, (new VendorApplicationModel($this->db))->publicTimeline($this->application));
        try {
            $service->change($this->application, 3, 'approved', '', '', [], $this->roles['reviewer']);
            $this->fail('Stale decision accepted');
        } catch (InvalidArgumentException) {
            $this->assertSame('rejected', (new VendorApplicationModel($this->db))->trackingById($this->application)['status']);
        }
    }

    public function testArchiveHidesPublicAccessAndPreservesHistoryForRecovery(): void
    {
        $service = new AdminVendorManagement($this->db);
        $service->archive($this->application, 1, $this->roles['super_admin']);
        $this->assertNull((new VendorApplicationModel($this->db))->trackingById($this->application));
        $this->assertNull((new AdminVendorModel($this->db))->detail($this->application));
        try {
            $this->auth('reviewer')->get('admin/pengajuan-vendor/detail/' . $this->application);
            $this->fail('Archived application is visible to Admin Vendor');
        } catch (\CodeIgniter\Exceptions\PageNotFoundException) {
            $this->assertTrue(true);
        }
        $this->auth('super_admin')->get('admin/pengajuan-vendor/detail/' . $this->application)->assertSee('Pulihkan pengajuan');
        $this->assertNotNull((new AdminVendorModel($this->db))->detail($this->application, true));
        $service->archive($this->application, 2, $this->roles['super_admin'], true);
        $restored = (new VendorApplicationModel($this->db))->trackingById($this->application);
        $this->assertSame(3, (int) $restored['access_version']);
        $this->assertSame(3, (int) $restored['version']);
        $this->expectException(AdminAccessDenied::class);
        $service->archive($this->application, 3, $this->roles['reviewer']);
    }

    private function addApplication(string $key): int
    {
        $row = $this->db->table('vendor_applications')->where('id', $this->application)->get()->getRowArray();
        $company = $this->db->table('companies')->where('id', $row['company_id'])->get()->getRowArray();
        unset($row['id'], $company['id']);
        $this->db->table('companies')->insert(['email' => strtolower($key) . '@example.test'] + $company);
        $row['company_id'] = $this->db->insertID();
        $this->db->table('vendor_applications')->insert(['registration_number' => 'JM-' . str_repeat($key, 24), 'submission_key_hash' => hash('sha256', $key)] + $row);

        return (int) $this->db->insertID();
    }

    public function testSelectedApplicationsAreArchivedTogetherBySuperAdminOnly(): void
    {
        $path = 'admin/pengajuan-vendor/hapus';
        $second = $this->addApplication('D');
        $third = $this->addApplication('E');
        $both = [$this->application => '1', $second => '1'];
        $archived = fn (): array => array_map('intval', array_column($this->db->table('vendor_applications')->where('deleted_at IS NOT NULL', null, false)->orderBy('id')->get()->getResultArray(), 'id'));

        $this->assertStringNotContainsString('data-select-item', $this->auth('reviewer')->get('admin/pengajuan-vendor')->getBody());
        $this->assertStringContainsString('data-select-item', $this->auth('super_admin')->get('admin/pengajuan-vendor')->getBody());
        $this->assertStringNotContainsString('data-selection', $this->auth('super_admin')->get('admin/pengajuan-vendor', ['arsip' => '1'])->getBody());
        foreach (['reviewer', 'content_editor'] as $role) {
            $this->postAs($role, $path, ['applications' => $both, 'confirm' => '1'])->assertStatus(403);
        }
        $confirmation = $this->postAs('super_admin', $path, ['applications' => $both]);
        $confirmation->assertStatus(200);
        $this->assertStringContainsString('Pindahkan 2 pengajuan ke Arsip', $confirmation->getBody());
        foreach ([[], ['applications' => 'x'], ['applications' => [$this->application => '1', $second => '9']], ['applications' => [$this->application => '1', 99999 => '1']]] as $invalid) {
            $this->postAs('super_admin', $path, $invalid + ['confirm' => '1'])->assertStatus(303);
        }
        $this->assertSame([], $archived());
        $this->assertSame(0, $this->db->table('admin_activity_logs')->countAllResults());

        $this->postAs('super_admin', $path, ['applications' => $both, 'confirm' => '1'])->assertRedirectTo(url_to('admin.vendors'));
        $this->assertSame([$this->application, $second], $archived());
        $this->assertNotContains($third, $archived());
        $this->assertSame(2, $this->db->table('admin_activity_logs')->where('action', 'archive_vendor')->countAllResults());
        (new AdminVendorManagement($this->db))->archive($second, 2, $this->roles['super_admin'], true);
        $this->assertSame([$this->application], $archived());
    }
}
