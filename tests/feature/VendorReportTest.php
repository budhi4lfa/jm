<?php

use App\Database\Seeds\ContentSeeder;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class VendorReportTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private array $roles = [];
    private int $application;
    private int $product;
    private int $photo;
    private int $identityFile;
    private string $now = '2026-12-01 03:00:00';

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        foreach (['super_admin', 'reviewer', 'content_editor'] as $role) {
            $this->db->table('admins')->insert(['name' => 'Petugas ' . $role, 'email' => $role . '@report.test', 'role' => $role, 'password_hash' => 'unused', 'is_active' => 1, 'created_at' => $this->now, 'updated_at' => $this->now]);
            $this->roles[$role] = (int) $this->db->insertID();
        }
        $this->db->table('companies')->insert([
            'name' => 'CV Pangan <script>alert(1)</script>', 'business_type' => 'Pangan', 'legal_form' => 'CV',
            'address' => "Jalan Contoh 12\nKaliwates", 'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates', 'postal_code' => '68131',
            'contact_name' => 'Siti Uji', 'contact_title' => 'Pemilik', 'phone' => '081234567890', 'email' => 'vendor@report.test',
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
        $this->db->table('vendor_applications')->insert([
            'company_id' => $this->db->insertID(), 'registration_number' => 'JM-' . str_repeat('F', 24),
            'submission_key_hash' => hash('sha256', 'report-test'), 'revision_code_hash' => 'PRIVATE_ACCESS_SECRET',
            'status' => 'approved', 'submitted_at' => $this->now, 'consented_at' => $this->now, 'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
        $this->application = (int) $this->db->insertID();
        $this->db->table('vendor_products')->insert([
            'application_id' => $this->application, 'category_id' => $this->db->table('product_categories')->get()->getRowArray()['id'],
            'name' => 'Keripik & Sambal', 'description' => "Deskripsi asli\nBaris kedua", 'brand' => 'Merek Uji',
            'offer_price' => '12500.50', 'unit' => 'pak', 'supply_capacity' => '100 pak per bulan', 'additional_info' => 'Simpan di tempat sejuk.',
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
        $this->product = (int) $this->db->insertID();
        $this->photo = $this->document('product_photo', 'photo-active.png', $this->product);
        $this->identityFile = $this->document('ktp', 'identitas-terdaftar.pdf');
        $this->db->table('application_status_histories')->insert([
            'application_id' => $this->application, 'admin_id' => $this->roles['super_admin'], 'actor_type' => 'admin',
            'previous_status' => 'in_review', 'new_status' => 'approved', 'public_note' => 'Persyaratan sesuai. <b>Terima kasih.</b>',
            'internal_note' => 'PRIVATE_INTERNAL_NOTE', 'revision_targets' => null, 'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
    }

    private function document(string $type, string $name, ?int $product = null, ?string $retiredAt = null): int
    {
        $this->db->table('vendor_documents')->insert([
            'application_id' => $this->application, 'vendor_product_id' => $product, 'document_type' => $type,
            'storage_key' => str_repeat('a', 32) . '/' . md5($name) . '.png', 'original_name' => $name,
            'mime_type' => 'image/png', 'size_bytes' => 1024, 'retired_at' => $retiredAt,
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
        return (int) $this->db->insertID();
    }

    private function auth(string $role): self
    {
        return $this->withSession(['jembermart_admin_auth' => [
            'id' => $this->roles[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600,
        ]]);
    }

    private function path(): string
    {
        return 'admin/pengajuan-vendor/detail/' . $this->application . '/laporan';
    }

    public function testReportIsPrivateEscapesDataAndOmitsInternalNotesAndIdentityImages(): void
    {
        $response = $this->auth('super_admin')->get($this->path());
        $response->assertStatus(200);
        $html = $response->getBody();
        foreach (['Laporan Pengajuan Vendor', 'CV Pangan &lt;script&gt;alert(1)&lt;/script&gt;', 'Keripik &amp; Sambal', 'Rp12.500,50', '01/12/2026 10:00 WIB', 'Terunggah', 'identitas-terdaftar.pdf', 'Persyaratan sesuai. &lt;b&gt;Terima kasih.&lt;/b&gt;', 'Petugas super_admin', 'Cetak / Simpan PDF'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        foreach (['<script>alert(1)</script>', 'PRIVATE_INTERNAL_NOTE', 'PRIVATE_ACCESS_SECRET', 'class="admin-sidebar"', 'Catatan internal', 'supersedes_id', '/dokumen/' . $this->identityFile . '?preview=1'] as $private) {
            $this->assertStringNotContainsString($private, $html);
        }
        $this->assertStringContainsString('/dokumen/' . $this->photo . '?preview=1', $html);
        $this->assertStringContainsString('private, no-store', $response->response()->getHeaderLine('Cache-Control'));
        $this->assertSame('DENY', $response->response()->getHeaderLine('X-Frame-Options'));
        $this->assertStringContainsString('noindex', $response->response()->getHeaderLine('X-Robots-Tag'));
    }

    public function testReportUsesOnlyCurrentProductsAndDocuments(): void
    {
        $retired = $this->document('product_photo', 'retired-photo.png', $this->product, $this->now);
        $this->document('nib', 'retired-nib.pdf', null, $this->now);
        $html = $this->auth('reviewer')->get($this->path())->getBody();
        $this->assertStringContainsString('/dokumen/' . $this->photo . '?preview=1', $html);
        $this->assertStringNotContainsString('/dokumen/' . $retired . '?preview=1', $html);
        $this->assertStringNotContainsString('retired-nib.pdf', $html);
        $this->db->table('vendor_products')->where('id', $this->product)->update(['removed_at' => $this->now]);
        $html = $this->auth('super_admin')->get($this->path())->getBody();
        $this->assertStringNotContainsString('Keripik &amp; Sambal', $html);
        $this->assertStringContainsString('Belum ada produk atau layanan aktif', $html);
        $this->assertStringNotContainsString('/dokumen/' . $this->photo . '?preview=1', $html);
    }

    public function testReportDoesNotChangeTheApplicationAndOpeningItIsAudited(): void
    {
        $before = $this->db->table('vendor_applications')->where('id', $this->application)->get()->getRowArray();
        $historyCount = $this->db->table('application_status_histories')->countAllResults();
        $this->auth('reviewer')->get($this->path())->assertStatus(200);
        $this->assertSame($before, $this->db->table('vendor_applications')->where('id', $this->application)->get()->getRowArray());
        $this->assertSame($historyCount, $this->db->table('application_status_histories')->countAllResults());
        $audit = $this->db->table('admin_activity_logs')->where('action', 'view_vendor_report')->get()->getRowArray();
        $this->assertSame($this->roles['reviewer'], (int) $audit['admin_id']);
        $this->assertSame($this->application, (int) $audit['entity_id']);
    }

    public function testOnlyVendorReadersCanOpenReports(): void
    {
        $this->withSession([])->get($this->path())->assertRedirectTo(url_to('admin.login'));
        $this->auth('content_editor')->get($this->path())->assertStatus(403);
        foreach (['super_admin', 'reviewer'] as $role) {
            $this->auth($role)->get($this->path())->assertStatus(200);
            $html = $this->auth($role)->get('admin/pengajuan-vendor/detail/' . $this->application)->getBody();
            $this->assertStringContainsString('target="_blank" rel="noopener"', $html);
            $this->assertStringContainsString(url_to('admin.vendor.report', $this->application), $html);
        }
    }

    public function testOnlySuperAdminCanOpenArchivedReports(): void
    {
        $this->db->table('vendor_applications')->where('id', $this->application)->update(['deleted_at' => $this->now]);
        $html = $this->auth('super_admin')->get($this->path())->getBody();
        $this->assertStringContainsString('Dalam Arsip', $html);
        $this->assertStringContainsString('Pengajuan diarsipkan pada 01/12/2026 10:00 WIB', $html);
        $this->expectException(PageNotFoundException::class);
        $this->auth('reviewer')->get($this->path());
    }

    public function testMissingApplicationDoesNotProduceAnEmptyReport(): void
    {
        $this->expectException(PageNotFoundException::class);
        $this->auth('super_admin')->get('admin/pengajuan-vendor/detail/999999/laporan');
    }

    public function testEmptyOptionalFieldsAndNoHistoryAreReadable(): void
    {
        $this->db->table('application_status_histories')->where('application_id', $this->application)->delete();
        $this->db->table('vendor_products')->where('id', $this->product)->update(['brand' => null, 'additional_info' => null, 'offer_price' => '0.00']);
        $html = $this->auth('super_admin')->get($this->path())->getBody();
        $this->assertStringContainsString('Merek: —', html_entity_decode($html, ENT_QUOTES, 'UTF-8'));
        $this->assertStringContainsString('Rp0,00', $html);
        $this->assertStringContainsString('Belum ada riwayat perubahan status.', $html);
        $this->assertStringContainsString('Belum diunggah', $html);
    }
}
