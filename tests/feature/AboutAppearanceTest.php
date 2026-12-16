<?php

use App\Database\Seeds\ContentSeeder;
use App\Services\AdminContent;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class AboutAppearanceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private array $roles = [];

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        $now = gmdate('Y-m-d H:i:s');
        foreach (['super_admin', 'content_editor', 'reviewer'] as $role) {
            $this->db->table('admins')->insert(['name' => $role, 'email' => $role . '@appearance.test', 'role' => $role,
                'password_hash' => password_hash('TestPassword!123', PASSWORD_DEFAULT, ['cost' => 4]),
                'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $this->roles[$role] = (int) $this->db->insertID();
        }
    }

    private function profile(): array
    {
        return $this->db->table('company_profiles')->where('profile_key', 'main')->get()->getRowArray();
    }

    private function fields(array $row): array
    {
        $fields = [];
        foreach (\Config\AdminContent::RESOURCES['tentang']['fields'] as $key => [, $type]) {
            if ($type !== 'image') $fields[$key] = (string) ($row[$key] ?? '');
        }
        return $fields;
    }

    private function send(string $role, string $path, array $data): \CodeIgniter\Test\TestResponse
    {
        $hash = csrf_hash();
        return $this->withSession([csrf_token() => $hash, 'jembermart_admin_auth' => ['id' => $this->roles[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600]])
            ->post($path, $data + [csrf_token() => $hash]);
    }

    public function testGradientValidationContrastAndSafeFallbacks(): void
    {
        $service = new AdminContent($this->db);
        $old = $this->profile();
        $base = $this->fields($old);
        foreach ([['#fff0cc', '#ffffff', '#000000', false], ['#200000', '#000000', '#ffffff', false], ['#ffffff', '#000000', '#ffffff', true]] as [$start, $end, $ink, $overlay]) {
            [$data, $errors] = $service->validate('tentang', array_replace($base, ['hero_background_mode' => 'gradient', 'hero_gradient_start' => $start, 'hero_gradient_end' => $end, 'hero_gradient_angle' => '45']), $old);
            $this->assertSame([], $errors);
            $background = jm_about_background($data);
            $this->assertSame('gradient', $background['mode']);
            $this->assertSame($ink, $background['ink']);
            $this->assertSame($overlay, $background['overlay']);
            $this->assertStringContainsString('45deg', $background['gradient']);
        }
        foreach (['', '#fff', 'red', '#ffffff;background:url(evil)', ['#ffffff']] as $invalid) {
            [$data, $errors] = $service->validate('tentang', array_replace($base, ['hero_background_mode' => 'gradient', 'hero_gradient_start' => $invalid, 'hero_gradient_end' => '#000000']), $old);
            $this->assertSame([], $errors);
            $this->assertNull($data['hero_gradient_start']);
            $this->assertSame('auto', jm_about_background($data)['mode']);
        }
        foreach (['-1', '361', 'url(evil)', []] as $invalid) {
            [, $errors] = $service->validate('tentang', array_replace($base, ['hero_gradient_angle' => $invalid]), $old);
            $this->assertArrayHasKey('hero_gradient_angle', $errors);
        }
        [, $errors] = $service->validate('tentang', array_replace($base, ['hero_background_mode' => 'invalid']), $old);
        $this->assertArrayHasKey('hero_background_mode', $errors);
        $this->assertSame('auto', jm_about_background(['hero_background_mode' => 'photo', 'hero_background_key' => 'missing.png'])['mode']);
    }

    public function testBackgroundSavePreservesFactsAndOlderPartialUpdatesPreserveBackground(): void
    {
        $old = $this->profile();
        $service = new AdminContent($this->db);
        $fields = array_replace($this->fields($old), ['hero_background_mode' => 'gradient', 'hero_gradient_start' => '#FAF0D0', 'hero_gradient_end' => '#FFFFFF', 'hero_gradient_angle' => '90']);
        $this->send('content_editor', 'admin/tentang/edit/' . $old['id'], $fields + ['record_version' => '1'])->assertStatus(303);
        $saved = $this->profile();
        foreach (['display_name', 'description', 'history', 'vision', 'mission', 'values_text', 'address', 'contact_email', 'contact_phone', 'latitude', 'longitude', 'logo_key', 'about_image_key'] as $field) {
            $this->assertSame($old[$field] ?? '', $saved[$field] ?? '', $field);
        }
        $this->assertSame('#faf0d0', $saved['hero_gradient_start']);
        $olderFields = array_diff_key($this->fields($saved), array_flip(['hero_background_mode', 'hero_gradient_start', 'hero_gradient_end', 'hero_gradient_angle']));
        [$data, $errors] = $service->validate('tentang', $olderFields, $saved);
        $this->assertSame([], $errors);
        $this->assertSame('gradient', $data['hero_background_mode']);
        $this->assertSame('#faf0d0', $data['hero_gradient_start']);
        $this->assertSame('90', $data['hero_gradient_angle']);
        $this->send('super_admin', 'admin/tentang/edit/' . $old['id'], $fields + ['record_version' => '1'])->assertStatus(422);
    }

    public function testAboutPreviewDoesNotWriteAndEnforcesContentPermissions(): void
    {
        $old = $this->profile();
        $fields = array_replace($this->fields($old), ['display_name' => 'Nama Draf', 'description' => 'Deskripsi draf.', 'hero_background_mode' => 'gradient',
            'hero_gradient_start' => '#fff0cc', 'hero_gradient_end' => '#ffffff', 'hero_gradient_angle' => '90', 'history' => 'Sejarah draf tanpa mengubah database.', 'preview_id' => (string) $old['id']]);
        $preview = $this->send('content_editor', 'admin/preview/tentang', $fields);
        $preview->assertStatus(200);
        $html = json_decode($preview->getJSON(), true)['html'];
        $this->assertStringContainsString('Tentang Nama Draf', strip_tags($html));
        $this->assertStringContainsString('data-about-background="gradient"', $html);
        $this->assertStringContainsString('company-profile-card', $html);
        $this->assertSame($old, $this->profile());
        $preview = $this->send('super_admin', 'admin/preview/tentang', array_replace($fields, ['hero_background_mode' => 'photo', 'preview_image' => '1']));
        $this->assertStringContainsString('data-draft-image', json_decode($preview->getJSON(), true)['html']);
        $this->send('reviewer', 'admin/preview/tentang', $fields)->assertStatus(403);
        $this->send('reviewer', 'admin/tentang/edit/' . $old['id'], $fields + ['record_version' => '1'])->assertStatus(403);
        $this->send('content_editor', 'admin/preview/tentang', array_replace($fields, ['preview_id' => '999']))->assertStatus(404);
        $this->assertSame($old, $this->profile());
    }

    public function testProfileCardListsAreEscapedAndKeepUnusualNumbering(): void
    {
        $value = "- Butir pertama\n- <script>contoh</script>";
        ob_start(); require APPPATH . 'Views/Public/Components/profile_copy.php'; $html = ob_get_clean();
        $this->assertStringContainsString('<ul>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $value = "3. Ketiga\n4. Keempat";
        ob_start(); require APPPATH . 'Views/Public/Components/profile_copy.php'; $html = ob_get_clean();
        $this->assertStringContainsString('<ol start="3">', $html);
        $value = "2. Kedua\n5. Kelima";
        ob_start(); require APPPATH . 'Views/Public/Components/profile_copy.php'; $html = ob_get_clean();
        $this->assertStringNotContainsString('<ol', $html);
        $this->assertStringContainsString('5. Kelima', $html);
    }
}
