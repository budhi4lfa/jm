<?php

use App\Database\Seeds\ContentSeeder;
use App\Models\AdminVendorModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class VendorRecapTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private array $roles = [];
    private int $company;
    private string $now = '2026-12-18 08:00:00';

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        foreach (['super_admin', 'reviewer', 'content_editor'] as $role) {
            $this->db->table('admins')->insert(['name' => 'Petugas ' . $role, 'email' => $role . '@recap.test', 'role' => $role, 'password_hash' => 'unused', 'is_active' => 1, 'created_at' => $this->now, 'updated_at' => $this->now]);
            $this->roles[$role] = (int) $this->db->insertID();
        }
        $this->db->table('companies')->insert([
            'name' => 'CV Rekap <script>alert(1)</script>', 'business_type' => 'Pangan', 'legal_form' => 'CV', 'address' => 'Alamat uji',
            'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates', 'postal_code' => '68131',
            'contact_name' => 'Siti Rekap', 'contact_title' => 'Pemilik', 'phone' => '081234567890', 'email' => 'vendor@recap.test',
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
        $this->company = (int) $this->db->insertID();
        foreach ([
            ['SEBELUM', 'pending_review', '2026-12-17 16:59:59', false],
            ['AWAL', 'approved', '2026-12-17 17:00:00', false],
            ['AKHIR', 'approved', '2026-12-18 16:59:59', false],
            ['SESUDAH', 'approved', '2026-12-18 17:00:00', false],
            ['TOLAK', 'rejected', '2026-12-18 08:00:00', false],
            ['REVISI', 'needs_revision', '2026-12-18 09:00:00', false],
            ['ARSIP', 'in_review', '2026-12-18 10:00:00', true],
        ] as [$name, $status, $submitted, $archived]) {
            $this->application($name, $status, $submitted, $archived);
        }
    }

    private function application(string $name, string $status = 'approved', string $submitted = '2026-12-18 08:00:00', bool $archived = false): void
    {
        $company = $this->db->table('companies')->where('id', $this->company)->get()->getRowArray();
        unset($company['id']);
        $this->db->table('companies')->insert($company);
        $companyId = (int) $this->db->insertID();
        $this->db->table('vendor_applications')->insert([
            'company_id' => $companyId, 'registration_number' => 'JM-REKAP-' . $name,
            'submission_key_hash' => hash('sha256', $name), 'revision_code_hash' => 'PRIVATE_RECAP_SECRET',
            'status' => $status, 'submitted_at' => $submitted, 'consented_at' => $submitted, 'deleted_at' => $archived ? $this->now : null,
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
    }

    private function auth(string $role): self
    {
        return $this->withSession(['jembermart_admin_auth' => [
            'id' => $this->roles[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600,
        ]]);
    }

    private function recapRows(string $html): array
    {
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        $rows = (new DOMXPath($dom))->query('//tbody[@data-recap-rows]/tr');
        return iterator_to_array($rows);
    }

    public function testDefaultRecapCountsEveryActiveStatusAndDoesNotExposePrivateFields(): void
    {
        $before = $this->db->table('vendor_applications')->orderBy('id')->get()->getResultArray();
        $response = $this->auth('super_admin')->get('admin/pengajuan-vendor/rekap');
        $response->assertStatus(200);
        $html = $response->getBody();
        $this->assertCount(6, $this->recapRows($html));
        $this->assertStringContainsString('CV Rekap &lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('JM-REKAP-ARSIP', $html);
        $this->assertStringNotContainsString('PRIVATE_RECAP_SECRET', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('data-recap-total>6<', $html);
        $this->assertStringContainsString('data-recap-count="approved">3<', $html);
        $this->assertStringContainsString('data-recap-count="in_review">0<', $html);
        $this->assertStringContainsString('private, no-store', $response->response()->getHeaderLine('Cache-Control'));
        $this->assertSame('DENY', $response->response()->getHeaderLine('X-Frame-Options'));
        $this->assertSame($before, $this->db->table('vendor_applications')->orderBy('id')->get()->getResultArray());
        $this->assertSame(1, $this->db->table('admin_activity_logs')->where('action', 'view_vendor_recap')->countAllResults());
    }

    public function testStatusAndInclusiveDatesUseSubmissionTimeInWib(): void
    {
        $filters = ['status' => 'approved', 'from' => '2026-12-18', 'to' => '2026-12-18'];
        $html = $this->auth('reviewer')->get('admin/pengajuan-vendor/rekap', $filters)->getBody();
        $this->assertCount(2, $this->recapRows($html));
        foreach (['JM-REKAP-AWAL', 'JM-REKAP-AKHIR', '18/12/2026 00:00 WIB', '18/12/2026 23:59 WIB', '18/12/2026 sampai 18/12/2026'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        foreach (['JM-REKAP-SEBELUM', 'JM-REKAP-SESUDAH', 'JM-REKAP-TOLAK', 'JM-REKAP-REVISI', 'JM-REKAP-ARSIP'] as $text) {
            $this->assertStringNotContainsString($text, $html);
        }
        $this->assertStringContainsString('data-recap-count="approved">2<', $html);
        $this->assertStringContainsString('data-recap-count="rejected">0<', $html);
        $listing = (new AdminVendorModel($this->db))->listing($filters + ['q' => ''], 1);
        $this->assertSame(2, $listing['total']);
        $this->assertSame(['JM-REKAP-AKHIR', 'JM-REKAP-AWAL'], array_column($listing['rows'], 'registration_number'));
    }

    public function testRecapIncludesMatchesBeyondTheFirstListPage(): void
    {
        for ($i = 1; $i <= 18; $i++) {
            $this->application('EXTRA-' . $i);
        }
        $html = $this->auth('super_admin')->get('admin/pengajuan-vendor/rekap', ['status' => 'approved', 'from' => '2026-12-18', 'to' => '2026-12-18', 'page' => '2'])->getBody();
        $this->assertCount(20, $this->recapRows($html));
        $this->assertStringContainsString('JM-REKAP-EXTRA-18', $html);
        $this->assertStringContainsString('JM-REKAP-AWAL', $html);
        $this->assertStringContainsString('data-recap-total>20<', $html);
    }

    public function testOpenEndedDatesSearchAndEmptyResultsAreSupported(): void
    {
        $html = $this->auth('super_admin')->get('admin/pengajuan-vendor/rekap', ['from' => '2026-12-19'])->getBody();
        $this->assertCount(1, $this->recapRows($html));
        $this->assertStringContainsString('JM-REKAP-SESUDAH', $html);
        $html = $this->auth('super_admin')->get('admin/pengajuan-vendor/rekap', ['to' => '2026-12-17'])->getBody();
        $this->assertCount(1, $this->recapRows($html));
        $this->assertStringContainsString('JM-REKAP-SEBELUM', $html);
        $html = $this->auth('super_admin')->get('admin/pengajuan-vendor/rekap', ['q' => 'AKHIR'])->getBody();
        $this->assertCount(1, $this->recapRows($html));
        $this->assertStringContainsString('Kata kunci pencarian', $html);
        $html = $this->auth('super_admin')->get('admin/pengajuan-vendor/rekap', ['from' => '2027-01-01'])->getBody();
        $this->assertCount(0, $this->recapRows($html));
        $this->assertStringContainsString('Tidak ada pengajuan yang sesuai', $html);
        $this->assertStringContainsString('data-recap-total>0<', $html);
    }

    public function testInvalidFiltersNeverGenerateAnUnfilteredReport(): void
    {
        foreach ([['from' => '2026-12-20', 'to' => '2026-12-18'], ['from' => '2026-02-30'], ['from' => "2026\0-12-18"], ['status' => 'unknown'], ['status' => ['approved']], ['q' => ['x']], ['arsip' => 'unknown']] as $filters) {
            $response = $this->auth('super_admin')->get('admin/pengajuan-vendor/rekap', $filters);
            $response->assertStatus(422);
            $html = $response->getBody();
            $this->assertStringContainsString('Perbaiki filter laporan', $html);
            $this->assertStringContainsString('data-report-print disabled', $html);
            $this->assertStringNotContainsString('data-recap-total', $html);
            $this->assertCount(0, $this->recapRows($html));
        }
        $this->assertSame(0, $this->db->table('admin_activity_logs')->where('action', 'view_vendor_recap')->countAllResults());
    }

    public function testArchiveAndReportPermissionsAreEnforcedAtTheRoute(): void
    {
        $this->withSession([])->get('admin/pengajuan-vendor/rekap')->assertRedirectTo(url_to('admin.login'));
        $this->auth('content_editor')->get('admin/pengajuan-vendor/rekap')->assertStatus(403);
        $this->auth('reviewer')->get('admin/pengajuan-vendor/rekap')->assertStatus(200);
        $this->auth('reviewer')->get('admin/pengajuan-vendor/rekap', ['arsip' => '1'])->assertStatus(403);
        $html = $this->auth('super_admin')->get('admin/pengajuan-vendor/rekap', ['arsip' => '1'])->getBody();
        $this->assertCount(1, $this->recapRows($html));
        $this->assertStringContainsString('JM-REKAP-ARSIP', $html);
        $this->assertStringNotContainsString('JM-REKAP-AWAL', $html);
    }

    public function testListLinksPreserveAppliedFiltersAndArchiveScope(): void
    {
        $filters = ['status' => 'in_review', 'from' => '2026-12-18', 'to' => '2026-12-18', 'arsip' => '1'];
        $html = html_entity_decode($this->auth('super_admin')->get('admin/pengajuan-vendor', $filters)->getBody(), ENT_QUOTES, 'UTF-8');
        $this->assertStringContainsString(url_to('admin.vendor.recap') . '?status=in_review&from=2026-12-18&to=2026-12-18&arsip=1', $html);
        $this->assertStringContainsString('Laporan rekap', $html);
    }
}
