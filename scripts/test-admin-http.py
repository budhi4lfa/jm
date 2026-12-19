"""Run real HTTP/multipart tests against an isolated SQLite database on loopback.

Requires Python stdlib and PHP 8.2+ with sqlite3 available. Never changes .env.
Use --keep-server for browser QA; Ctrl+C stops it and removes disposable files.
"""
import argparse
import http.cookiejar
import html
import os
from pathlib import Path
import re
import shutil
import socket
import sqlite3
import subprocess
import struct
import time
import urllib.error
import urllib.parse
import urllib.request
import zlib
from datetime import datetime, timedelta, timezone

ROOT = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser()
parser.add_argument('--php', default=r'C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe')
parser.add_argument('--port', type=int, default=8087)
parser.add_argument('--keep-server', action='store_true')
parser.add_argument('--production', action='store_true', help='Verify production error pages and CSP on isolated loopback QA.')
parser.add_argument('--cleanup', action='store_true', help='Remove leftover disposable files after an interrupted test run (stop its server first).')
args = parser.parse_args()
base = f'http://127.0.0.1:{args.port}/'
database = ROOT / 'build/admin-http-test.sqlite'
qa_writable = ROOT / 'build/admin-http-writable'
upload_root = qa_writable / 'uploads/media'
vendor_dir = qa_writable / 'uploads/vendor' / ('a' * 32)
vendor_file = vendor_dir / ('b' * 32 + '.png')
session_dir = qa_writable / 'session'
def cleanup():
    # Read exact media keys owned by this test database; never infer ownership
    # from changes in the shared upload directory while the test is running.
    if database.is_file():
        with sqlite3.connect(f'file:{database.as_posix()}?mode=ro', uri=True) as connection:
            if connection.execute("SELECT name FROM sqlite_master WHERE name='db_promos'").fetchone():
                for (key,) in connection.execute('SELECT banner_key FROM db_promos'):
                    if re.fullmatch(r'[a-f0-9]{32}\.(jpg|png|webp)', key or ''):
                        (upload_root / key).unlink(missing_ok=True)
        connection.close()
    vendor_file.unlink(missing_ok=True)
    if vendor_dir.exists() and not any(vendor_dir.iterdir()):
        vendor_dir.rmdir()
    database.unlink(missing_ok=True)
    (ROOT / 'build/admin-http-stop').unlink(missing_ok=True)
    # This exact disposable directory is the only recursive cleanup target.
    resolved = qa_writable.resolve()
    assert resolved == (ROOT / 'build/admin-http-writable').resolve() and ROOT.resolve() in resolved.parents
    if resolved.exists():
        shutil.rmtree(resolved)

if args.cleanup:
    with socket.socket() as probe:
        probe.bind(('127.0.0.1', args.port))
    cleanup()
    print('Disposable HTTP test files removed.')
    raise SystemExit(0)
database.parent.mkdir(exist_ok=True)
session_dir.mkdir(parents=True, exist_ok=True)
for folder in ['cache', 'logs', 'debugbar', 'uploads']:
    (qa_writable / folder).mkdir(exist_ok=True)
if database.exists() or vendor_file.exists():
    raise SystemExit('Disposable test path exists. Finish the previous test run before retrying.')
with socket.socket() as probe:
    probe.bind(('127.0.0.1', args.port))
env = os.environ.copy()
env.update({
    'CI_ENVIRONMENT': 'testing', 'database.tests.database': str(database),
    'database.tests.DBDriver': 'SQLite3', 'app.baseURL': base,
    'database.default.database': str(database), 'database.default.DBDriver': 'SQLite3', 'database.default.DBPrefix': 'db_',
    'session.savePath': str(session_dir),
})
flags = subprocess.CREATE_NO_WINDOW if os.name == 'nt' else 0
php = [args.php, '-d', 'extension=sqlite3', '-d', 'variables_order=EGPCS', '-d', 'upload_max_filesize=5M', '-d', 'post_max_size=48M', '-d', 'max_file_uploads=24', '-d', 'display_errors=0', '-d', 'display_startup_errors=0', '-d', 'expose_php=0']
server = None
log_file = open(ROOT / 'build/admin-http-server.log', 'w', encoding='utf-8')
jar = http.cookiejar.CookieJar()
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
anonymous = urllib.request.build_opener()

def request(path, data=None, headers=None, opener=client):
    req = urllib.request.Request(base + path, data=data, headers=headers or {})
    try:
        response = opener.open(req, timeout=10)
    except urllib.error.HTTPError as error:
        response = error
    body = response.read()
    return response.status, body, response.headers, response.url

def form(path, opener=client):
    status, body, _, _ = request(path, opener=opener)
    assert status == 200, (path, status)
    token = re.search(rb'name="csrf_test_name" value="([^"]+)"', body)
    assert token, path
    return {'csrf_test_name': token.group(1).decode()}

def post(path, fields, files=None, opener=client):
    if files is None:
        return request(path, urllib.parse.urlencode(fields).encode(), opener=opener)
    boundary = 'JemberMartHttpTestBoundary'
    parts = []
    for key, value in fields.items():
        parts += [f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode()]
    for key, (name, mime, content) in files.items():
        parts += [f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"; filename="{name}"\r\nContent-Type: {mime}\r\n\r\n'.encode(), content, b'\r\n']
    parts += [f'--{boundary}--\r\n'.encode()]
    return request(path, b''.join(parts), {'Content-Type': f'multipart/form-data; boundary={boundary}'}, opener=opener)

def hidden(body, name):
    found = re.search(rb'name="' + re.escape(name.encode()) + rb'" value="([^"]+)"', body)
    assert found, name
    return found.group(1).decode()

def database_row(query, values=()):
    with sqlite3.connect(database) as connection:
        connection.row_factory = sqlite3.Row
        result = connection.execute(query, values).fetchone()
    connection.close()
    return result

def vendor_journey():
    vendor = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    initial_count = database_row('SELECT COUNT(*) n FROM db_vendor_applications')['n']
    for step in range(1, 5):
        status, body, headers, _ = request(f'layanan?tahap={step}', opener=vendor)
        assert status == 200 and b'data-vendor-guide' in body and 'no-store' in headers['Cache-Control']
        assert b'<form' not in body and b'draft_id' not in body
        controls = re.findall(rb'<(?:input|select|textarea)\b[^>]*>', body)
        assert controls and all(b' disabled' in control and b' name=' not in control for control in controls)
    assert database_row('SELECT COUNT(*) n FROM db_vendor_applications')['n'] == initial_count
    assert request('pengajuan-vendor/tahap/1', opener=vendor)[3].endswith('/pengajuan-vendor')
    status, body, _, _ = post('pengajuan-vendor/mulai', form('pengajuan-vendor', vendor), opener=vendor)
    assert status == 200
    draft = hidden(body, 'draft_id')
    assert hidden(request('pengajuan-vendor/tahap/1', opener=vendor)[1], 'draft_id') == draft
    assert request('layanan/pengajuan/tahap/1', opener=vendor)[3].endswith('/pengajuan-vendor/tahap/1')
    assert post('layanan/pengajuan/tahap/1', form('pengajuan-vendor/tahap/1', vendor) | {'draft_id': draft}, opener=vendor)[0] == 422
    assert request('pengajuan-vendor/tahap/4', opener=vendor)[3].endswith('/tahap/1')
    assert post('pengajuan-vendor/tahap/1', form('pengajuan-vendor/tahap/1', vendor) | {'draft_id': draft}, opener=vendor)[0] == 422
    company = {'name': 'Usaha Integrasi <script>alert(1)</script>', 'business_type': 'Pangan', 'legal_form': 'CV', 'nib': '', 'npwp': '', 'address': 'Alamat uji awal', 'province': 'Jawa Timur', 'regency': 'Jember', 'district': 'Kaliwates', 'postal_code': '68131', 'contact_name': 'Kontak Integrasi', 'contact_title': 'Pemilik', 'phone': '081234567890', 'email': 'integrasi@example.test'}
    company_fields = {f'company[{key}]': value for key, value in company.items()}
    assert post('pengajuan-vendor/tahap/1', form('pengajuan-vendor/tahap/1', vendor) | company_fields | {'draft_id': draft}, opener=vendor)[3].endswith('/tahap/2')
    guide = request('layanan?tahap=1', opener=vendor)[1]
    assert b'Usaha Integrasi' not in guide and b'draft_id' not in guide
    assert hidden(request('pengajuan-vendor/tahap/2', opener=vendor)[1], 'draft_id') == draft
    category = database_row("SELECT id FROM db_product_categories WHERE slug='makanan'")['id']
    def product(slot):
        values = {'name': f'Produk Integrasi {slot}', 'category_id': str(category), 'description': 'Deskripsi produk uji', 'brand': 'Merek Uji', 'offer_price': '12500.50', 'unit': 'pak', 'supply_capacity': '100 pak / bulan', 'additional_info': ''}
        return {f'products[{slot}][{key}]': value for key, value in values.items()}
    photo = vendor_file.read_bytes()
    status, body, _, _ = post('pengajuan-vendor/tahap/2', form('pengajuan-vendor/tahap/2', vendor) | product(0) | {'draft_id': draft, 'intent': 'add'}, {'products[0][photo]': ('produk0.png', 'image/png', photo)}, vendor)
    assert status == 200 and 'products[1][name]' in html.unescape(body.decode()), (status, re.findall(rb'class="vendor-(?:alert|error)"[^>]*>(.*?)<', body, re.S))
    staged = re.search(r'href="([^"]*/pengajuan-vendor/berkas/[a-f0-9]+)"', html.unescape(body.decode()))
    assert staged
    assert request(staged.group(1).removeprefix(base), opener=anonymous)[0] == 404
    fields = form('pengajuan-vendor/tahap/2', vendor) | product(0) | product(1) | {'draft_id': draft}
    assert post('pengajuan-vendor/tahap/2', fields, {'products[1][photo]': ('produk1.png', 'image/png', photo)}, vendor)[3].endswith('/tahap/3')
    assert post('pengajuan-vendor/tahap/3', form('pengajuan-vendor/tahap/3', vendor) | {'draft_id': draft, 'intent': 'back'}, opener=vendor)[3].endswith('/tahap/2')
    assert post('pengajuan-vendor/tahap/2', form('pengajuan-vendor/tahap/2', vendor) | product(0) | product(1) | {'draft_id': draft}, opener=vendor)[3].endswith('/tahap/3')
    assert post('pengajuan-vendor/tahap/3', form('pengajuan-vendor/tahap/3', vendor) | {'draft_id': draft}, opener=vendor)[0] == 422
    assert post('pengajuan-vendor/tahap/3', form('pengajuan-vendor/tahap/3', vendor) | {'draft_id': draft}, {'documents[ktp]': ('identitas-uji.png', 'image/png', photo)}, vendor)[3].endswith('/tahap/4')
    assert post('pengajuan-vendor/submit', form('pengajuan-vendor/tahap/4', vendor) | {'draft_id': draft}, opener=vendor)[0] == 422
    status, body, headers, url = post('pengajuan-vendor/submit', form('pengajuan-vendor/tahap/4', vendor) | {'draft_id': draft, 'consent': '1'}, opener=vendor)
    assert status == 200 and url.endswith('pengajuan-berhasil') and 'no-store' in headers['Cache-Control']
    registration = re.search(rb'id="registration-number">(JM-[A-F0-9]{24})', body).group(1).decode()
    revision_code = re.search(rb'id="revision-code">([A-F0-9]{32})', body).group(1).decode()
    assert post('pengajuan-vendor/submit', form('cek-status', vendor) | {'draft_id': draft, 'consent': '1'}, opener=vendor)[3].endswith('pengajuan-berhasil')
    row = database_row('SELECT id FROM db_vendor_applications WHERE registration_number=?', (registration,))
    app_id = row['id']
    assert database_row('SELECT COUNT(*) n FROM db_vendor_applications')['n'] == 2
    assert database_row('SELECT COUNT(*) n FROM db_vendor_products WHERE application_id=?', (app_id,))['n'] == 2
    assert post('cek-status', form('cek-status', vendor) | {'registration_number': registration, 'email': 'wrong@example.test'}, opener=vendor)[0] == 422
    assert post('cek-status', form('cek-status', vendor) | {'registration_number': registration, 'email': company['email']}, opener=vendor)[0] == 200
    detail = f'admin/pengajuan-vendor/detail/{app_id}'
    assert post(detail + '/status', form(detail) | {'version': '1', 'status': 'in_review'})[0] == 200
    assert post(detail + '/status', form(detail) | {'version': '2', 'status': 'needs_revision', 'public_note': 'Perbaiki alamat dan identitas', 'internal_note': 'INTERNAL_ONLY_9281', 'revision_company': '1', 'revision_documents[]': 'ktp'})[0] == 200
    assert b'INTERNAL_ONLY_9281' not in request('cek-status', opener=vendor)[1]
    assert post('cek-status/revisi', form('cek-status/revisi', vendor) | {'revision_code': '0' * 32}, opener=vendor)[0] == 422
    status, body, _, _ = post('cek-status/revisi', form('cek-status/revisi', vendor) | {'revision_code': revision_code}, opener=vendor)
    assert status == 200
    revision_draft = hidden(body, 'draft_id')
    company_fields['company[address]'] = 'Alamat hasil revisi'
    company_fields['company[email]'] = 'tampered@example.test'
    fields = form('cek-status/revisi', vendor) | company_fields | {'draft_id': revision_draft}
    assert post('cek-status/revisi/kirim', fields, {'documents[ktp]': ('identitas-revisi.png', 'image/png', photo)}, vendor)[0] == 200
    row = database_row('SELECT c.address,c.email,a.version,a.status FROM db_vendor_applications a JOIN db_companies c ON c.id=a.company_id WHERE a.id=?', (app_id,))
    assert row['version'] == 4 and row['status'] == 'in_review' and row['address'] == 'Alamat hasil revisi' and row['email'] == company['email']
    assert post(detail + '/status', form(detail) | {'version': '4', 'status': 'approved', 'public_note': 'Pengajuan disetujui'})[0] == 200
    status, body, _, _ = request('cek-status', opener=vendor)
    assert status == 200 and b'Disetujui' in body and b'INTERNAL_ONLY_9281' not in body and b'<script>alert(1)</script>' not in body
    assert database_row('SELECT COUNT(*) n FROM db_application_status_histories WHERE application_id=?', (app_id,))['n'] == 5
    assert database_row("SELECT COUNT(*) n FROM db_vendor_documents WHERE application_id=? AND document_type='ktp' AND retired_at IS NOT NULL", (app_id,))['n'] == 1

def hd_png(width=1920, height=1080):
    def chunk(kind, data):
        return struct.pack('!I', len(data)) + kind + data + struct.pack('!I', zlib.crc32(kind + data) & 0xffffffff)
    pixels = (b'\0' + b'\xaa\x22\x44' * width) * height
    return b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('!2I5B', width, height, 8, 2, 0, 0, 0)) + chunk(b'IDAT', zlib.compress(pixels)) + chunk(b'IEND', b'')

def admin_vendor_crud_journey():
    reviewer = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    assert post('admin/login', form('admin/login', reviewer) | {'email': 'reviewer@example.test', 'password': 'DisposableTest!123'}, opener=reviewer)[0] == 200
    category = str(database_row("SELECT id FROM db_product_categories WHERE slug='makanan'")['id'])
    company = {'name': 'Usaha CRUD Uji', 'business_type': 'Pangan', 'legal_form': 'CV', 'nib': '', 'npwp': '', 'address': 'Alamat pengujian', 'province': 'Jawa Timur', 'regency': 'Jember', 'district': 'Kaliwates', 'postal_code': '68131', 'contact_name': 'Kontak Uji', 'contact_title': 'Pemilik', 'phone': '081234567890', 'email': 'crud@example.test'}
    fields = {f'company[{key}]': value for key, value in company.items()}
    product = {'id': '0', 'name': 'Produk CRUD', 'category_id': category, 'description': 'Deskripsi produk', 'brand': '', 'offer_price': '12500', 'unit': 'pak', 'supply_capacity': '100 pak per bulan', 'additional_info': ''}
    fields |= {f'products[0][{key}]': value for key, value in product.items()}
    fields |= {'version': '1'}
    photo = vendor_file.read_bytes()
    status, body, _, url = post('admin/pengajuan-vendor/tambah', form('admin/pengajuan-vendor/tambah') | fields, {'photos[0]': ('produk.png', 'image/png', photo), 'documents[ktp]': ('ktp.png', 'image/png', photo)})
    assert status == 200 and '/detail/' in url, (status, url, re.findall(rb'<li>(.*?)</li>', body)[-5:])
    row = database_row("SELECT a.id, a.registration_number FROM db_vendor_applications a JOIN db_companies c ON c.id=a.company_id WHERE c.email='crud@example.test'")
    app_id = row['id']
    detail = f'admin/pengajuan-vendor/detail/{app_id}'
    assert b'Edit data pengajuan' not in request(detail, opener=reviewer)[1]
    for path in ['tambah', f'edit/{app_id}', f'hapus/{app_id}', f'pulihkan/{app_id}']:
        assert post('admin/pengajuan-vendor/' + path, form('admin/dashboard', reviewer) | {'version': '1'}, opener=reviewer)[0] == 403
    assert post(detail + '/status', form(detail, reviewer) | {'version': '1', 'status': 'needs_revision', 'public_note': 'Uji', 'revision_company': '1'}, opener=reviewer)[0] == 403
    assert post(detail + '/status', form(detail, reviewer) | {'version': '1', 'status': 'approved'}, opener=reviewer)[0] == 200
    assert database_row('SELECT status FROM db_vendor_applications WHERE id=?', (app_id,))['status'] == 'approved'
    product_id = database_row('SELECT id FROM db_vendor_products WHERE application_id=?', (app_id,))['id']
    fields['products[0][id]'] = str(product_id)
    fields['company[name]'] = 'Usaha CRUD Diperbarui'
    fields['version'] = '2'
    edit = f'admin/pengajuan-vendor/edit/{app_id}'
    assert post(edit, form(edit) | fields)[0] == 200
    assert dict(database_row('SELECT status, version FROM db_vendor_applications WHERE id=?', (app_id,))) == {'status': 'pending_review', 'version': 3}
    assert post(edit, form(edit) | fields)[0] == 422
    fields['version'] = '3'
    fields['products[0][id]'] = '1'  # Belongs to the fixture application, not this application.
    assert post(edit, form(edit) | fields)[0] == 422
    assert database_row('SELECT version FROM db_vendor_applications WHERE id=?', (app_id,))['version'] == 3
    tracker = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    assert post('cek-status', form('cek-status', tracker) | {'registration_number': row['registration_number'], 'email': company['email']}, opener=tracker)[0] == 200
    fields['products[0][id]'] = str(product_id)
    fields['company[email]'] = 'crud-updated@example.test'
    expanded = fields | {f'products[1][{key}]': value for key, value in product.items()}
    assert post(edit, form(edit) | expanded, {'photos[1]': ('produk-baru.png', 'image/png', photo), 'documents[ktp]': ('ktp-baru.png', 'image/png', photo)})[0] == 200
    assert row['registration_number'].encode() not in request('cek-status', opener=tracker)[1]
    assert database_row('SELECT COUNT(*) n FROM db_vendor_products WHERE application_id=? AND removed_at IS NULL', (app_id,))['n'] == 2
    assert database_row("SELECT COUNT(*) n FROM db_vendor_documents WHERE application_id=? AND document_type='ktp' AND retired_at IS NOT NULL", (app_id,))['n'] == 1
    fields['version'] = '4'
    assert post(edit, form(edit) | fields)[0] == 200
    assert database_row('SELECT COUNT(*) n FROM db_vendor_products WHERE application_id=? AND removed_at IS NOT NULL', (app_id,))['n'] == 1
    delete = f'admin/pengajuan-vendor/hapus/{app_id}'
    assert post(delete, form(delete) | {'version': '5'})[0] == 200
    assert request(detail, opener=reviewer)[0] == 404
    assert request(f'{detail}/dokumen/' + str(database_row('SELECT id FROM db_vendor_documents WHERE application_id=? LIMIT 1', (app_id,))['id']), opener=reviewer)[0] == 404
    assert post('cek-status', form('cek-status', tracker) | {'registration_number': row['registration_number'], 'email': fields['company[email]']}, opener=tracker)[0] == 422
    assert post(f'admin/pengajuan-vendor/pulihkan/{app_id}', form(detail) | {'version': '6'})[0] == 200
    assert dict(database_row('SELECT version, deleted_at FROM db_vendor_applications WHERE id=?', (app_id,))) == {'version': 7, 'deleted_at': None}
    assert post(detail + '/status', form(detail, reviewer) | {'version': '7', 'status': 'rejected', 'public_note': 'Belum memenuhi ketentuan'}, opener=reviewer)[0] == 200
    assert database_row('SELECT status FROM db_vendor_applications WHERE id=?', (app_id,))['status'] == 'rejected'
    print('PASS: Super Admin vendor CRUD, role restrictions, direct decisions, ownership checks, stale forms, archive and restore.', flush=True)

def branches_and_promos_journey():
    editor = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    reviewer = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    for role, opener in [('content_editor', editor), ('reviewer', reviewer)]:
        assert post('admin/login', form('admin/login', opener) | {'email': role + '@example.test', 'password': 'DisposableTest!123'}, opener=opener)[0] == 200
    path = 'admin/tentang/cabang'
    alpha = {'name': 'Cabang Uji A', 'address': 'Alamat sintetis A', 'map_coordinates': '2.168684, 117.454069', 'contact_phone': '081234567890', 'opening_hours': '08.00–21.00 WITA', 'display_order': '2', 'is_active': '1', 'record_version': '1'}
    beta = alpha | {'name': 'Cabang Uji B', 'address': 'Alamat sintetis B', 'map_coordinates': '-8.172357, 113.700302', 'display_order': '1'}
    for fields in [alpha, beta]:
        assert post(path + '/tambah', form(path + '/tambah', editor) | fields, opener=editor)[0] == 200
    a = database_row("SELECT id FROM db_company_branches WHERE name='Cabang Uji A'")['id']
    b = database_row("SELECT id FROM db_company_branches WHERE name='Cabang Uji B'")['id']
    body = request('tentang', opener=anonymous)[1]
    assert body.find(b'Cabang Uji B') < body.find(b'Cabang Uji A')
    decoded = html.unescape(body.decode())
    assert 'q=2.168684%2C117.454069' in decoded and 'query=-8.172357%2C113.700302' in decoded
    for route in ['tambah', f'edit/{a}', f'hapus/{a}']:
        assert request(path + '/' + route, opener=reviewer)[0] == 403
        assert post(path + '/' + route, form('admin/dashboard', reviewer) | alpha, opener=reviewer)[0] == 403
    assert post(path + '/tambah', alpha, opener=editor)[0] == 403
    assert post(f'{path}/edit/{a}', form(f'{path}/edit/{a}', editor) | alpha | {'map_coordinates': '91, 113'}, opener=editor)[0] == 422
    assert post(f'{path}/edit/{b}', form(f'{path}/edit/{b}', editor) | beta | {'is_active': '0'}, opener=editor)[0] == 200
    assert b'Cabang Uji B' not in request('tentang', opener=anonymous)[1]
    assert post(f'{path}/edit/{b}', form(f'{path}/edit/{b}', editor) | beta, opener=editor)[0] == 422
    assert post(f'{path}/hapus/{a}', form(f'{path}/hapus/{a}', editor) | {'record_version': '1'}, opener=editor)[0] == 200
    assert post(f'{path}/hapus/{b}', form(f'{path}/hapus/{b}', editor) | {'record_version': '2'}, opener=editor)[0] == 200
    assert b'Lokasi cabang sedang dilengkapi.' in request('tentang', opener=anonymous)[1]
    # Keep synthetic branches only in this disposable QA environment for browser checks.
    for fields in [alpha, beta]:
        assert post(path + '/tambah', form(path + '/tambah', editor) | fields, opener=editor)[0] == 200
    home = request('', opener=anonymous)[1]
    # The active vendor invitation sits below Promo Terbaru on the homepage.
    assert b'Belum ada promo yang sedang berlangsung.' in home and home.find(b'class="vendor-callout"') > home.find(b'id="promo-terbaru"') > 0
    now = datetime.now(timezone(timedelta(hours=7)))
    for i in range(6):
        fields = {'title': f'Promo Terbaru Uji {i}', 'slug': f'promo-terbaru-uji-{i}', 'description': 'Penawaran sintetis untuk pengujian tampilan.', 'starts_at': (now + timedelta(days=1) if i == 5 else now - timedelta(days=i+1)).strftime('%Y-%m-%dT%H:%M'), 'ends_at': (now + timedelta(days=3)).strftime('%Y-%m-%dT%H:%M'), 'is_active': '1', 'record_version': '1'}
        assert post('admin/promo/tambah', form('admin/promo/tambah', editor) | fields, {'banner_key': ('banner.png', 'image/png', hd_png())}, editor)[0] == 200
    home = request('', opener=anonymous)[1]
    latest = re.search(rb'<section[^>]*id="promo-terbaru"[^>]*>(.*?)</section>', home, re.S).group(1)
    assert latest.count(b'class="latest-promo-banner"') == 4
    assert b'Promo Terbaru Uji 4' not in latest and b'Promo Terbaru Uji 5' not in latest
    assert b'Lihat Semua Promo' in latest and b'Lihat Promo' in latest
    assert request('promo/promo-terbaru-uji-0', opener=anonymous)[0] == 200
    promos = request('promo', opener=anonymous)[1]
    assert 'href="#promo-aktif">Jelajahi' in html.unescape(promos.decode()) and b'id="promo-aktif"' in promos
    assert 'https://www.google.com' in request('tentang', opener=anonymous)[2]['Content-Security-Policy']
    print('PASS: branch CRUD, role checks, CSRF, coordinates, ordering, publication, latest active promos, and Explore anchor.', flush=True)
    print('PASS: full vendor journey: two products, back/forward, required files, consent, duplicate submit, tracking, scoped revision, approval, and private history.', flush=True)

def promo_background_journey():
    original = database_row("SELECT * FROM db_promos WHERE slug='promo-terbaru-uji-0'")
    path = f"admin/promo/edit/{original['id']}"
    fields = {key: original[key] for key in ['title', 'slug', 'description']}
    for key in ['starts_at', 'ends_at']:
        fields[key] = datetime.fromisoformat(original[key]).replace(tzinfo=timezone.utc).astimezone(timezone(timedelta(hours=7))).strftime('%Y-%m-%dT%H:%M')
    fields['is_active'] = '1'

    def saved():
        return database_row('SELECT * FROM db_promos WHERE id=?', (original['id'],))

    def edit(changes=None, files=None, expected=200):
        values = form(path) | fields | {'record_version': str(saved()['record_version'])} | (changes or {})
        result = post(path, values, files)
        assert result[0] == expected, (result[0], result[1][:200])
        assert saved()['banner_key'] == original['banner_key']
        return result

    assert b'data-background="auto"' in request('', opener=anonymous)[1]
    for color, foreground in [('#FAF0D0', '#000000'), ('#171717', '#ffffff')]:
        edit({'card_background_mode': 'color', 'card_background_color': color})
        assert saved()['card_background_color'] == color.lower()
        body = html.unescape(request('', opener=anonymous)[1].decode())
        assert f'--promo-background:{color.lower()};--promo-ink:{foreground}' in body
        latest = re.search(r'<section[^>]*id="promo-terbaru"[^>]*>(.*?)</section>', body, re.S).group(1)
        assert 'latest-promo-copy home-promo-card' in latest and f'--promo-background:{color.lower()};--promo-ink:{foreground}' in latest
    edit()  # An older client that only changes content preserves background settings.
    assert saved()['card_background_color'] == '#171717'
    edit({'card_background_mode': 'color', 'card_background_color': '#fff;background:url(https://evil.test)'})
    assert saved()['card_background_color'] is None
    assert b'evil.test' not in request('', opener=anonymous)[1]
    edit({'card_background_mode': 'invalid'}, expected=422)
    edit({'card_background_mode': 'photo'}, {'card_background_key': ('latarkartu.png', 'image/png', hd_png())})
    first = saved()['card_background_key']
    latest = re.search(rb'<section[^>]*id="promo-terbaru"[^>]*>(.*?)</section>', request('', opener=anonymous)[1], re.S).group(1)
    assert b'data-background="photo"' in latest and first.encode() in latest
    assert first != original['banner_key']
    assert request(f'media/promo-card/{first}', opener=anonymous)[0] == 200
    assert request(path)[1].count(b'card_background_key') > 1
    assert request(f"promo/{original['slug']}", opener=anonymous)[0] == 200
    edit({'card_background_mode': 'photo'}, {'card_background_key': ('pengganti.png', 'image/png', hd_png(1600, 900))})
    replacement = saved()['card_background_key']
    assert replacement != first
    assert request(f'media/promo-card/{first}', opener=anonymous)[0] == 404
    # Invalid image contents, low resolution and oversize are rejected server-side.
    for data in [b'<?php echo 1;', hd_png(200, 100), hd_png() + b'0' * (3 * 1024 * 1024)]:
        edit({'card_background_mode': 'photo'}, {'card_background_key': ('invalid.png', 'image/png', data)}, expected=422)
        assert saved()['card_background_key'] == replacement
    edit({'card_background_mode': 'photo', 'remove_card_background_key': '1'})
    assert saved()['card_background_key'] is None
    assert request(f'media/promo-card/{replacement}', opener=anonymous)[0] == 404
    assert b'data-background="auto"' in request('', opener=anonymous)[1]
    edit({'card_background_mode': 'photo'}, {'card_background_key': ('foto.png', 'image/png', hd_png())})
    photo = saved()['card_background_key']
    owned_photo = upload_root / photo
    assert owned_photo.parent.resolve() == upload_root.resolve() and re.fullmatch(r'[a-f0-9]{32}\.png', photo)
    contents = owned_photo.read_bytes()
    owned_photo.unlink()
    assert b'data-background="photo"' not in request('', opener=anonymous)[1]
    owned_photo.write_bytes(contents)
    edit({'card_background_mode': 'photo', 'is_active': '0'})
    assert request(f'media/promo-card/{photo}', opener=anonymous)[0] == 404
    assert request(f"admin/promo/gambar/{original['id']}/card_background_key")[0] == 200
    edit({'card_background_mode': 'photo'})
    editor = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    reviewer = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    for role, opener in [('content_editor', editor), ('reviewer', reviewer)]:
        assert post('admin/login', form('admin/login', opener) | {'email': role + '@example.test', 'password': 'DisposableTest!123'}, opener=opener)[0] == 200
    assert request(path, opener=editor)[0] == 200
    editor_fields = form(path, editor) | fields | {'record_version': str(saved()['record_version']), 'card_background_mode': 'photo'}
    assert post(path, editor_fields, opener=editor)[0] == 200
    assert request(path, opener=reviewer)[0] == 403
    assert request(f"admin/promo/gambar/{original['id']}/card_background_key", opener=reviewer)[0] == 403
    assert post(path, form('admin/dashboard', reviewer) | fields, opener=reviewer)[0] == 403
    assert post(path, fields | {'card_background_mode': 'color', 'card_background_color': '#ffffff'})[0] == 403
    print('PASS: promo card default/color/photo, replacement/removal, banner preservation, missing photo, validation, publication privacy, roles and CSRF.', flush=True)

def products_section_background_journey():
    path = 'admin/homepage/latar-produk'
    table = 'db_homepage_product_backgrounds'
    def settings():
        return database_row(f'SELECT * FROM {table} WHERE id=1')
    def edit(changes, files=None, expected=200):
        fields = form(path) | {'record_version': str(settings()['record_version'])} | changes
        result = post(path, fields, files)
        assert result[0] == expected, (result[0], result[1][:200])
        return result
    category = database_row("SELECT id FROM db_product_categories WHERE slug='makanan'")['id']
    product = {'category_id': str(category), 'name': 'Produk Background QA', 'description': 'Isi kartu harus tetap sama.', 'slug': 'produk-background-qa', 'display_order': '0', 'is_active': '1', 'is_featured': '1', 'record_version': '1'}
    assert post('admin/homepage/produk/tambah', form('admin/homepage/produk/tambah') | product)[0] == 200
    original_product = tuple(database_row("SELECT * FROM db_products WHERE slug='produk-background-qa'"))
    before = request('', opener=anonymous)[1]
    original_card = re.search(rb'<article class="surface-card product-card">.*?</article>', before, re.S).group(0)
    assert b'data-products-background="auto"' in before
    # A draft uses the real homepage without writing settings or touching cards.
    fields = form(path) | {'preview_resource': 'latar-produk', 'preview_id': '1', 'background_mode': 'color', 'background_color': '#faf0d0'}
    status, body, _, _ = post('admin/homepage/preview', fields)
    import json
    assert status == 200 and 'data-products-background="color"' in json.loads(body)['html']
    assert settings()['background_mode'] == 'auto'
    for color, ink in [('#FAF0D0', '#000000'), ('#171717', '#ffffff')]:
        edit({'background_mode': 'color', 'background_color': color})
        for query in ['', '?kategori=makanan', '?kategori=minuman']:
            body = html.unescape(request(query, opener=anonymous)[1].decode())
            assert 'data-products-background="color"' in body and f'--products-background:{color.lower()};--products-ink:{ink}' in body
        assert original_card == re.search(rb'<article class="surface-card product-card">.*?</article>', request('', opener=anonymous)[1], re.S).group(0)
    edit({'background_mode': 'color', 'background_color': '#fff;background:url(https://evil.test)'})
    assert settings()['background_color'] is None
    assert b'data-products-background="auto"' in request('', opener=anonymous)[1]
    edit({'background_mode': 'invalid'}, expected=422)
    edit({'background_mode': 'photo'}, {'image_key': ('latar.png', 'image/png', hd_png())})
    first = settings()['image_key']
    assert request(f'media/produk-latar/{first}', opener=anonymous)[0] == 200
    assert b'data-products-background="photo"' in request('?kategori=makanan', opener=anonymous)[1]
    edit({'background_mode': 'photo'}, {'image_key': ('ganti.png', 'image/png', hd_png(1600, 900))})
    replacement = settings()['image_key']
    assert replacement != first and request(f'media/produk-latar/{first}', opener=anonymous)[0] == 404
    for invalid in [b'<?php echo 1;', hd_png(200, 100), hd_png() + b'0' * (3 * 1024 * 1024)]:
        edit({'background_mode': 'photo'}, {'image_key': ('invalid.png', 'image/png', invalid)}, expected=422)
        assert settings()['image_key'] == replacement
    edit({'background_mode': 'auto'})
    assert settings()['image_key'] == replacement and request(f'media/produk-latar/{replacement}', opener=anonymous)[0] == 404
    assert request('admin/homepage/latar-produk/gambar/1/image_key')[0] == 200
    edit({'background_mode': 'photo', 'remove_image_key': '1'})
    assert settings()['image_key'] is None and b'data-products-background="auto"' in request('', opener=anonymous)[1]
    assert tuple(database_row("SELECT * FROM db_products WHERE slug='produk-background-qa'")) == original_product
    editor = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    reviewer = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    for role, opener in [('content_editor', editor), ('reviewer', reviewer)]:
        assert post('admin/login', form('admin/login', opener) | {'email': role + '@example.test', 'password': 'DisposableTest!123'}, opener=opener)[0] == 200
    assert request(path, opener=editor)[0] == 200
    editor_fields = form(path, editor) | {'background_mode': 'auto', 'record_version': str(settings()['record_version'])}
    assert post(path, editor_fields, opener=editor)[0] == 200
    assert post(path, editor_fields | form(path, editor), opener=editor)[0] == 422
    assert request(path, opener=reviewer)[0] == 403
    assert post(path, form('admin/dashboard', reviewer) | {'background_mode': 'auto', 'record_version': '1'}, opener=reviewer)[0] == 403
    assert post(path, {'background_mode': 'auto'})[0] == 403
    print('PASS: whole Products section background, draft preview, unchanged cards/data, category filters, color/photo/fallback, replacement/removal, validation, roles, stale forms and CSRF.', flush=True)

def about_appearance_journey():
    import json
    original = database_row("SELECT * FROM db_company_profiles WHERE profile_key='main'")
    path = f"admin/tentang/edit/{original['id']}"
    fields = {key: str(original[key] or '') for key in ['display_name', 'description', 'history', 'vision', 'mission', 'values_text', 'address', 'contact_phone', 'contact_email', 'latitude', 'longitude']}
    # Synthetic text is used only in this disposable QA database.
    fields |= {'history': 'Riwayat sintetis untuk pemeriksaan tampilan.', 'vision': 'Visi sintetis untuk pemeriksaan tampilan.', 'mission': '- Butir misi pertama\n- Butir misi kedua', 'values_text': '1. Nilai uji pertama\n2. Nilai uji kedua'}
    def saved():
        return database_row('SELECT * FROM db_company_profiles WHERE id=?', (original['id'],))
    def edit(changes=None, files=None, expected=200):
        values = form(path) | fields | {'record_version': str(saved()['record_version'])} | (changes or {})
        result = post(path, values, files)
        assert result[0] == expected, (result[0], result[1][:200])
        assert saved()['about_image_key'] == original['about_image_key'] and saved()['logo_key'] == original['logo_key']
        return result
    edit({'hero_background_mode': 'auto'})
    before = request('tentang', opener=anonymous)[1]
    facts = tuple(saved()[key] for key in ['history', 'vision', 'mission', 'values_text', 'description'])
    assert before.count(b'class="surface-card icon-card company-profile-card"') == 4
    assert b'data-about-background="auto"' in before
    # The contact form has a new CSRF token in every visit.
    lower = lambda page: re.sub(rb'(name="csrf_test_name" value=")[^"]+', rb'\1', page[page.index(b'<section class="jm-section section-soft" id="lokasi"'):])
    lower_sections = lower(before)
    draft_fields = form(path) | fields | {'preview_id': str(original['id']), 'hero_background_mode': 'gradient', 'hero_gradient_start': '#fff0cc', 'hero_gradient_end': '#ffffff', 'hero_gradient_angle': '90', 'display_name': 'Nama Draf QA'}
    status, body, _, _ = post('admin/preview/tentang', draft_fields)
    assert status == 200 and 'Tentang Nama Draf <span class="title-marker">QA</span>' in json.loads(body)['html']
    assert saved()['display_name'] == original['display_name'] and saved()['hero_background_mode'] == 'auto'
    for start, end, ink, overlay in [('#fff0cc', '#ffffff', '#000000', '0'), ('#200000', '#000000', '#ffffff', '0'), ('#ffffff', '#000000', '#ffffff', '1')]:
        edit({'hero_background_mode': 'gradient', 'hero_gradient_start': start, 'hero_gradient_end': end, 'hero_gradient_angle': '45'})
        body = html.unescape(request('tentang', opener=anonymous)[1].decode())
        assert 'data-about-background="gradient"' in body and f'--about-ink:{ink}' in body and f'data-about-overlay="{overlay}"' in body
        assert f'linear-gradient(45deg, {start}, {end})' in body
    edit()  # Existing clients can update text without clearing the new background settings.
    assert saved()['hero_background_mode'] == 'gradient' and saved()['hero_gradient_angle'] == 45
    edit({'hero_background_mode': 'gradient', 'hero_gradient_start': '#fff;background:url(https://evil.test)', 'hero_gradient_end': '#ffffff'})
    assert saved()['hero_gradient_start'] is None and b'data-about-background="auto"' in request('tentang', opener=anonymous)[1]
    edit({'hero_background_mode': 'invalid'}, expected=422)
    edit({'hero_gradient_angle': '361'}, expected=422)
    edit({'hero_background_mode': 'photo'}, {'hero_background_key': ('latar.png', 'image/png', hd_png())})
    first = saved()['hero_background_key']
    assert request(f'media/about-hero/{first}', opener=anonymous)[0] == 200
    assert b'data-about-background="photo"' in request('tentang', opener=anonymous)[1]
    edit({'hero_background_mode': 'photo'}, {'hero_background_key': ('pengganti.png', 'image/png', hd_png(1600, 900))})
    replacement = saved()['hero_background_key']
    assert replacement != first and request(f'media/about-hero/{first}', opener=anonymous)[0] == 404
    for invalid in [b'<?php echo 1;', hd_png(200, 100), hd_png() + b'0' * (3 * 1024 * 1024)]:
        edit({'hero_background_mode': 'photo'}, {'hero_background_key': ('invalid.png', 'image/png', invalid)}, expected=422)
        assert saved()['hero_background_key'] == replacement
    edit({'hero_background_mode': 'auto'})
    assert request(f'media/about-hero/{replacement}', opener=anonymous)[0] == 404
    assert request(f"admin/tentang/gambar/{original['id']}/hero_background_key")[0] == 200
    edit({'hero_background_mode': 'photo', 'remove_hero_background_key': '1'})
    assert saved()['hero_background_key'] is None
    assert b'data-about-background="auto"' in request('tentang', opener=anonymous)[1]
    assert tuple(saved()[key] for key in ['history', 'vision', 'mission', 'values_text', 'description']) == facts
    after = request('tentang', opener=anonymous)[1]
    assert lower(after) == lower_sections
    editor = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    reviewer = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    for role, opener in [('content_editor', editor), ('reviewer', reviewer)]:
        assert post('admin/login', form('admin/login', opener) | {'email': role + '@example.test', 'password': 'DisposableTest!123'}, opener=opener)[0] == 200
    values = form(path, editor) | fields | {'record_version': str(saved()['record_version']), 'hero_background_mode': 'auto'}
    assert post(path, values, opener=editor)[0] == 200
    assert post(path, values | form(path, editor), opener=editor)[0] == 422
    assert request(path, opener=reviewer)[0] == 403
    assert post('admin/preview/tentang', form('admin/dashboard', reviewer) | fields | {'preview_id': str(original['id'])}, opener=reviewer)[0] == 403
    assert post('admin/preview/tentang', fields)[0] == 403
    assert post(path, fields | {'hero_background_mode': 'auto'})[0] == 403
    print('PASS: About gradient contrast/overlay, preview without saving, photos, replacement/removal, unchanged facts/maps/contact/footer, validation, roles, stale forms and CSRF.', flush=True)

def carousel_journey():
    import json
    path = 'admin/promo/banner-carousel'
    original_promos = tuple(database_row('SELECT COUNT(*) n FROM db_promos'))
    before = request('promo', opener=anonymous)[1].split(b'id="promo-aktif"', 1)[1]
    defaults = {'title': 'Slide QA pertama', 'description': 'Deskripsi sintetis carousel.', 'image_alt': 'Gambar uji', 'background_mode': 'auto',
                'gradient_start': '', 'gradient_end': '', 'gradient_angle': '125', 'text_position': 'left', 'button_label': 'Jelajahi', 'button_target': 'list',
                'promo_id': '', 'display_order': '1', 'is_active': '1', 'record_version': '1'}
    assert post(path + '/tambah', form(path + '/tambah') | defaults, {'image_key': ('slide.png', 'image/png', hd_png())})[0] == 200
    row = database_row('SELECT * FROM db_promo_slides ORDER BY id DESC LIMIT 1')
    edit_path = path + f"/edit/{row['id']}"
    preview_path = path + f"/preview/{row['id']}"
    assert request(f"media/promo-slide/{row['image_key']}", opener=anonymous)[0] == 200
    assert request(preview_path)[2]['X-Frame-Options'] == 'SAMEORIGIN'
    assert request(preview_path, opener=anonymous)[3].endswith('/admin/login')
    preview = post(preview_path, form(edit_path) | defaults | {'title': 'Draf belum disimpan', 'background_mode': 'photo', 'preview_image_key': '1', 'preview_background_key': '1'})
    assert preview[0] == 200 and 'no-store' in preview[2]['Cache-Control']
    markup = json.loads(preview[1])['html']
    assert 'Draf belum disimpan' in markup and 'data-draft-field="background_key"' in markup and 'data-draft-field="image_key"' in markup
    assert database_row('SELECT title FROM db_promo_slides WHERE id=?', (row['id'],))['title'] == defaults['title']
    for field in ['image_key', 'background_key']:
        bad = defaults | {'background_mode': 'photo'}
        for content in [b'<?php echo 1;', vendor_file.read_bytes(), hd_png() + b'0' * (3 * 1024 * 1024)]:
            assert post(edit_path, form(edit_path) | bad, {field: ('invalid.png', 'image/png', content)})[0] == 422
    chosen = defaults | {'background_mode': 'photo', 'text_position': 'right'}
    assert post(edit_path, form(edit_path) | chosen, {'background_key': ('background.png', 'image/png', hd_png())})[0] == 200
    saved = database_row('SELECT * FROM db_promo_slides WHERE id=?', (row['id'],))
    assert request(f"media/promo-slide-bg/{saved['background_key']}", opener=anonymous)[0] == 200
    previous = saved
    assert post(edit_path, form(edit_path) | chosen | {'record_version': str(saved['record_version'])}, {'image_key': ('replace.png', 'image/png', hd_png(1600, 900)), 'background_key': ('replace-bg.png', 'image/png', hd_png(1600, 900))})[0] == 200
    saved = database_row('SELECT * FROM db_promo_slides WHERE id=?', (row['id'],))
    assert request(f"media/promo-slide/{previous['image_key']}", opener=anonymous)[0] == 404
    assert request(f"media/promo-slide-bg/{previous['background_key']}", opener=anonymous)[0] == 404
    assert post(edit_path, form(edit_path) | defaults)[0] == 422  # stale version
    assert post(edit_path, form(edit_path) | defaults | {'record_version': str(saved['record_version']), 'button_target': 'https://evil.test'})[0] == 422
    assert post(edit_path, form(edit_path) | chosen | {'record_version': str(saved['record_version']), 'is_active': '0'})[0] == 200
    assert request(f"media/promo-slide/{saved['image_key']}", opener=anonymous)[0] == 404
    assert request(f"media/promo-slide-bg/{saved['background_key']}", opener=anonymous)[0] == 404
    assert request(path + f"/gambar/{row['id']}/image_key")[0] == 200
    inactive = database_row('SELECT * FROM db_promo_slides WHERE id=?', (row['id'],))
    assert post(edit_path, form(edit_path) | chosen | {'record_version': str(inactive['record_version']), 'remove_background_key': '1'})[0] == 200
    assert database_row('SELECT background_key FROM db_promo_slides WHERE id=?', (row['id'],))['background_key'] is None
    assert post(path + '/tambah', form(path + '/tambah') | defaults | {'title': 'Slide QA kedua', 'display_order': '2'})[0] == 200
    settings_path = path + '/pengaturan'
    assert post(settings_path, form(settings_path) | {'record_version': '1', 'autoplay': '1', 'interval_seconds': '5'})[0] == 200
    assert b'data-autoplay="1" data-interval="5000"' in request('promo', opener=anonymous)[1]
    assert post(settings_path, form(settings_path) | {'record_version': '2', 'autoplay': '1', 'interval_seconds': '2'})[0] == 422
    assert post(edit_path, form(edit_path) | chosen | {'record_version': str(database_row('SELECT record_version FROM db_promo_slides WHERE id=?', (row['id'],))[0]), 'text_animation': 'marker'})[0] == 200
    assert b'data-text-animation="marker"' in request('promo', opener=anonymous)[1]
    assert post(path + '/tambah', defaults)[0] == 403
    for role in ['reviewer', 'content_editor']:
        actor = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        assert post('admin/login', form('admin/login', actor) | {'email': role + '@example.test', 'password': 'DisposableTest!123'}, opener=actor)[0] == 200
        if role == 'reviewer':
            for target in [path, path + '/tambah', edit_path, preview_path, settings_path]:
                assert request(target, opener=actor)[0] == 403
            assert post(preview_path, form('admin/dashboard', actor) | defaults, opener=actor)[0] == 403
        else:
            assert request(path, opener=actor)[0] == 200
            assert post(path + '/tambah', form(path + '/tambah', actor) | defaults | {'title': 'Slide QA dihapus'}, opener=actor)[0] == 200
            deleted = database_row('SELECT * FROM db_promo_slides ORDER BY id DESC LIMIT 1')
            remove_path = path + f"/hapus/{deleted['id']}"
            assert post(remove_path, form(remove_path, actor) | {'record_version': str(deleted['record_version'])}, opener=actor)[0] == 200
            assert database_row('SELECT COUNT(*) n FROM db_promo_slides WHERE id=?', (deleted['id'],))['n'] == 0
    after = request('promo', opener=anonymous)[1].split(b'id="promo-aktif"', 1)[1]
    assert before == after and tuple(database_row('SELECT COUNT(*) n FROM db_promos')) == original_promos
    print('PASS: carousel CRUD, draft preview, image validation/privacy/removal, roles, CSRF, stale forms, autoplay settings and unchanged promo list/detail content.', flush=True)

def promo_products_journey():
    catalog = 'admin/homepage/produk'
    path = 'admin/promo/produk'
    category = database_row("SELECT id FROM db_product_categories WHERE slug='makanan'")['id']
    drink = database_row("SELECT id FROM db_product_categories WHERE slug='minuman'")['id']
    promo = database_row("SELECT id FROM db_promos WHERE slug='promo-terbaru-uji-0'")['id']
    detail = 'promo/promo-terbaru-uji-0'
    product = {'name': 'Barang Promo Uji', 'slug': '', 'category_id': str(category), 'unit': '1 liter', 'normal_price': '20.000', 'description': '', 'display_order': '1', 'is_active': '1', 'record_version': '1'}
    assert b'id="barang-promo"' not in request(detail, opener=anonymous)[1]
    assert post(catalog + '/tambah', form(catalog + '/tambah') | product | {'normal_price': 'gratis'})[0] == 422
    assert post(catalog + '/tambah', form(catalog + '/tambah') | product, {'image_key': ('foto.png', 'image/png', b'<?php echo 1;')})[0] == 422
    assert post(catalog + '/tambah', form(catalog + '/tambah') | product, {'image_key': ('foto.png', 'image/png', hd_png(1200, 1200))})[0] == 200
    assert post(catalog + '/tambah', form(catalog + '/tambah') | product | {'name': 'Minuman Promo Uji', 'category_id': str(drink)})[0] == 200
    first = database_row("SELECT * FROM db_products WHERE slug='barang-promo-uji'")
    second = database_row("SELECT * FROM db_products WHERE slug='minuman-promo-uji'")
    # Pick both products for the promo in one form.
    pick = f'admin/promo/barang/{promo}'
    choice = {'products[0]': str(first['id']), 'products[1]': str(second['id']), 'discount': '25'}
    assert post(pick, choice)[0] == 403
    assert post(pick, form(pick) | choice | {'discount': '100'})[0] == 422
    assert post(pick, form(pick) | choice)[0] == 200
    assert post(pick, form(pick) | choice)[0] == 422  # already in this promo
    status, body, _, _ = request(detail, opener=anonymous)
    page = html.unescape(body.decode()).split('id="barang-promo"', 1)[1]
    assert status == 200 and 'Hemat 25%' in page and 'Rp15.000' in page and 'Barang Promo Uji' in page and 'data-filter="minuman"' in page and 'data-filter="makanan"' in page
    assert b'2 barang promo' in request('promo', opener=anonymous)[1]
    media = f"media/produk/{first['image_key']}"
    assert request(media, opener=anonymous)[0] == 200
    item = database_row(f"SELECT * FROM db_promo_items WHERE product_id={first['id']}")
    fields = {'promo_id': str(promo), 'product_id': str(first['id']), 'promo_price': '14.000', 'display_order': '1', 'is_active': '1', 'record_version': '1'}
    edit_path = path + f"/edit/{item['id']}"
    assert post(edit_path, form(edit_path) | fields | {'promo_price': '25.000'})[0] == 422
    assert post(edit_path, form(edit_path) | fields)[0] == 200
    assert post(edit_path, form(edit_path) | fields)[0] == 422  # stale version
    # Out of the promo, the product stays in its category with the normal price.
    category_page = '?kategori=makanan'
    assert 'Rp14.000' in request(category_page, opener=anonymous)[1].decode()
    reviewer = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    assert post('admin/login', form('admin/login', reviewer) | {'email': 'reviewer@example.test', 'password': 'DisposableTest!123'}, opener=reviewer)[0] == 200
    for target in [path, path + '/tambah', edit_path, pick]:
        assert request(target, opener=reviewer)[0] == 403
    assert post(edit_path, form('admin/dashboard', reviewer) | fields, opener=reviewer)[0] == 403
    assert post(pick, form('admin/dashboard', reviewer) | choice, opener=reviewer)[0] == 403
    for row, version in [(item, '2'), (database_row(f"SELECT * FROM db_promo_items WHERE product_id={second['id']}"), '1')]:
        remove_path = path + f"/hapus/{row['id']}"
        assert post(remove_path, form(remove_path) | {'record_version': version})[0] == 200
    assert database_row('SELECT COUNT(*) n FROM db_promo_items')['n'] == 0
    page = request(category_page, opener=anonymous)[1].decode()
    assert 'Barang Promo Uji' in page and 'Rp20.000</strong>' in page and 'Rp14.000' not in page
    assert request(media, opener=anonymous)[0] == 200
    for row in [first, second]:
        remove_path = catalog + f"/hapus/{row['id']}"
        assert post(remove_path, form(remove_path) | {'record_version': '1'})[0] == 200
    assert request(media, opener=anonymous)[0] == 404
    print('PASS: promo products: catalog prices, photo upload/privacy, picking for a promo, staying in the category afterwards, stale forms, roles and CSRF.', flush=True)

def oversized_request():
    # A second disposable server uses a 1 MiB PHP limit so a real parser-limit
    # test needs only 2 MiB of transfer. The application ceiling is unit-tested.
    port = args.port + 1
    with socket.socket() as probe:
        probe.bind(('127.0.0.1', port))
    other_base = f'http://127.0.0.1:{port}/'
    other_env = server_env | {'JEMBERMART_HTTP_BASE': other_base}
    limited = subprocess.Popen(php + ['-d', 'post_max_size=1M', '-S', f'127.0.0.1:{port}', '-t', 'public', 'tests/_support/admin_http_router.php'], cwd=ROOT, env=other_env, stdout=log_file, stderr=log_file, creationflags=flags)
    try:
        for _ in range(60):
            try:
                urllib.request.urlopen(other_base + 'pengajuan-vendor', timeout=2).close()
                break
            except OSError:
                time.sleep(.1)
        req = urllib.request.Request(other_base + 'pengajuan-vendor/mulai', data=b'0' * (2 * 1024 * 1024), headers={'Content-Type': 'application/x-www-form-urlencoded'})
        try:
            urllib.request.urlopen(req, timeout=20)
            raise AssertionError('Oversize body was accepted')
        except urllib.error.HTTPError as error:
            assert error.code == 413 and b'Ukuran seluruh berkas' in error.read()
    finally:
        limited.terminate()
        limited.wait(timeout=10)

try:
    subprocess.run(php + ['tests/_support/admin_http_fixture.php'], cwd=ROOT, env=env, check=True, creationflags=flags)
    vendor_dir.mkdir(parents=True, exist_ok=True)
    vendor_file.write_bytes((ROOT / 'public/assets/images/jember-mart-icon.png').read_bytes())
    server_env = env | {'CI_ENVIRONMENT': 'development', 'JEMBERMART_HTTP_QA': '1', 'JEMBERMART_HTTP_BASE': base, 'JEMBERMART_HTTP_ENV': 'production' if args.production else 'development'}
    server = subprocess.Popen(php + ['-S', f'127.0.0.1:{args.port}', '-t', 'public', 'tests/_support/admin_http_router.php'], cwd=ROOT, env=server_env, stdout=log_file, stderr=log_file, creationflags=flags)
    for _ in range(60):
        try:
            if request('admin/login')[0] == 200:
                break
        except (OSError, urllib.error.URLError):
            time.sleep(.1)
    fields = form('admin/login') | {'email': 'http-test@example.test', 'password': 'DisposableTest!123'}
    session_before_login = [cookie.value for cookie in jar if cookie.name == 'ci_session']
    status, body, _, url = post('admin/login', fields)
    assert status == 200 and url.endswith('admin/dashboard'), (status, url)
    session_after_login = [cookie.value for cookie in jar if cookie.name == 'ci_session']
    assert session_before_login and session_after_login and session_before_login != session_after_login
    print('PASS: real login and dashboard.', flush=True)
    # Authenticated download and anonymous denial, using a harmless synthetic photo.
    doc = 'admin/pengajuan-vendor/detail/1/dokumen/1'
    status, content, headers, _ = request(doc)
    assert status == 200 and content == vendor_file.read_bytes()
    assert 'no-store' in headers.get('Cache-Control', '')
    assert request(doc, opener=anonymous)[3].endswith('admin/login')
    assert request('admin/pengajuan-vendor/detail/999/dokumen/1')[0] == 404
    print('PASS: private document authorization, ownership, and no-store.', flush=True)
    # Multipart upload, real move_uploaded_file(), and publication through media route.
    fields = form('admin/promo/tambah') | {'title': 'Promo Pengujian Lokal', 'slug': 'promo-pengujian-lokal', 'description': 'Konten sintetis pengujian.', 'starts_at': '2026-01-01T00:00', 'ends_at': '2030-01-01T00:00', 'is_active': '1', 'record_version': '1'}
    banner = hd_png()
    status, body, _, url = post('admin/promo/tambah', fields, {'banner_key': ('banner.png', 'image/png', banner)})
    assert status == 200 and url.endswith('admin/promo'), (status, url)
    with sqlite3.connect(database) as connection:
        media = connection.execute("SELECT banner_key FROM db_promos WHERE slug='promo-pengujian-lokal'").fetchone()[0]
    connection.close()
    assert b'Promo Pengujian Lokal' in body and re.fullmatch(r'[a-f0-9]{32}\.png', media)
    assert request(f'media/promo/{media}', opener=anonymous)[0] == 200
    assert request('promo/promo-pengujian-lokal', opener=anonymous)[0] == 200
    assert request(f'media/promo/{media}', opener=anonymous)[1] == banner
    # MIME spoofing and oversize uploads are rejected with a field error.
    fields = form('admin/layanan/tambah') | {'title': 'Tolak unggahan', 'slug': 'tolak-unggahan', 'description': 'Uji', 'display_order': '0', 'is_active': '1', 'record_version': '1'}
    assert post('admin/layanan/tambah', fields, {'image_key': ('fake.png', 'image/png', b'<?php echo 1;')})[0] == 422
    fields = form('admin/layanan/tambah') | {k: v for k, v in fields.items() if k != 'csrf_test_name'}
    assert post('admin/layanan/tambah', fields, {'image_key': ('large.png', 'image/png', vendor_file.read_bytes() + b'0' * (3 * 1024 * 1024))})[0] == 422
    fields = form('admin/layanan/tambah') | {k: v for k, v in fields.items() if k != 'csrf_test_name'}
    assert post('admin/layanan/tambah', fields, {'image_key': ('small.png', 'image/png', vendor_file.read_bytes())})[0] == 422
    print('PASS: multipart image publishing; MIME spoofing and oversize rejected.', flush=True)
    # Inactive media cannot be fetched publicly, but remains available in CMS.
    fields = form('admin/promo/edit/1') | {'title': 'Promo Pengujian Lokal', 'slug': 'promo-pengujian-lokal', 'description': 'Konten sintetis pengujian.', 'starts_at': '2026-01-01T00:00', 'ends_at': '2030-01-01T00:00', 'record_version': '1'}
    assert post('admin/promo/edit/1', fields)[0] == 200
    assert request(f'media/promo/{media}', opener=anonymous)[0] == 404
    assert request('admin/promo/gambar/1/banner_key')[0] == 200
    assert post('admin/layanan/tambah', {'title': 'Tanpa CSRF'})[0] == 403
    print('PASS: inactive media privacy and real HTTP CSRF denial.', flush=True)
    vendor_journey()
    admin_vendor_crud_journey()
    branches_and_promos_journey()
    promo_background_journey()
    products_section_background_journey()
    about_appearance_journey()
    carousel_journey()
    promo_products_journey()
    # Error responses must not echo credentials or cookies, even in development.
    status, body, headers, _ = post('admin/login', {'email': 'http-test@example.test', 'password': 'DO_NOT_ECHO_4321'})
    assert status == 403 and b'DO_NOT_ECHO_4321' not in body and b'SYSTEMPATH' not in body
    assert headers['X-Content-Type-Options'] == 'nosniff' and 'no-store' in headers['Cache-Control']
    assert request('', opener=anonymous)[2]['X-Frame-Options'] == 'DENY'
    assert request('.user.ini', opener=anonymous)[0] == 404
    if args.production:
        assert "script-src 'self'" in headers['Content-Security-Policy']
    oversized_request()
    print('PASS: safe error pages, response security headers, and oversized request handling.', flush=True)
    attempts = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    for _ in range(6):
        assert post('admin/login', form('admin/login', attempts) | {'email': 'missing@example.test', 'password': 'WrongPassword!123'}, opener=attempts)[0] == 401
    status, _, headers, _ = post('admin/login', form('admin/login', attempts) | {'email': 'missing@example.test', 'password': 'WrongPassword!123'}, opener=attempts)
    assert status == 429 and headers['Retry-After'] == '300'
    print('PASS: login rotates the session ID; repeated failed logins are throttled.', flush=True)
    if args.keep_server:
        # Preserve only the isolated test session for browser layout QA.
        print(f'QA_READY {base} (test login: http-test@example.test / DisposableTest!123)', flush=True)
        while not (ROOT / 'build/admin-http-stop').exists():
            time.sleep(1)
except Exception:
    for log in (qa_writable / 'logs').glob('*.log'):
        shutil.copyfile(log, ROOT / 'build/admin-http-last-error.log')
    raise
finally:
    if server:
        server.terminate()
        server.wait(timeout=10)
    log_file.close()
    cleanup()
