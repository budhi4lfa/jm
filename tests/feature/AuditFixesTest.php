<?php

use App\Database\Seeds\ContentSeeder;
use App\Services\ImageOptimizer;
use App\Services\VendorFiles;
use App\Services\VendorForm;
use App\Services\VendorNotifier;
use CodeIgniter\Config\Factories;
use CodeIgniter\Email\Email;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Config\VendorPortal;

/** Regression tests for the December 2026 audit findings. */
final class AuditFixesTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private array $roles = [];
    private int $application;
    private string $registration;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        cache()->clean();
        $now = gmdate('Y-m-d H:i:s');
        foreach (['super_admin', 'reviewer', 'content_editor'] as $role) {
            $this->db->table('admins')->insert(['name' => $role, 'email' => $role . '@example.test', 'role' => $role, 'password_hash' => 'unused', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $this->roles[$role] = (int) $this->db->insertID();
        }
        $this->db->table('companies')->insert(['name' => 'Usaha Uji Audit', 'contact_name' => 'Uji', 'email' => 'vendor@example.test', 'created_at' => $now, 'updated_at' => $now] + $this->company());
        $this->registration = 'JM-' . str_repeat('D', 24);
        $this->db->table('vendor_applications')->insert(['company_id' => $this->db->insertID(), 'registration_number' => $this->registration, 'submission_key_hash' => hash('sha256', 'audit-test'), 'revision_code_hash' => password_hash(str_repeat('A', 32), PASSWORD_DEFAULT, ['cost' => 4]), 'status' => 'pending_review', 'submitted_at' => $now, 'consented_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
        $this->application = (int) $this->db->insertID();
    }

    protected function tearDown(): void
    {
        cache()->clean();
        Factories::reset('config');
        Services::resetSingle('email');
        parent::tearDown();
    }

    private function company(): array
    {
        return ['name' => 'Usaha Uji', 'business_type' => 'Pangan', 'legal_form' => 'CV', 'nib' => '', 'npwp' => '', 'address' => 'Alamat', 'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates', 'postal_code' => '68131', 'contact_name' => 'Uji', 'contact_title' => 'Pemilik', 'phone' => '081234567890', 'email' => 'vendor@example.test'];
    }

    private function submitAs(string $role, string $path, array $data)
    {
        $hash = csrf_hash();

        return $this->withSession([csrf_token() => $hash, 'jembermart_admin_auth' => ['id' => $this->roles[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600]])
            ->post($path, $data + [csrf_token() => $hash]);
    }

    private function draft(array $changes = []): array
    {
        return $changes + ['id' => str_repeat('c', 32), 'revision_code' => str_repeat('B', 32), 'created_at' => time(), 'last_activity' => time(), 'max_step' => 1, 'company' => [], 'products' => [[]], 'documents' => []];
    }

    public function testFailedSaveKeepsTheVersionTheAdminOpened(): void
    {
        $this->db->table('vendor_applications')->where('id', $this->application)->update(['version' => 5]);
        $path = 'admin/pengajuan-vendor/edit/' . $this->application;
        // The admin opened version 4; someone else saved version 5 since then.
        $result = $this->submitAs('super_admin', $path, ['version' => '4', 'company' => $this->company()]);
        $result->assertStatus(422);
        $this->assertStringContainsString('name="version" value="4"', $result->response()->getBody());
        $this->assertStringNotContainsString('name="version" value="5"', $result->response()->getBody());
    }

    public function testNibAndNpwpFormats(): void
    {
        foreach (['', '1234567890123', '1234 5678 90123'] as $nib) {
            $this->assertArrayNotHasKey('nib', VendorForm::companyErrors(['nib' => $nib] + $this->company()), $nib);
        }
        foreach (['belum ada', '123', '12345678901234'] as $nib) {
            $this->assertArrayHasKey('nib', VendorForm::companyErrors(['nib' => $nib] + $this->company()), $nib);
        }
        foreach (['', '01.234.567.8-901.000', '3509012345678901'] as $npwp) {
            $this->assertArrayNotHasKey('npwp', VendorForm::companyErrors(['npwp' => $npwp] + $this->company()), $npwp);
        }
        foreach (['abc', '12345', '12345678901234567'] as $npwp) {
            $this->assertArrayHasKey('npwp', VendorForm::companyErrors(['npwp' => $npwp] + $this->company()), $npwp);
        }
    }

    public function testDraftExpiryFollowsActivityWithAnAbsoluteLimit(): void
    {
        $active = $this->draft(['created_at' => time() - 10800, 'last_activity' => time() - 60]);
        $this->withSession(['vendor_application_draft' => $active])->get('pengajuan-vendor/tahap/1')->assertStatus(200);
        foreach ([['last_activity' => time() - 7300, 'created_at' => time() - 7300], ['created_at' => time() - 43300]] as $expired) {
            $this->withSession(['vendor_application_draft' => $this->draft($expired)])->get('pengajuan-vendor/tahap/1')->assertRedirectTo(url_to('public.vendor'));
        }
    }

    public function testStartingDraftsIsLimitedAndBotsAreIgnored(): void
    {
        $start = function (array $data = []) {
            $_SESSION = [];
            $token = [csrf_token() => csrf_hash()];

            return $this->withSession($token)->post('pengajuan-vendor/mulai', $token + $data);
        };
        $start(['situs_tambahan' => 'http://spam.test'])->assertSessionMissing('vendor_application_draft');
        for ($i = 0; $i < config(VendorPortal::class)->draftsPerHour; $i++) {
            $start()->assertSessionHas('vendor_application_draft');
        }
        $start()->assertSessionMissing('vendor_application_draft');
    }

    public function testAbandonedStagingIsPrunedButRecentFilesStay(): void
    {
        $old = WRITEPATH . 'uploads/staging/' . bin2hex(random_bytes(16));
        $recent = WRITEPATH . 'uploads/staging/' . bin2hex(random_bytes(16));
        foreach ([$old, $recent] as $folder) {
            mkdir($folder, 0700, true);
            file_put_contents($folder . '/' . str_repeat('a', 32) . '.pdf', '%PDF-');
        }
        touch($old, time() - 90000);
        $files = new VendorFiles(config(VendorPortal::class));
        $files->pruneOccasionally();
        $this->assertDirectoryDoesNotExist($old);
        $this->assertDirectoryExists($recent);
        $files->discardDraft(basename($recent));
    }

    public function testOnlySuperAdminCanRenewRevisionCode(): void
    {
        $path = 'admin/pengajuan-vendor/kode-revisi/' . $this->application;
        foreach (['reviewer', 'content_editor'] as $role) {
            $this->submitAs($role, $path, ['version' => '1'])->assertStatus(403);
        }
        $this->submitAs('super_admin', $path, ['version' => '9']);
        $this->assertTrue(password_verify(str_repeat('A', 32), $this->db->table('vendor_applications')->where('id', $this->application)->get()->getRow()->revision_code_hash));

        $this->submitAs('super_admin', $path, ['version' => '1'])->assertStatus(303);
        $code = $_SESSION['manual_vendor_receipt']['revision_code'];
        $row = $this->db->table('vendor_applications')->where('id', $this->application)->get()->getRowArray();
        $this->assertTrue(password_verify($code, $row['revision_code_hash']));
        $this->assertFalse(password_verify(str_repeat('A', 32), $row['revision_code_hash']));
        $this->assertSame([2, 2], [(int) $row['version'], (int) $row['access_version']]);
        $log = $this->db->table('admin_activity_logs')->where('action', 'renew_revision_code')->get()->getRowArray();
        $this->assertStringNotContainsString($code, $log['summary']);
    }

    public function testEmailIsOptionalAndNeverContainsTheRevisionCode(): void
    {
        $mailer = new class (config(\Config\Email::class)) extends Email {
            public array $sent = [];

            public function send($autoClear = true)
            {
                $this->sent[] = [$this->recipients, $this->body];

                return true;
            }
        };
        Services::injectMock('email', $mailer);
        $notifier = new VendorNotifier($this->db);
        config(\Config\Email::class)->fromEmail = '';
        $notifier->submitted($this->registration);
        $this->assertSame([], $mailer->sent);

        config(\Config\Email::class)->fromEmail = 'website@example.test';
        config(VendorPortal::class)->notifyEmail = 'admin@example.test';
        $notifier->submitted($this->registration);
        $notifier->statusChanged($this->application, 'Catatan uji');
        $this->assertCount(3, $mailer->sent);
        $this->assertStringContainsString($this->registration, $mailer->sent[0][1]);
        $this->assertStringContainsString('Catatan uji', $mailer->sent[2][1]);
    }

    public function testLargePhotosAreReducedAndSmallOnesStayIdentical(): void
    {
        $path = WRITEPATH . 'cache/audit-photo-' . bin2hex(random_bytes(4)) . '.jpg';
        $large = imagecreatetruecolor(3000, 2000);
        imagefilledrectangle($large, 0, 0, 1500, 2000, imagecolorallocate($large, 185, 24, 48));
        imagejpeg($large, $path, 95);
        $this->assertTrue((new ImageOptimizer())->shrink($path));
        $this->assertSame([1920, 1280], array_slice(getimagesize($path), 0, 2));
        $before = md5_file($path);
        $this->assertFalse((new ImageOptimizer())->shrink($path));
        $this->assertSame($before, md5_file($path));
        $this->assertFileDoesNotExist($path . '.tmp');
        unlink($path);
    }

    public function testPublicPagesAreSearchableAndPrivatePagesAreNot(): void
    {
        foreach (['/', 'promo', 'tentang', 'layanan', 'pengajuan-vendor', 'kebijakan-privasi'] as $path) {
            Services::resetSingle('response');
            Services::resetSingle('renderer');
            $result = $this->withSession([])->get($path);
            $result->assertStatus(200);
            $this->assertStringContainsString('<meta name="description" content="', $result->response()->getBody(), $path);
            $this->assertStringContainsString('<link rel="canonical"', $result->response()->getBody(), $path);
            $this->assertSame('', $result->response()->getHeaderLine('X-Robots-Tag'), $path);
        }
        foreach (['cek-status', 'admin/login'] as $path) {
            $this->assertStringContainsString('noindex', $this->withSession([])->get($path)->response()->getHeaderLine('X-Robots-Tag'), $path);
        }
        $this->assertStringContainsString(url_to('public.privacy'), $this->get('sitemap.xml')->response()->getBody());
        $this->assertStringContainsString('Sitemap: ', $this->get('robots.txt')->response()->getBody());
    }
}
