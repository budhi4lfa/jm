<?php

use App\Database\Seeds\ContentSeeder;
use App\Models\AdminActivityModel;
use App\Models\AdminContentModel;
use App\Models\AdminDashboardModel;
use App\Models\AdminVendorModel;
use App\Models\ContactMessageModel;
use App\Services\AdminContent;
use App\Services\SiteTimezone;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class SiteTimezoneTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private array $admins = [];
    private string $now = '2026-12-18 16:00:00';

    protected function setUp(): void
    {
        parent::setUp();
        \Config\Services::resetSingle('siteTimezone');
        helper(['form', 'url', 'public_site']);
        foreach (['super_admin', 'content_editor', 'reviewer'] as $role) {
            $this->db->table('admins')->insert(['name' => $role, 'email' => $role . '@timezone.test', 'role' => $role,
                'password_hash' => 'unused', 'is_active' => 1, 'created_at' => $this->now, 'updated_at' => $this->now]);
            $this->admins[$role] = (int) $this->db->insertID();
        }
    }

    protected function tearDown(): void
    {
        \Config\Services::resetSingle('siteTimezone');
        parent::tearDown();
    }

    private function auth(string $role = 'super_admin'): self
    {
        return $this->withSession([csrf_token() => csrf_hash(), 'jembermart_admin_auth' => [
            'id' => $this->admins[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600,
        ]]);
    }

    private function selectZone(string $code): void
    {
        $service = service('siteTimezone');
        $service->save($code, (int) ($service->row()['record_version'] ?? 0), $this->admins['super_admin']);
    }

    private function application(string $name, string $submitted): int
    {
        $this->db->table('companies')->insert(['name' => $name, 'business_type' => 'Pangan', 'legal_form' => 'CV',
            'address' => 'Alamat uji', 'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates',
            'postal_code' => '68131', 'contact_name' => 'Siti', 'contact_title' => 'Pemilik', 'phone' => '081234567890',
            'email' => 'vendor@timezone.test', 'created_at' => $this->now, 'updated_at' => $this->now]);
        $this->db->table('vendor_applications')->insert(['company_id' => $this->db->insertID(), 'registration_number' => 'JM-TZ-' . $name,
            'submission_key_hash' => hash('sha256', $name), 'revision_code_hash' => 'secret', 'status' => 'approved',
            'submitted_at' => $submitted, 'consented_at' => $submitted, 'created_at' => $this->now, 'updated_at' => $this->now]);
        return (int) $this->db->insertID();
    }

    public function testOnlySuperAdminCanOpenAndSaveTheGlobalSetting(): void
    {
        $this->withSession([])->get('admin/pengaturan-waktu')->assertRedirectTo(url_to('admin.login'));
        foreach (['content_editor', 'reviewer'] as $role) {
            $this->auth($role)->get('admin/pengaturan-waktu')->assertStatus(403);
            $this->auth($role)->post('admin/pengaturan-waktu', ['timezone' => 'WIT', 'record_version' => '0', csrf_token() => csrf_hash()])->assertStatus(403);
            $this->auth($role)->get('admin')->assertDontSee('Pengaturan Waktu');
        }
        $page = $this->auth()->get('admin/pengaturan-waktu');
        $page->assertStatus(200);
        $page->assertSee('Zona waktu website');
        $this->assertSame('WIB', jm_timezone_code());
        $this->auth()->post('admin/pengaturan-waktu', ['timezone' => 'WITA', 'record_version' => '0', csrf_token() => csrf_hash()])->assertStatus(303);
        $this->assertSame('WITA', jm_timezone_code());
        $this->assertSame('Asia/Makassar', jm_timezone()->getName());
        $this->assertSame(1, $this->db->table('admin_activity_logs')->where('action', 'update_timezone')->countAllResults());
    }

    public function testWhitelistConcurrentChangesAndReservedCmsRecord(): void
    {
        foreach (['UTC', 'Asia/Jakarta', 'wit', '<script>', ['WIT'], null] as $invalid) {
            $this->auth()->post('admin/pengaturan-waktu', ['timezone' => $invalid, 'record_version' => '0', csrf_token() => csrf_hash()])->assertStatus(422);
        }
        $this->assertNull(service('siteTimezone')->row());
        $this->selectZone('WITA');
        $this->auth()->post('admin/pengaturan-waktu', ['timezone' => 'WIT', 'record_version' => '0', csrf_token() => csrf_hash()])->assertStatus(422);
        $this->assertSame('WITA', jm_timezone_code());
        $this->selectZone('WIT');
        $row = service('siteTimezone')->row();
        $this->assertSame(2, (int) $row['record_version']);
        $this->auth('content_editor')->get('admin/homepage/bagian')->assertDontSee('Pengaturan zona waktu website');
        $model = new AdminContentModel($this->db);
        $this->assertNull($model->record('homepage', (int) $row['id']));
        $this->assertSame([], $model->records('homepage', [(int) $row['id']]));
        $this->db->table('homepage_contents')->where('id', $row['id'])->update(['body' => '{"timezone":"invalid"}']);
        \Config\Services::resetSingle('siteTimezone');
        $this->assertSame('WIB', jm_timezone_code());
    }

    public function testDatesAndReportsUseTheSelectedZoneWithoutChangingUtcRecords(): void
    {
        $id = $this->application('LAPORAN', $this->now);
        $before = $this->db->table('vendor_applications')->where('id', $id)->get()->getRowArray();
        foreach (['WIB' => '18/12/2026 23:00 WIB', 'WITA' => '19/12/2026 00:00 WITA', 'WIT' => '19/12/2026 01:00 WIT'] as $code => $expected) {
            $this->selectZone($code);
            $this->assertSame($expected, jm_datetime($this->now));
            foreach (['admin/pengajuan-vendor', 'admin/pengajuan-vendor/detail/' . $id,
                'admin/pengajuan-vendor/detail/' . $id . '/laporan', 'admin/pengajuan-vendor/rekap', 'admin'] as $path) {
                $result = $this->auth()->get($path);
                $result->assertStatus(200);
                $this->assertStringContainsString($expected, $result->getBody(), $path);
            }
            $this->withSession(['vendor_tracking_access' => ['application_id' => $id, 'access_version' => 1, 'expires_at' => time() + 3600]])
                ->get('cek-status')->assertSee($expected);
        }
        $this->assertSame($before, $this->db->table('vendor_applications')->where('id', $id)->get()->getRowArray());
    }

    public function testDateFiltersIncludeExactlyTheSelectedLocalDayForEveryZone(): void
    {
        foreach (SiteTimezone::ZONES as $code => [$zone]) {
            $this->selectZone($code);
            $start = new DateTimeImmutable('2026-12-18 00:00:00', new DateTimeZone($zone));
            foreach ([-1, 0, 86399, 86400] as $offset) {
                $stamp = $start->modify(($offset >= 0 ? '+' : '') . $offset . ' seconds')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                $name = $code . '-' . $offset;
                $this->application($name, $stamp);
                $this->db->table('contact_messages')->insert(['name' => $name, 'email' => 'qa@example.test', 'message' => 'Uji', 'status' => 'unread', 'created_at' => $stamp, 'updated_at' => $stamp]);
                $this->db->table('admin_activity_logs')->insert(['admin_id' => $this->admins['super_admin'], 'action' => 'test', 'entity_type' => 'test', 'entity_id' => 0, 'summary' => $name, 'created_at' => $stamp, 'updated_at' => $stamp]);
            }
            $filters = ['q' => $code . '-', 'status' => '', 'from' => '2026-12-18', 'to' => '2026-12-18'];
            $vendor = new AdminVendorModel($this->db);
            $this->assertSame(2, $vendor->listing($filters, 1)['total']);
            $this->assertSame(2, $vendor->recap($filters)['total']);
            $this->assertSame(2, (new ContactMessageModel($this->db))->listing($filters, 1)['total']);
            $this->assertSame(2, (new AdminActivityModel($this->db))->total($filters));
            $html = $this->auth()->get('admin/pengajuan-vendor/rekap', $filters)->getBody();
            $this->assertStringContainsString('18/12/2026 00:00 ' . $code, $html);
            $this->assertStringContainsString('18/12/2026 23:59 ' . $code, $html);
            $this->assertStringContainsString('Periode tanggal pengajuan (' . $code . ')', $html);
        }
    }

    public function testPromoEditingKeepsItsInstantAndRejectsAFormFromAnOldZone(): void
    {
        $this->db->table('promos')->insert(['title' => 'Promo zona', 'slug' => 'promo-zona', 'description' => 'Uji jadwal',
            'banner_key' => 'missing.png', 'starts_at' => $this->now, 'ends_at' => '2026-12-19 16:00:00',
            'is_active' => 1, 'created_at' => $this->now, 'updated_at' => $this->now]);
        $id = (int) $this->db->insertID();
        $old = $this->db->table('promos')->where('id', $id)->get()->getRowArray();
        $service = new AdminContent($this->db);
        $input = ['title' => 'Promo zona', 'slug' => 'promo-zona', 'description' => 'Uji jadwal', 'terms' => '',
            'starts_at' => '2026-12-19T01:00', 'ends_at' => '2026-12-20T01:00', 'display_order' => '0', 'is_active' => '1',
            'input_timezone' => 'WIT', 'record_version' => '1'];
        $this->selectZone('WIT');
        $html = $this->auth('content_editor')->get('admin/promo/edit/' . $id)->getBody();
        $this->assertStringContainsString('value="2026-12-19T01:00"', $html);
        $this->assertStringContainsString('mulai promo (WIT)', $html);
        [$data, $errors] = $service->validate('promo', $input, $old);
        $this->assertSame([], $errors);
        $this->assertSame($old['starts_at'], $data['starts_at']);
        $this->assertSame($old['ends_at'], $data['ends_at']);
        $this->auth('content_editor')->post('admin/promo/edit/' . $id, $input + [csrf_token() => csrf_hash()])->assertStatus(303);
        $this->selectZone('WITA');
        $input['record_version'] = '2';
        $response = $this->auth('content_editor')->post('admin/promo/edit/' . $id, $input + [csrf_token() => csrf_hash()]);
        $response->assertStatus(422);
        $response->assertSee('Zona waktu website telah berubah');
        $this->assertStringContainsString('mulai promo (WIT)', $response->getBody());
        $this->assertStringContainsString('value="2026-12-19T01:00"', $response->getBody());
        $current = $this->db->table('promos')->where('id', $id)->get()->getRowArray();
        $this->assertSame($old['starts_at'], $current['starts_at']);
        $this->assertSame($old['ends_at'], $current['ends_at']);
        $this->assertSame(2, (int) $current['record_version']);
    }

    public function testPublicPromoPeriodAndDaysRemainingUseTheLocalCalendar(): void
    {
        $promo = ['starts_at' => '2026-12-18 16:00:00', 'ends_at' => '2026-12-18 16:30:00'];
        $clock = new DateTimeImmutable('2026-12-18 15:00:00', new DateTimeZone('UTC'));
        $this->assertSame('18 Des 2026', jm_promo_period($promo));
        $this->assertSame('Berakhir hari ini', jm_promo_remaining($promo['ends_at'], $clock)['label']);
        foreach (['WITA', 'WIT'] as $code) {
            $this->selectZone($code);
            $this->assertSame('19 Des 2026', jm_promo_period($promo));
            $this->assertSame($code === 'WITA' ? 'Berakhir besok' : 'Berakhir hari ini', jm_promo_remaining($promo['ends_at'], $clock)['label']);
        }
    }

    public function testMonthlyDashboardUsesTheGlobalZoneAtMonthBoundaries(): void
    {
        $local = new DateTimeImmutable('first day of this month', new DateTimeZone('Asia/Jayapura'));
        $stamp = $local->setTime(0, 30)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $this->application('BATAS-BULAN', $stamp);
        $model = new AdminDashboardModel($this->db);
        $this->selectZone('WIB');
        $wib = $model->monthlyApplications();
        $this->assertSame(1, $wib[4]['count']);
        $this->assertSame(0, $wib[5]['count']);
        $this->selectZone('WIT');
        $wit = $model->monthlyApplications();
        $this->assertSame(0, $wit[4]['count']);
        $this->assertSame(1, $wit[5]['count']);
    }
}
