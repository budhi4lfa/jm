<?php

// Integration checks use a random, disposable MySQL schema. Existing schema,
// accounts, uploads, and .env are never changed by this runner.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
$root = dirname(__DIR__);
chdir($root);
require $root . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
$config = config(\Config\Database::class);
$settings = $config->default;
if ($settings['DBDriver'] !== 'MySQLi') {
    throw new RuntimeException('Local MySQL configuration is required.');
}
$settings['database'] = '';
$settings['DBPrefix'] = '';
$control = \Config\Database::connect($settings, false);
$schema = 'jembermart_qa_' . bin2hex(random_bytes(6));
$created = false;
$db = $other = null;
$checks = 0;
$check = static function (bool $result, string $label) use (&$checks): void {
    if (! $result) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    $checks++;
};

try {
    if (! $control->query('CREATE DATABASE `' . $schema . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci')) {
        throw new RuntimeException('Could not create the disposable schema.');
    }
    $created = true;
    $settings['database'] = $schema;
    $settings['DBPrefix'] = 'qa_';
    $config->tests = $settings;
    $db = \Config\Database::connect($settings, false);
    $runner = service('migrations', null, $db, false)->setNamespace('App');
    $check($runner->latest(), 'all application migrations');
    $check($db->fieldExists('record_version', 'admins'), 'record versions');
    $check($db->fieldExists('hero_background_mode', 'company_profiles') && $db->fieldExists('hero_background_key', 'company_profiles'), 'about hero background columns');
    $check($db->tableExists('promo_slides') && $db->tableExists('promo_carousel_settings'), 'promo carousel tables');
    $check((int) $db->table('promo_carousel_settings')->where('id', 1)->get()->getRowArray()['autoplay'] === 0, 'autoplay disabled by default');
    $productsBackground = $db->table('homepage_product_backgrounds')->where('id', 1)->get()->getRowArray();
    $check($productsBackground !== null && $productsBackground['background_mode'] === 'auto' && $productsBackground['image_key'] === null, 'default singleton products section background');
    $seed = new \App\Database\Seeds\ContentSeeder($config, $db);
    $seed->run();
    $seed->run();
    $check($db->table('product_categories')->countAllResults() === 3, 'idempotent categories');
    $check($db->table('homepage_contents')->countAllResults() === 2, 'idempotent homepage');
    $db->table('company_profiles')->where('profile_key', 'main')->update(['address' => 'Alamat uji migration', 'latitude' => '-8.172357', 'longitude' => '113.700302']);
    $branchMigration = new \App\Database\Migrations\CreateCompanyBranches(\Config\Database::forge($settings));
    $branchMigration->down();
    $branchMigration->up();
    $initialBranch = $db->table('company_branches')->get()->getRowArray();
    $check($initialBranch['address'] === 'Alamat uji migration' && (float) $initialBranch['latitude'] === -8.172357, 'existing company location copied into branches');
    $now = gmdate('Y-m-d H:i:s');
    $db->table('admins')->insert(['name' => 'QA Super', 'email' => 'qa@example.test', 'role' => 'super_admin', 'is_active' => 1,
        'password_hash' => password_hash('DisposableTest!123', PASSWORD_DEFAULT), 'created_at' => $now, 'updated_at' => $now]);
    $admin = (int) $db->insertID();
    $accounts = new \App\Services\AdminAccounts($db);
    $secondData = ['name' => 'QA Second', 'email' => 'second@example.test', 'role' => 'super_admin', 'is_active' => '1', 'password' => 'DisposableTest!456'];
    $second = $accounts->save($secondData, null, 1, $admin);
    $check(password_verify('DisposableTest!456', $db->table('admins')->where('id', $second)->get()->getRowArray()['password_hash']), 'password hashing');
    $secondData['role'] = 'reviewer';
    $secondData['password'] = '';
    $accounts->save($secondData, $second, 1, $admin);
    $check((int) $db->table('admins')->where('id', $second)->get()->getRowArray()['session_version'] === 2, 'session revocation');
    try {
        $accounts->save(['name' => 'QA Super', 'email' => 'qa@example.test', 'role' => 'reviewer', 'is_active' => '1', 'password' => ''], $admin, 1, $second);
        throw new RuntimeException('Last Super Admin changed');
    } catch (InvalidArgumentException) {
        $check(true, 'last active Super Admin protection');
    }
    $db->table('companies')->insert(['name' => 'QA Company', 'business_type' => 'Pangan', 'legal_form' => 'CV', 'address' => 'Alamat Uji',
        'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates', 'postal_code' => '68131', 'contact_name' => 'QA',
        'contact_title' => 'Pemilik', 'phone' => '081234567890', 'email' => 'company@example.test', 'created_at' => $now, 'updated_at' => $now]);
    $company = $db->insertID();
    $db->table('vendor_applications')->insert(['company_id' => $company, 'registration_number' => 'JM-' . str_repeat('B', 24),
        'submission_key_hash' => hash('sha256', $schema), 'revision_code_hash' => password_hash('qa', PASSWORD_DEFAULT),
        'status' => 'pending_review', 'submitted_at' => $now, 'consented_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
    $application = (int) $db->insertID();
    $review = new \App\Services\AdminVendorReview($db);
    try {
        $review->change($application, 1, 'in_review', '', '', [], 999999);
        throw new RuntimeException('Invalid actor accepted');
    } catch (\CodeIgniter\Database\Exceptions\DatabaseException|RuntimeException $error) {
        $row = $db->table('vendor_applications')->where('id', $application)->get()->getRowArray();
        $check($row['status'] === 'pending_review' && (int) $row['version'] === 1, 'invalid actor cannot modify status');
    }
    $review->change($application, 1, 'in_review', 'Ditinjau', '', [], $admin);
    try {
        $review->change($application, 1, 'approved', '', '', [], $admin);
        throw new RuntimeException('Stale form accepted');
    } catch (InvalidArgumentException) {
        $check(true, 'optimistic locking');
    }
    $review->change($application, 2, 'needs_revision', 'Perbaiki alamat', 'Internal', ['company' => true], $admin);
    $model = new \App\Models\VendorApplicationModel($db);
    $scope = \App\Services\VendorRevision::scope($model->lastRevisionRequest($application)['revision_targets']);
    $check($scope['company'], 'MySQL JSON revision scope');
    $check(! str_contains(json_encode($model->publicTimeline($application)), 'Internal'), 'public/internal note separation');
    $check($db->fieldExists('deleted_at', 'vendor_applications') && $db->fieldExists('access_version', 'vendor_applications'), 'vendor archive migration');
    $management = new \App\Services\AdminVendorManagement($db);
    $management->archive($application, 3, $admin);
    $check($model->trackingById($application) === null, 'archived vendor hidden from tracking');
    $check((new \App\Models\AdminVendorModel($db))->detail($application) === null, 'archived vendor hidden from ordinary reads');
    $management->archive($application, 4, $admin, true);
    $check((int) $model->trackingById($application)['version'] === 5, 'vendor restore with optimistic locking');
    $content = new \App\Services\AdminContent($db);
    [$branchData, $branchErrors] = $content->validate('cabang', ['name' => 'Cabang QA MySQL', 'address' => 'Alamat sintetis', 'map_coordinates' => '-8.2, 113.7', 'display_order' => '2', 'is_active' => '1'], null);
    $check($branchErrors === [], 'branch coordinate validation');
    $branchId = $content->save('cabang', $branchData, null, 1, $admin);
    $check(count((new \App\Models\PublicContentModel($db))->branches()) === 2, 'active branch publication');
    $content->delete('cabang', $branchId, 1, $admin);
    $check(count((new \App\Models\PublicContentModel($db))->branches()) === 1, 'branch delete preserves main location');
    $id = $content->save('layanan', ['title' => 'QA service', 'slug' => 'qa-service', 'description' => 'QA', 'is_active' => 1], null, 1, $admin);
    $check(count((new \App\Models\PublicContentModel($db))->services()) === 1, 'content publication');
    $content->delete('layanan', $id, 1, $admin);
    $check((new \App\Models\PublicContentModel($db))->services() === [], 'content delete');
    // Verify real InnoDB row locks using a second independent connection.
    $other = \Config\Database::connect($settings, false);
    $other->query('SET SESSION innodb_lock_wait_timeout = 1');
    $db->transBegin();
    $db->query('SELECT id FROM ' . $db->prefixTable('admins') . ' WHERE id = ? FOR UPDATE', [$admin]);
    try {
        $other->table('admins')->where('id', $admin)->update(['name' => 'Must wait']);
        throw new RuntimeException('Concurrent write bypassed lock');
    } catch (\CodeIgniter\Database\Exceptions\DatabaseException $error) {
        $check(str_contains($error->getMessage(), 'Lock wait timeout'), 'InnoDB row lock across connections');
    } finally {
        $db->transRollback();
    }
    fwrite(STDOUT, "PASS: {$checks} MySQL integration checks.\n");
} finally {
    $other?->close();
    $db?->close();
    if ($created && preg_match('/\Ajembermart_qa_[a-f0-9]{12}\z/', $schema) === 1) {
        $control->query('DROP DATABASE `' . $schema . '`');
        fwrite(STDOUT, "Disposable MySQL schema removed.\n");
    }
    $control->close();
}
