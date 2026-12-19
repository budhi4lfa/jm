<?php

use App\Database\Seeds\ContentSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/** Tombol pada banner Layanan dan banner pengganti Promo mengikuti isian admin. */
final class BannerButtonTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;

    private function addSection(string $section, string $label, string $url): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('homepage_contents')->insert(['section_key' => $section, 'item_key' => 'main', 'title' => 'Banner ' . $section,
            'body' => 'Isi banner', 'cta_label' => $label, 'cta_url' => $url, 'display_order' => 0, 'is_active' => 1,
            'created_at' => $now, 'updated_at' => $now]);
    }

    public function testEmptyButtonFieldsKeepTheDefaultButtons(): void
    {
        $this->addSection('services_hero', '', '');
        $html = $this->get('layanan')->getBody();
        $this->assertMatchesRegularExpression('#href="\#daftar-layanan">Lihat layanan</a>#', $html);
        $html = $this->get('promo')->getBody();
        $this->assertStringContainsString('href="#promo-aktif">Jelajahi', $html);
    }

    public function testServicesAndPromoBannerButtonsUseTheSavedTextAndLocalTarget(): void
    {
        $this->addSection('services_hero', 'Daftar <Vendor>', '/pengajuan-vendor');
        $this->addSection('promo_hero', 'Ajukan Sekarang', '/pengajuan-vendor');
        $html = $this->get('layanan')->getBody();
        $this->assertStringContainsString('Daftar &lt;Vendor&gt;</a>', $html);
        $this->assertStringContainsString('/pengajuan-vendor">Daftar', $html);
        $html = $this->get('promo')->getBody();
        $this->assertStringContainsString('/pengajuan-vendor">Ajukan Sekarang', $html);
    }

    public function testExternalTargetsAreIgnored(): void
    {
        $this->addSection('services_hero', 'Luar', 'https://contoh.test');
        $html = $this->get('layanan')->getBody();
        $this->assertStringNotContainsString('contoh.test', $html);
        $this->assertStringContainsString('href="#daftar-layanan">Luar</a>', $html);
    }
}
