<?php

use App\Database\Seeds\ContentSeeder;
use App\Services\VendorForm;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\VendorPortal;

final class ServicesGuideTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
    }

    public function testAllGuideStagesAreReadOnlyAndDoNotCreateApplications(): void
    {
        $before = $this->db->table('vendor_applications')->countAllResults();
        foreach ([1, 2, 3, 4] as $step) {
            $result = $this->withSession([])->get('layanan?tahap=' . $step);
            $result->assertStatus(200);
            $html = html_entity_decode($result->getBody());
            $this->assertStringContainsString('Tahap ' . $step . ' dari 4', $html);
            $this->assertStringContainsString('data-vendor-guide', $html);
            $this->assertStringNotContainsString('<form', $html);
            $this->assertStringNotContainsString('draft_id', $html);
            $this->assertStringNotContainsString('data-vendor-form', $html);
            preg_match_all('/<(?:input|select|textarea)\b[^>]*>/', $html, $controls);
            $this->assertNotEmpty($controls[0]);
            foreach ($controls[0] as $control) {
                $this->assertStringContainsString(' disabled', $control);
                $this->assertStringNotContainsString(' name=', $control);
            }
            $definitions = match ($step) { 1 => VendorForm::COMPANY_FIELDS, 2 => VendorForm::PRODUCT_FIELDS, 3 => VendorPortal::DOCUMENTS, default => [] };
            foreach ($definitions as $definition) {
                $this->assertStringContainsString($definition['label'] ?? $definition[0], $html);
            }
            $this->assertNull(session()->get('vendor_application_draft'));
        }
        $this->assertSame($before, $this->db->table('vendor_applications')->countAllResults());
    }

    public function testGuideDoesNotExposeOrChangeAnExistingDraft(): void
    {
        $draft = ['id' => str_repeat('a', 32), 'revision_code' => 'PRIVATE_GUIDE_CODE', 'created_at' => time(), 'max_step' => 3,
            'company' => ['name' => 'PRIVATE_COMPANY_8317'], 'products' => [['name' => 'PRIVATE_PRODUCT_5921']], 'documents' => []];
        foreach ([1, 2, 3, 4] as $step) {
            $result = $this->withSession(['vendor_application_draft' => $draft])->get('layanan?tahap=' . $step);
            foreach (['PRIVATE_GUIDE_CODE', 'PRIVATE_COMPANY_8317', 'PRIVATE_PRODUCT_5921'] as $private) {
                $result->assertDontSee($private);
            }
            $this->assertSame($draft, session()->get('vendor_application_draft'));
        }
    }

    public function testOldLinksRedirectAndTheRealFormRemainsFillable(): void
    {
        $draft = ['id' => str_repeat('b', 32), 'revision_code' => str_repeat('C', 32), 'created_at' => time(), 'max_step' => 1,
            'company' => [], 'products' => [[]], 'documents' => []];
        $this->withSession(['vendor_application_draft' => $draft])->get('layanan/pengajuan/tahap/1')->assertRedirectTo(url_to('vendor.step', 1));
        $result = $this->withSession(['vendor_application_draft' => $draft])->get('pengajuan-vendor/tahap/1');
        $result->assertStatus(200);
        $html = html_entity_decode($result->getBody());
        $this->assertStringContainsString('data-vendor-form', $html);
        $this->assertMatchesRegularExpression('/<input\b[^>]*name="company\[name\]"[^>]*>/', $html);
        $this->assertStringNotContainsString('data-vendor-guide', $html);
        $this->withSession([])->get('layanan?tahap[]=4')->assertSee('Tahap 1 dari 4');
    }

    public function testTitlesMarkOneWordAndStayEscaped(): void
    {
        helper('public_site');
        $this->assertSame('<span class="title-marker">Layanan</span> Lengkap', jm_marked_title('Layanan Lengkap', 'layanan'));
        $this->assertSame('Promo <span class="title-marker">Aktif</span>', jm_marked_title('Promo Aktif', 'Mart'));
        $this->assertSame('', jm_marked_title(' '));
        $this->assertSame('A &amp; <span class="title-marker">&lt;b&gt;</span>', jm_marked_title('A & <b>'));
        $this->get('layanan')->assertSee('title-marker');
    }
}
