<?php

use App\Database\Seeds\ContentSeeder;
use App\Models\PublicContentModel;
use App\Services\AdminContent;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class PromoCarouselTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private array $admins = [];
    private function fields(array $replace = []): array
    {
        return array_replace(['title' => 'Banner uji', 'description' => 'Deskripsi sintetis', 'image_alt' => 'Gambar sintetis', 'background_mode' => 'auto',
            'gradient_start' => '', 'gradient_end' => '', 'gradient_angle' => '125', 'text_position' => 'left', 'button_label' => 'Jelajahi', 'button_target' => 'list',
            'promo_id' => '', 'display_order' => '1', 'is_active' => '1', 'record_version' => '1'], $replace);
    }
    protected function setUp(): void
    {
        parent::setUp(); helper(['form', 'url', 'public_site']); $now = gmdate('Y-m-d H:i:s');
        foreach (['super_admin', 'content_editor', 'reviewer'] as $role) {
            $this->db->table('admins')->insert(['name' => $role, 'email' => $role . '@carousel.test', 'role' => $role, 'password_hash' => password_hash('Test123!password', PASSWORD_DEFAULT, ['cost' => 4]), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $this->admins[$role] = (int) $this->db->insertID();
        }
    }
    private function send(string $role, string $path, array $fields): \CodeIgniter\Test\TestResponse
    {
        $hash = csrf_hash();
        return $this->withSession([csrf_token() => $hash, 'jembermart_admin_auth' => ['id' => $this->admins[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600]])->post($path, $fields + [csrf_token() => $hash]);
    }
    private function slide(): array { return $this->db->table('promo_slides')->get()->getRowArray(); }

    public function testCrudPermissionsAndStaleForms(): void
    {
        $path = 'admin/promo/banner-carousel';
        $this->send('reviewer', $path . '/tambah', $this->fields())->assertStatus(403);
        $this->send('content_editor', $path . '/tambah', $this->fields())->assertStatus(303);
        $row = $this->slide(); $this->assertSame('Banner uji', $row['title']);
        $this->db->table('promo_slides')->where('id', $row['id'])->update(['image_key' => 'missing.png']);
        $this->withSession(['jembermart_admin_auth' => ['id' => $this->admins['content_editor'], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600]])->get($path . '/edit/' . $row['id'])->assertStatus(200);
        $this->send('super_admin', $path . '/edit/' . $row['id'], $this->fields(['title' => 'Diubah', 'is_active' => '0']))->assertStatus(303);
        $this->send('content_editor', $path . '/edit/' . $row['id'], $this->fields())->assertStatus(422);
        $this->send('reviewer', $path . '/hapus/' . $row['id'], ['record_version' => '2'])->assertStatus(403);
        $this->send('content_editor', $path . '/hapus/' . $row['id'], ['record_version' => '2'])->assertStatus(303);
        $this->assertSame(0, $this->db->table('promo_slides')->countAllResults());
        $this->assertSame(3, $this->db->table('admin_activity_logs')->where('entity_type', 'promo_slides')->countAllResults());
    }
    public function testDraftPreviewEscapesAndDoesNotWrite(): void
    {
        $preview = $this->send('content_editor', 'admin/promo/banner-carousel/preview/0', $this->fields(['title' => '<script>Draf</script>', 'background_mode' => 'gradient', 'gradient_start' => '#fff0cc', 'gradient_end' => '#ffffff', 'gradient_angle' => '90', 'text_position' => 'right']));
        $preview->assertStatus(200); $html = json_decode($preview->getJSON(), true)['html'];
        $this->assertStringContainsString('&lt;script&gt;Draf&lt;/script&gt;', $html);
        $this->assertStringContainsString('linear-gradient(90deg, #fff0cc, #ffffff)', html_entity_decode($html));
        $this->assertStringContainsString('data-text-position="right"', $html);
        $this->assertSame(0, $this->db->table('promo_slides')->countAllResults());
        $preview = $this->send('super_admin', 'admin/promo/banner-carousel/preview/0', $this->fields(['background_mode' => 'photo', 'preview_image_key' => '1', 'preview_background_key' => '1']));
        $html = json_decode($preview->getJSON(), true)['html'];
        foreach (['image_key', 'background_key'] as $key) $this->assertStringContainsString('data-draft-field="' . $key . '"', $html);
        $this->send('reviewer', 'admin/promo/banner-carousel/preview/0', $this->fields())->assertStatus(403);
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->send('content_editor', 'admin/promo/banner-carousel/preview/9999', $this->fields());
    }
    public function testValidationAndSafeTargets(): void
    {
        $service = new AdminContent($this->db);
        foreach ([['button_target' => 'https://evil.test'], ['text_position' => 'wrong'], ['gradient_angle' => '361'], ['promo_id' => '999', 'button_target' => 'promo'], ['display_order' => '-1']] as $invalid) {
            [, $errors] = $service->validate('banner-promo', $this->fields($invalid), null); $this->assertNotSame([], $errors);
        }
        [$data, $errors] = $service->validate('banner-promo', $this->fields(['background_mode' => 'gradient', 'gradient_start' => '#fff;background:url(evil)', 'gradient_end' => '#ffffff', 'promo_id' => '//evil']), null);
        $this->assertSame([], $errors); $this->assertNull($data['gradient_start']); $this->assertNull($data['promo_id']);
        $this->assertSame('auto', jm_carousel_background($data)['mode']);
        $this->assertSame('auto', jm_carousel_background(['background_mode' => 'photo', 'background_key' => 'missing.png'])['mode']);
        foreach (['4', '31'] as $interval) { [, $errors] = $service->validate('pengaturan-carousel', ['autoplay' => '1', 'interval_seconds' => $interval], null); $this->assertArrayHasKey('interval_seconds', $errors); }
    }
    public function testOrderingFallbackAndInternalPromoLink(): void
    {
        $service = new AdminContent($this->db);
        $this->assertSame(0, (int) (new PublicContentModel($this->db))->carouselSettings()['autoplay']);
        $this->get('promo')->assertStatus(200);
        foreach ([['title' => 'Second', 'display_order' => '2'], ['title' => 'First', 'display_order' => '1'], ['title' => 'Hidden', 'is_active' => '0']] as $row) {
            [$data] = $service->validate('banner-promo', $this->fields($row), null); $service->save('banner-promo', $data, null, 1, $this->admins['super_admin']);
        }
        $model = new PublicContentModel($this->db); $this->assertSame(['First', 'Second'], array_column($model->promoSlides(), 'title'));
        $html = $this->get('promo')->getBody(); $this->assertStringContainsString('hidden inert', $html); $this->assertStringNotContainsString('>Hidden<', $html);
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('promos')->insert(['title' => 'Target', 'slug' => 'target', 'description' => 'Uji', 'banner_key' => 'missing.png', 'starts_at' => '2020-01-01 00:00:00', 'ends_at' => '2099-01-01 00:00:00', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]); $promo = $this->db->insertID();
        $this->db->table('promo_slides')->where('title', 'First')->update(['button_target' => 'promo', 'promo_id' => $promo, 'button_label' => 'Lihat penawaran uji']);
        $this->assertStringContainsString('href="' . site_url('promo/target') . '"', $this->get('promo')->getBody());
        $this->db->table('promos')->where('id', $promo)->delete();
        $html = $this->get('promo')->getBody(); $this->assertStringNotContainsString('href="' . site_url('promo/target') . '"', $html); $this->assertStringContainsString('href="#promo-aktif">Jelajahi', $html);
    }
    public function testMigrationCopiesExistingHeroWithoutChangingOldTables(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('homepage_contents')->insert(['section_key' => 'promo_hero', 'item_key' => 'main', 'title' => 'Banner asli', 'body' => 'Isi asli', 'image_key' => 'legacy.png', 'display_order' => 3, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $before = $this->db->table('homepage_contents')->get()->getResultArray();
        $migration = new \App\Database\Migrations\CreatePromoCarousel(\Config\Database::forge('tests')); $migration->down(); $migration->up();
        $this->assertSame($before, $this->db->table('homepage_contents')->get()->getResultArray());
        $row = $this->slide(); $this->assertSame('Banner asli', $row['title']); $this->assertSame('legacy.png', $row['image_key']); $this->assertSame(3, (int) $row['display_order']);
    }
}
