<?php

use App\Database\Seeds\ContentSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class TwoTabsTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $seed = ContentSeeder::class;

    private function draft(array $products): array
    {
        return [
            'id' => bin2hex(random_bytes(16)), 'revision_code' => str_repeat('A', 32), 'created_at' => time(), 'last_activity' => time(),
            'max_step' => 2, 'company' => ['name' => 'Usaha Uji'], 'products' => $products, 'documents' => [],
        ];
    }

    public function testFormInSecondTabStillSavesAfterTheFirstWasSent(): void
    {
        helper(['form', 'url']);
        $draft = $this->draft([[]]);
        $token = [csrf_token() => csrf_hash()];
        $this->withSession($token + ['vendor_application_draft' => $draft]);
        foreach (['Tab satu', 'Tab dua'] as $name) {
            $this->post('pengajuan-vendor/tahap/1', $token + ['draft_id' => $draft['id'], 'intent' => 'next', 'company' => ['name' => $name]])->assertStatus(422);
            $this->assertSame($name, session('vendor_application_draft')['company']['name']);
            $this->withSession($_SESSION);
        }
    }

    public function testProductAddedInAnotherTabIsKept(): void
    {
        helper(['form', 'url']);
        $draft = $this->draft([['name' => 'Lama', 'photo' => null], ['name' => 'Dari tab lain', 'photo' => null]]);
        $token = [csrf_token() => csrf_hash()];
        $this->withSession($token + ['vendor_application_draft' => $draft])
            ->post('pengajuan-vendor/tahap/2', $token + ['draft_id' => $draft['id'], 'intent' => 'back', 'products' => [['name' => 'Baru']]]);
        $this->assertSame(['Baru', 'Dari tab lain'], array_column(session('vendor_application_draft')['products'], 'name'));
    }
}
