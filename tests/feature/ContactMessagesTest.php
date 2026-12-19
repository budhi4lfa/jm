<?php

use App\Database\Seeds\ContentSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;

final class ContactMessagesTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private array $admins = [];

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        cache()->clean();
        \Config\Services::resetSingle('throttler');
        $now = gmdate('Y-m-d H:i:s');
        foreach (['super_admin', 'content_editor', 'reviewer'] as $role) {
            $this->db->table('admins')->insert(['name' => $role, 'email' => $role . '@message.test', 'role' => $role, 'password_hash' => 'unused', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            $this->admins[$role] = (int) $this->db->insertID();
        }
    }

    protected function tearDown(): void
    {
        cache()->clean();
        \Config\Services::resetSingle('throttler');
        service('superglobals')->unsetServer('REMOTE_ADDR');
        parent::tearDown();
    }

    private function send(array $changes = []): TestResponse
    {
        $_SESSION = [];
        $token = [csrf_token() => csrf_hash()];

        return $this->withSession($token)->post('tentang/kontak', $changes + ['name' => 'Siti Uji', 'email' => 'siti@example.test', 'message' => "Apakah toko buka\r\npada hari Minggu?", 'situs_tambahan' => ''] + $token);
    }

    private function login(string $role): self
    {
        return $this->withSession([csrf_token() => csrf_hash(), 'jembermart_admin_auth' => ['id' => $this->admins[$role], 'version' => 1, 'last_activity' => time(), 'expires' => time() + 3600]]);
    }

    private function rows(): array
    {
        return $this->db->table('contact_messages')->orderBy('id')->get()->getResultArray();
    }

    public function testVisitorMessageIsSavedAsUnread(): void
    {
        $this->send()->assertRedirectTo(url_to('public.about') . '#kontak');
        $this->assertSame(['sent' => true], $_SESSION['contact_form']);
        $this->assertCount(1, $this->rows());
        $this->assertSame(['Siti Uji', 'siti@example.test', "Apakah toko buka\npada hari Minggu?", 'unread'], array_values(array_intersect_key($this->rows()[0], array_flip(['name', 'email', 'message', 'status']))));
        $page = $this->withSession(['contact_form' => ['sent' => true], '__ci_vars' => ['contact_form' => 'new']])->get('tentang')->getBody();
        $this->assertStringContainsString('pesan Anda sudah terkirim', $page);
        $this->assertStringContainsString('name="' . csrf_token() . '"', $page);
    }

    public function testInvalidMessagesAndBotsAreNotSaved(): void
    {
        foreach ([['name' => ' '], ['name' => str_repeat('a', 121)], ['name' => ['x']], ['email' => 'bukan-email'], ['message' => 'Halo'], ['message' => str_repeat('a', 1501)]] as $invalid) {
            $this->send($invalid);
            $this->assertArrayHasKey(array_key_first($invalid), $_SESSION['contact_form']['errors']);
        }
        $this->send(['situs_tambahan' => 'http://spam.test']);
        $this->assertArrayHasKey('error', $_SESSION['contact_form']);
        $this->assertSame([], $this->rows());
        // Rejected attempts do not use up the limit.
        $this->send(['message' => str_repeat('é', 1500)]);
        $this->assertCount(1, $this->rows());
    }

    public function testAjaxSubmissionSavesWithoutRedirectOrFlashMessage(): void
    {
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']);
        $result = $this->send();
        $result->assertStatus(200);
        $data = json_decode($result->getJSON(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertTrue($data['sent']);
        $this->assertSame(csrf_hash(), $data['token']);
        $this->assertSame('', $result->response()->getHeaderLine('Location'));
        $this->assertStringContainsString('no-store', $result->response()->getHeaderLine('Cache-Control'));
        $this->assertArrayNotHasKey('contact_form', $_SESSION);
        $this->assertCount(1, $this->rows());
        $this->assertSame('unread', $this->rows()[0]['status']);
    }

    public function testAjaxValidationAndBotErrorsDoNotSaveMessages(): void
    {
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']);
        $result = $this->send(['email' => 'bukan-email']);
        $result->assertStatus(422);
        $data = json_decode($result->getJSON(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('email', $data['errors']);
        $this->assertArrayHasKey('token', $data);
        $this->assertArrayNotHasKey('values', $data);
        $this->assertSame('', $result->response()->getHeaderLine('Location'));
        $this->send(['situs_tambahan' => 'https://spam.test'])->assertStatus(422);
        $this->assertSame([], $this->rows());
    }

    public function testAjaxSubmissionsStillRespectTheMessageLimit(): void
    {
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']);
        for ($i = 0; $i < 3; $i++) {
            $this->send()->assertStatus(200);
        }
        $result = $this->send();
        $result->assertStatus(429);
        $data = json_decode($result->getJSON(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertStringContainsString('Terlalu banyak pesan', $data['error']);
        $this->assertArrayHasKey('token', $data);
        $this->assertCount(3, $this->rows());
    }

    public function testAjaxSubmissionsStillRequireCsrf(): void
    {
        try {
            $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
                ->withSession([])->post('tentang/kontak', ['name' => 'Siti Uji', 'email' => 'siti@example.test', 'message' => 'Pesan tanpa token pengaman.']);
            $this->fail('Pengiriman tanpa token CSRF harus ditolak.');
        } catch (\CodeIgniter\Security\Exceptions\SecurityException) {
            // AJAX CSRF failures are raised by the filter before the controller runs.
        }
        $this->assertSame([], $this->rows());
    }

    public function testEachAddressCanSendThreeMessagesPerTenMinutes(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->send();
        }
        $this->assertCount(3, $this->rows());
        $this->assertStringContainsString('Terlalu banyak pesan', $_SESSION['contact_form']['error']);
        $this->assertSame('Siti Uji', $_SESSION['contact_form']['values']['name']);
    }

    public function testOversizedTextIsCutBeforeItReachesTheSession(): void
    {
        $this->send(['name' => str_repeat('n', 200_000), 'email' => str_repeat('e', 200_000), 'message' => str_repeat('é', 200_000)]);
        $form = $_SESSION['contact_form'];
        $this->assertSame(['name', 'email', 'message'], array_keys($form['errors']));
        $this->assertSame([121, 255, 1501], array_map('mb_strlen', array_values($form['values'])));
        $this->assertSame([], $this->rows());
    }

    public function testRejectedSubmissionsHaveTheirOwnLimit(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->send(['message' => 'Halo']);
        }
        $this->assertArrayHasKey('errors', $_SESSION['contact_form']);
        $this->send(['message' => 'Halo']);
        $this->assertSame(['error'], array_keys($_SESSION['contact_form']));
    }

    public function testOneIpv6NetworkCountsAsOneSenderAndTheSiteHasALimit(): void
    {
        $from = function (string $address): void {
            service('superglobals')->setServer('REMOTE_ADDR', $address);
            $this->send();
        };
        for ($i = 1; $i <= 5; $i++) {
            $from('2001:db8:1:2::' . $i);
        }
        $this->assertCount(3, $this->rows());
        $from('2001:db8:1:3::1');
        $from('::ffff:10.0.0.1');
        $from('::ffff:10.0.0.2');
        $this->assertCount(6, $this->rows());
        cache()->save('contact_message_site', array_fill(0, 100, time()), 3600);
        $from('10.9.9.9');
        $this->assertCount(6, $this->rows());
    }

    public function testOnlySuperAdminSeesMessages(): void
    {
        $this->send();
        $id = $this->rows()[0]['id'];
        foreach (['content_editor', 'reviewer'] as $role) {
            foreach (['admin/pesan-masuk', "admin/pesan-masuk/{$id}", "admin/pesan-masuk/{$id}/hapus"] as $path) {
                $this->login($role)->get($path)->assertStatus(403);
            }
            foreach (['status', 'hapus'] as $action) {
                $this->login($role)->post("admin/pesan-masuk/{$id}/{$action}", ['status' => 'replied', 'record_version' => '1', csrf_token() => csrf_hash()])->assertStatus(403);
            }
            $this->assertStringNotContainsString('Pesan Masuk', $this->login($role)->get('admin/dashboard')->getBody());
        }
        $this->withSession([])->get('admin/pesan-masuk')->assertRedirectTo(url_to('admin.login'));
        $this->assertSame('unread', $this->rows()[0]['status']);
        $this->assertStringContainsString('admin-nav-count">1<', $this->login('super_admin')->get('admin/dashboard')->getBody());
    }

    public function testSuperAdminReadsRepliesAndDeletes(): void
    {
        $this->send(['name' => 'Pengirim Lama']);
        $this->send(['name' => '<script>alert(1)</script>', 'message' => '<img src=x onerror=alert(1)> halo']);
        $id = $this->rows()[1]['id'];
        $list = $this->login('super_admin')->get('admin/pesan-masuk')->getBody();
        $this->assertStringNotContainsString('<script>alert(1)', $list);
        $this->assertLessThan(strpos($list, 'Pengirim Lama'), strpos($list, '&lt;script&gt;'));

        $detail = $this->login('super_admin')->get("admin/pesan-masuk/{$id}")->getBody();
        $this->assertStringNotContainsString('<img src=x', $detail);
        $this->assertStringContainsString('mailto:siti@example.test?subject=', html_entity_decode($detail));
        $this->assertStringContainsString('admin-nav-count">1<', $detail);
        $this->assertSame(['read', '2'], [$this->rows()[1]['status'], (string) $this->rows()[1]['record_version']]);

        $post = fn (string $action, array $data) => $this->login('super_admin')->post("admin/pesan-masuk/{$id}/{$action}", $data + [csrf_token() => csrf_hash()]);
        $post('status', ['status' => 'replied', 'record_version' => '1']);
        $post('status', ['status' => 'lainnya', 'record_version' => '2']);
        $this->assertSame('read', $this->rows()[1]['status']);
        $post('status', ['status' => 'replied', 'record_version' => '2'])->assertRedirectTo(site_url("admin/pesan-masuk/{$id}"));
        $this->login('super_admin')->get("admin/pesan-masuk/{$id}")->assertSee('Sudah dibalas');
        $this->assertSame('replied', $this->rows()[1]['status']);

        $post('hapus', ['record_version' => '1']);
        $this->assertCount(2, $this->rows());
        $post('hapus', ['record_version' => '3'])->assertRedirectTo(site_url('admin/pesan-masuk'));
        $this->assertCount(1, $this->rows());
        $logs = array_column($this->db->table('admin_activity_logs')->orderBy('id')->get()->getResultArray(), 'summary');
        $this->assertSame(['Pesan masuk ditandai sudah dibalas.', 'Pesan masuk dihapus.'], $logs);
    }

    public function testMessagesCanBeFiltered(): void
    {
        $add = fn (string $name, string $status, string $created) => $this->db->table('contact_messages')->insert(['name' => $name, 'email' => 'x@example.test', 'message' => 'Isi dari ' . $name, 'status' => $status, 'created_at' => $created, 'updated_at' => $created]);
        $add('Andi', 'unread', '2026-12-01 18:00:00'); // 2 December in WIB.
        $add('Budi', 'replied', '2026-12-05 03:00:00');
        foreach (['q=andi' => ['Andi'], 'q=isi+dari' => ['Andi', 'Budi'], 'status=replied' => ['Budi'], 'status=lainnya' => ['Andi', 'Budi'],
            'from=2026-12-02&to=2026-12-02' => ['Andi'], 'to=2026-12-01' => [], 'q[]=x' => ['Andi', 'Budi']] as $query => $expected) {
            parse_str($query, $filters);
            $page = $this->login('super_admin')->get('admin/pesan-masuk', $filters)->getBody();
            foreach (['Andi', 'Budi'] as $name) {
                $this->assertSame(in_array($name, $expected, true), str_contains($page, 'Isi dari ' . $name), $query . ' ' . $name);
            }
        }
        $this->assertStringContainsString('Format tanggal tidak valid.', $this->login('super_admin')->get('admin/pesan-masuk', ['from' => '2026-99-99'])->getBody());
    }

    public function testSelectedMessagesAreDeletedAfterConfirmation(): void
    {
        foreach (['Satu', 'Dua', 'Tiga'] as $name) {
            $this->send(['name' => $name]);
        }
        [$first, $second, $third] = array_map('intval', array_column($this->rows(), 'id'));
        $post = fn (string $role, array $data) => $this->login($role)->post('admin/pesan-masuk/hapus', $data + [csrf_token() => csrf_hash()]);
        $both = [$first => '1', $second => '1'];

        foreach (['content_editor', 'reviewer'] as $role) {
            $post($role, ['messages' => $both, 'confirm' => '1'])->assertStatus(403);
        }
        $confirmation = $post('super_admin', ['messages' => $both]);
        $confirmation->assertStatus(200);
        $this->assertStringContainsString('Ya, hapus 2 pesan', $confirmation->getBody());
        foreach ([[], ['messages' => 'x'], ['messages' => ['a' => '1', $first => ['1']]]] as $invalid) {
            $post('super_admin', $invalid + ['confirm' => '1'])->assertStatus(303);
        }
        // One outdated message keeps the whole selection.
        $post('super_admin', ['messages' => [$first => '1', $second => '9'], 'confirm' => '1'])->assertStatus(303);
        $this->assertCount(3, $this->rows());
        $this->assertSame(0, $this->db->table('admin_activity_logs')->countAllResults());

        $post('super_admin', ['messages' => $both, 'confirm' => '1'])->assertRedirectTo(site_url('admin/pesan-masuk'));
        $this->assertSame([$third], array_map('intval', array_column($this->rows(), 'id')));
        $this->assertSame(2, $this->db->table('admin_activity_logs')->where('action', 'delete_message')->countAllResults());
    }

    public function testWhatsAppLinkUsesTheContactNumber(): void
    {
        foreach (['0811 5868 800' => '628115868800', '+62 811-5868-800' => '628115868800', '+62 (0)811 5868 800' => '628115868800', '628115868800' => '628115868800'] as $phone => $number) {
            $this->assertSame('https://wa.me/' . $number, jm_whatsapp_url((string) $phone));
        }
        foreach ([null, '', '1500 169', '0012345678', '123'] as $phone) {
            $this->assertNull(jm_whatsapp_url($phone));
        }
        $this->db->table('company_profiles')->where('profile_key', 'main')->update(['contact_phone' => '0811 5868 800', 'contact_email' => null]);
        $page = html_entity_decode($this->get('tentang')->getBody());
        $this->assertStringContainsString('href="https://wa.me/628115868800"', $page);
        $this->assertStringContainsString('data-contact-form', $page);
        $this->db->table('company_profiles')->where('profile_key', 'main')->update(['contact_phone' => '1500 169']);
        $this->assertStringNotContainsString('Chat WhatsApp', $this->get('tentang')->getBody());
    }
}
