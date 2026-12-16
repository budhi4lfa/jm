<?php

// Fixture for scripts/test-admin-http.py. Refuse to touch the configured local database.
$root = dirname(__DIR__, 2);
$database = getenv('database.tests.database');
if (getenv('CI_ENVIRONMENT') !== 'testing' || $database === false
    || str_replace('\\', '/', $database) !== str_replace('\\', '/', $root . '/build/admin-http-test.sqlite')) {
    throw new RuntimeException('Use the isolated HTTP test runner.');
}
foreach (getenv() as $key => $value) {
    if (str_starts_with($key, 'database.') || str_starts_with($key, 'app.') || str_starts_with($key, 'session.')) {
        $_ENV[$key] = $_SERVER[$key] = $value;
    }
}
define('WRITEPATH', $root . '/build/admin-http-writable/');
require $root . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
$db = db_connect('tests');
if ($db->DBDriver !== 'SQLite3' || str_replace('\\', '/', $db->database) !== str_replace('\\', '/', $database)) {
    throw new RuntimeException('Database isolation failed.');
}
service('migrations', null, $db, false)->setNamespace('App')->latest();
\Config\Database::seeder('tests')->call(\App\Database\Seeds\ContentSeeder::class);
$now = gmdate('Y-m-d H:i:s');
$db->table('admins')->insert([
    'name' => 'Admin Pengujian', 'email' => 'http-test@example.test',
    'password_hash' => password_hash('DisposableTest!123', PASSWORD_DEFAULT),
    'role' => 'super_admin', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
]);
foreach (['reviewer', 'content_editor'] as $role) {
    $db->table('admins')->insert([
        'name' => 'Pengujian ' . $role, 'email' => $role . '@example.test', 'password_hash' => password_hash('DisposableTest!123', PASSWORD_DEFAULT),
        'role' => $role, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
    ]);
}
// A sample application exercises private document access and the review form.
$db->table('companies')->insert([
    'name' => 'Perusahaan Uji Lokal', 'business_type' => 'Makanan', 'legal_form' => 'CV', 'address' => 'Alamat pengujian',
    'province' => 'Jawa Timur', 'regency' => 'Jember', 'district' => 'Kaliwates', 'postal_code' => '68131',
    'contact_name' => 'Kontak Uji', 'contact_title' => 'Pemilik', 'phone' => '081234567890', 'email' => 'vendor-test@example.test',
    'created_at' => $now, 'updated_at' => $now,
]);
$companyId = $db->insertID();
$db->table('vendor_applications')->insert([
    'company_id' => $companyId, 'registration_number' => 'JM-' . str_repeat('A', 24),
    'submission_key_hash' => hash('sha256', 'http-test'), 'revision_code_hash' => password_hash('test-revision', PASSWORD_DEFAULT),
    'status' => 'in_review', 'submitted_at' => $now, 'consented_at' => $now, 'created_at' => $now, 'updated_at' => $now,
]);
$application = $db->insertID();
$category = $db->table('product_categories')->where('slug', 'makanan')->get()->getRowArray();
$db->table('vendor_products')->insert([
    'application_id' => $application, 'category_id' => $category['id'], 'name' => 'Produk Uji', 'description' => 'Contoh produk untuk pengujian lokal.',
    'brand' => 'Merek Uji', 'offer_price' => '15000', 'unit' => 'pak', 'supply_capacity' => '100 pak per bulan',
    'created_at' => $now, 'updated_at' => $now,
]);
$product = $db->insertID();
$db->table('vendor_documents')->insert([
    'application_id' => $application, 'vendor_product_id' => $product, 'document_type' => 'product_photo',
    'storage_key' => str_repeat('a', 32) . '/' . str_repeat('b', 32) . '.png', 'original_name' => 'foto-produk-uji.png',
    'mime_type' => 'image/png', 'size_bytes' => filesize($root . '/public/assets/images/jember-mart-icon.png'),
    'created_at' => $now, 'updated_at' => $now,
]);
echo "HTTP fixture ready.\n";
