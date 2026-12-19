<?php

use App\Database\Seeds\ContentSeeder;
use App\Services\AdminContent;
use App\Services\AdminVendorManagement;
use App\Services\VendorForm;
use App\Services\VendorNotifier;
use CodeIgniter\Config\Factories;
use CodeIgniter\Email\Email;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\StreamFilterTrait;
use Config\Services;
use Config\VendorPortal;

/** Regression tests for the security audit of 19 December 2026. */
final class SecurityAuditTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use StreamFilterTrait;
    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;
    private const PASSWORD = 'SandiUji!12345';
    private int $admin;
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        helper(['form', 'url', 'public_site']);
        cache()->clean();
        // The shared throttler would keep the cache, and the used attempts, of an earlier test.
        Services::resetSingle('throttler');
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('admins')->insert(['name' => 'Super', 'email' => 'super@audit.test', 'role' => 'super_admin', 'password_hash' => password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]), 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $this->admin = (int) $this->db->insertID();
    }

    protected function tearDown(): void
    {
        cache()->clean();
        Services::resetSingle('throttler');
        Factories::reset('config');
        Services::resetSingle('email');
        service('superglobals')->unsetServer('REMOTE_ADDR');
        unset($_FILES['documents']);
        foreach ($this->files as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function company(string $email = 'vendor@audit.test'): array
    {
        return ['name' => 'Usaha Uji', 'business_type' => 'Pangan', 'legal_form' => 'CV', 'nib' => '', 'npwp' => '', 'address' => 'Alamat', 'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates', 'postal_code' => '68131', 'contact_name' => 'Kunjungi http://jahat.test', 'contact_title' => 'Pemilik', 'phone' => '081234567890', 'email' => $email];
    }

    private function application(string $status = 'pending_review'): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('companies')->insert($this->company() + ['created_at' => $now, 'updated_at' => $now]);
        $this->db->table('vendor_applications')->insert(['company_id' => $this->db->insertID(), 'registration_number' => 'JM-' . str_repeat('E', 24), 'submission_key_hash' => hash('sha256', 'security-test'), 'revision_code_hash' => password_hash(str_repeat('A', 32), PASSWORD_BCRYPT, ['cost' => 4]), 'status' => $status, 'submitted_at' => $now, 'consented_at' => $now, 'created_at' => $now, 'updated_at' => $now]);

        return (int) $this->db->insertID();
    }

    private function login(string $address, string $password): int
    {
        service('superglobals')->setServer('REMOTE_ADDR', $address);
        $hash = csrf_hash();

        return $this->withSession([csrf_token() => $hash])
            ->post('admin/login', [csrf_token() => $hash, 'email' => 'super@audit.test', 'password' => $password])->response()->getStatusCode();
    }

    public function testGuessesFromManyAddressesShareOneLimitButTheOwnerCanStillSignIn(): void
    {
        $this->assertSame(303, $this->login('10.0.0.1', self::PASSWORD));
        // The first sign-in above used one of the 30 attempts.
        for ($i = 0; $i < 29; $i++) {
            $this->assertSame(401, $this->login('10.1.0.' . (1 + $i), 'SandiSalah!123'), (string) $i);
        }
        $this->assertSame(429, $this->login('10.2.0.1', 'SandiSalah!123'));
        $this->assertSame(429, $this->login('10.2.0.2', self::PASSWORD));
        $this->assertSame(303, $this->login('10.0.0.1', self::PASSWORD));
    }

    public function testLoginLimitsCountOneIpv6NetworkAsOneVisitor(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            $this->assertSame($i === 7 ? 429 : 401, $this->login('2001:db8:1:2::' . $i, 'SandiSalah!123'), (string) $i);
        }
        // The other network can still sign in, and keeps its known address when its device gets a new one.
        $this->assertSame(303, $this->login('2001:db8:1:3::1', self::PASSWORD));
        $this->assertNotNull(cache()->get('admin_known_' . hash('sha256', hash('sha256', bin2hex(substr(inet_pton('2001:db8:1:3::'), 0, 8))) . '|super@audit.test')));
    }

    public function testLogoutEndsEveryCopyOfTheSessionButNotOtherDevices(): void
    {
        $this->assertSame(303, $this->login('10.0.0.1', self::PASSWORD));
        $copy = session()->get('jembermart_admin_auth');
        $this->assertSame(303, $this->login('10.0.0.2', self::PASSWORD));
        $other = session()->get('jembermart_admin_auth');
        $this->assertNotSame($copy['login'], $other['login']);
        $open = fn (array $auth): int => $this->withSession(['jembermart_admin_auth' => $auth])->get('admin/dashboard')->response()->getStatusCode();
        $this->assertSame([200, 200], [$open($copy), $open($other)]);

        $hash = csrf_hash();
        $this->withSession(['jembermart_admin_auth' => $copy, csrf_token() => $hash])->post('admin/logout', [csrf_token() => $hash])->assertRedirectTo(url_to('admin.login'));
        $this->assertSame([303, 200], [$open($copy), $open($other)]);
    }

    public function testOldPasswordHashIsRefreshedWithoutEndingSessions(): void
    {
        $this->assertSame(401, $this->login('10.0.0.1', 'SandiSalah!123'));
        $row = fn (): array => $this->db->table('admins')->where('id', $this->admin)->get()->getRowArray();
        $this->assertTrue(password_needs_rehash($row()['password_hash'], PASSWORD_DEFAULT));
        $this->assertSame(303, $this->login('10.0.0.1', self::PASSWORD));
        $this->assertFalse(password_needs_rehash($row()['password_hash'], PASSWORD_DEFAULT));
        $this->assertTrue(password_verify(self::PASSWORD, $row()['password_hash']));
        $this->assertSame(1, (int) $row()['session_version']);
        $this->assertSame(303, $this->login('10.0.0.1', self::PASSWORD));
    }

    public function testPublicFormCannotUseTheMailerForItsOwnTextOrManyRecipients(): void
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
        config(\Config\Email::class)->fromEmail = 'website@audit.test';
        config(VendorPortal::class)->notifyEmail = '';
        $this->application();
        for ($i = 0; $i < 7; $i++) {
            (new VendorNotifier($this->db))->submitted('JM-' . str_repeat('E', 24));
        }
        $this->assertCount(5, $mailer->sent);
        $this->assertSame(['vendor@audit.test'], $mailer->sent[0][0]);
        $this->assertStringNotContainsString('jahat.test', $mailer->sent[0][1]);
        $this->assertStringNotContainsString('Usaha Uji', $mailer->sent[0][1]);

        $this->assertArrayHasKey('email', VendorForm::companyErrors($this->company('"<a@x.test>,<b@y.test>"@z.test')));
        $this->assertArrayNotHasKey('email', VendorForm::companyErrors($this->company('nama.usaha+jember@contoh.co.id')));
    }

    public function testOnlyAnEmailChangeReplacesTheRevisionCode(): void
    {
        $id = $this->application();
        $draft = fn (string $email): array => ['id' => bin2hex(random_bytes(16)), 'remove_documents' => [], 'documents' => [], 'products' => [], 'company' => $this->company($email)];
        $service = new AdminVendorManagement($this->db);
        $row = fn (): array => $this->db->table('vendor_applications')->where('id', $id)->get()->getRowArray();

        $this->assertNull($service->save($draft('vendor@audit.test'), $id, 1, $this->admin)['revision_code']);
        $this->assertTrue(password_verify(str_repeat('A', 32), $row()['revision_code_hash']));

        $receipt = $service->save($draft('baru@audit.test'), $id, 2, $this->admin);
        $this->assertFalse(password_verify(str_repeat('A', 32), $row()['revision_code_hash']));
        $this->assertTrue(password_verify($receipt['revision_code'], $row()['revision_code_hash']));
        $this->assertSame(2, (int) $row()['access_version']);
    }

    public function testRevisionUploadsShareTheHourlyLimit(): void
    {
        config(VendorPortal::class)->uploadsPerHour = 2;
        $id = $this->application('needs_revision');
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('application_status_histories')->insert(['application_id' => $id, 'admin_id' => $this->admin, 'actor_type' => 'admin', 'previous_status' => 'in_review', 'new_status' => 'needs_revision', 'public_note' => 'Perbaiki', 'revision_targets' => json_encode(['documents' => ['nib']]), 'created_at' => $now, 'updated_at' => $now]);
        $scope = \App\Services\VendorRevision::scope(json_encode(['documents' => ['nib']]));
        $draftId = str_repeat('d', 32);
        $send = function (bool $upload) use ($id, $scope, $draftId): int {
            $hash = csrf_hash();
            $path = WRITEPATH . 'cache/security-audit.txt';
            file_put_contents($this->files[] = $path, 'bukan pdf');
            $files = $upload ? ['documents' => ['name' => ['nib' => 'nib.pdf'], 'type' => ['nib' => 'application/pdf'], 'tmp_name' => ['nib' => $path], 'error' => ['nib' => UPLOAD_ERR_OK], 'size' => ['nib' => 9]]] : [];
            service('superglobals')->setFilesArray($files);
            $result = $this->withSession([csrf_token() => $hash,
                'vendor_tracking_access' => ['application_id' => $id, 'access_version' => 1, 'expires_at' => time() + 300],
                'vendor_revision_draft' => ['id' => $draftId, 'application_id' => $id, 'version' => 1, 'scope' => $scope, 'company' => [], 'products' => [], 'documents' => [], 'existing_documents' => []],
            ])->post('cek-status/revisi/kirim', [csrf_token() => $hash, 'draft_id' => $draftId]);
            service('superglobals')->setFilesArray([]);

            return $result->response()->getStatusCode();
        };
        $this->assertSame([422, 422, 429], [$send(true), $send(true), $send(true)]);
        $this->assertSame(422, $send(false));

        cache()->clean();
        config(VendorPortal::class)->uploadsPerHour = 120;
        config(VendorPortal::class)->uploadMegabytesPerDay = 2;
        $this->assertSame([422, 422, 429], [$send(true), $send(true), $send(true)]);
        $this->assertSame(422, $send(false));
    }

    public function testVendorLimitsCountOneIpv6NetworkAsOneVisitor(): void
    {
        config(VendorPortal::class)->draftsPerHour = 2;
        // A started draft opens step 1; a refused one returns to the form with a notice.
        $start = function (string $address): bool {
            service('superglobals')->setServer('REMOTE_ADDR', $address);
            $hash = csrf_hash();

            $location = $this->withSession([csrf_token() => $hash])->post('pengajuan-vendor/mulai', [csrf_token() => $hash])->response()->getHeaderLine('Location');
            session()->remove('vendor_application_draft');

            return str_contains($location, '/tahap/1');
        };
        $this->assertSame([true, true, false], [$start('2001:db8:1:2::1'), $start('2001:db8:1:2::2'), $start('2001:db8:1:2:ffff::3')]);
        $this->assertSame([true, true], [$start('2001:db8:1:3::1'), $start('10.0.0.1')]);

        // Cek Status allows 12 lookups in 5 minutes.
        for ($i = 1; $i <= 13; $i++) {
            service('superglobals')->setServer('REMOTE_ADDR', '2001:db8:1:4::' . $i);
            $hash = csrf_hash();
            $status = $this->withSession([csrf_token() => $hash])->post('cek-status', [csrf_token() => $hash, 'registration_number' => 'JM-' . str_repeat('A', 24), 'email' => 'a@audit.test'])->response()->getStatusCode();
            $this->assertSame($i === 13, $status === 429, "Lookup {$i}: {$status}");
        }
    }

    public function testInstallationCheckWarnsWhenAPublicSiteIsNotInProductionMode(): void
    {
        foreach (['https://jembermart.example/' => true, 'https://localhost.example/' => true, 'http://localhost:8080/' => false, 'http://jembermart.test/' => false, 'http://127.0.0.1:8087/' => false, 'http://[::1]/' => false] as $url => $warns) {
            config('App')->baseURL = $url;
            $this->resetStreamFilterBuffer();
            command('app:check');
            $output = $this->getStreamFilterBuffer();
            $this->assertStringContainsString('hanya untuk komputer lokal', $output);
            $this->assertSame($warns, str_contains($output, '[PERIKSA] Mode testing'), $url);
        }
    }

    public function testVendorCanRemoveTheirDataFromASharedDevice(): void
    {
        $id = $this->application('needs_revision');
        $staged = [];
        foreach (['a', 'b'] as $letter) {
            $staged[] = $folder = WRITEPATH . 'uploads/staging/' . str_repeat($letter, 32);
            mkdir($folder, 0700, true);
            file_put_contents($folder . '/' . str_repeat('f', 32) . '.jpg', 'ktp');
        }
        $hash = csrf_hash();
        $this->withSession([csrf_token() => $hash,
            'vendor_application_draft' => ['id' => str_repeat('a', 32)], 'vendor_application_receipt' => ['id' => 'x', 'revision_code' => 'RAHASIA', 'expires_at' => time() + 60],
            'vendor_tracking_access' => ['application_id' => $id, 'access_version' => 1, 'expires_at' => time() + 300], 'vendor_revision_draft' => ['id' => str_repeat('b', 32)],
            'vendor_tracking_attempts' => ['lookup' => ['count' => 3, 'expires_at' => time() + 60]],
        ])->post('pengajuan-vendor/hapus-data', [csrf_token() => $hash])->assertRedirectTo(url_to('public.vendor'));
        foreach (['vendor_application_draft', 'vendor_application_receipt', 'vendor_tracking_access', 'vendor_revision_draft'] as $key) {
            $this->assertArrayNotHasKey($key, $_SESSION);
        }
        // Removing data must not reset the guessing limit.
        $this->assertSame(3, $_SESSION['vendor_tracking_attempts']['lookup']['count']);
        foreach ($staged as $folder) {
            $this->assertDirectoryDoesNotExist($folder);
        }
        $this->assertSame(1, $this->db->table('vendor_applications')->where('id', $id)->countAllResults());
    }

    public function testEveryAttemptLimitTakesTheSharedLock(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(APPPATH, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() === 'php' && $file->getFilename() !== 'AttemptLimit.php') {
                $this->assertStringNotContainsString("service('throttler')", file_get_contents($file->getPathname()), $file->getPathname());
            }
        }
    }

    public function testExternalStylesheetsArePinned(): void
    {
        foreach (['', 'pengajuan-vendor', 'admin/login'] as $path) {
            preg_match_all('/<link[^>]+https:\/\/cdn[^>]+>/', $this->withSession([])->get($path)->response()->getBody(), $links);
            $this->assertNotSame([], $links[0], $path);
            foreach ($links[0] as $link) {
                if (str_contains($link, 'stylesheet')) {
                    $this->assertMatchesRegularExpression('/integrity="sha384-[^"]+" crossorigin="anonymous"/', $link, $path);
                }
            }
        }
    }

    public function testWebsitePhotoIsRejectedWhenItsMetadataCannotBeRemoved(): void
    {
        $image = imagecreatetruecolor(1920, 1080);
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();
        $before = glob(WRITEPATH . 'uploads/media/*') ?: [];
        // A stray byte between two segments: browsers show the photo, the cleaner refuses it.
        foreach (['rusak' => substr($jpeg, 0, 20) . "\0" . substr($jpeg, 20), 'baik' => $jpeg] as $name => $data) {
            $path = WRITEPATH . 'cache/security-audit-' . $name . '.jpg';
            file_put_contents($this->files[] = $path, $data);
            $upload = new class ($path, $name . '.jpg', 'image/jpeg', strlen($data), UPLOAD_ERR_OK) extends UploadedFile {
                public function isValid(): bool
                {
                    return true;
                }

                public function move(string $targetPath, ?string $name = null, bool $overwrite = false): bool
                {
                    return copy($this->getTempName(), $targetPath . '/' . $name);
                }
            };
            try {
                $key = (new AdminContent($this->db))->image($upload);
                $this->files[] = WRITEPATH . 'uploads/media/' . $key;
                $this->assertSame('baik', $name);
            } catch (InvalidArgumentException $error) {
                $this->assertSame('rusak', $name, $error->getMessage());
                $this->assertStringContainsString('tidak dapat dibersihkan', $error->getMessage());
                $this->assertSame($before, glob(WRITEPATH . 'uploads/media/*') ?: []);
            }
        }
    }
}
