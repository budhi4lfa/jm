<?php

namespace App\Controllers\Admin;

use App\Models\AdminContentModel;
use App\Models\PublicContentModel;
use App\Services\AdminContent;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Throwable;
use Config\AdminContent as ContentConfig;

class Content extends Manage
{
    public function homepage(): ResponseInterface
    {
        $hero = db_connect()->table('homepage_contents')->where('section_key', 'hero')->where('item_key', 'main')
            ->get()->getRowArray();

        return $this->editView('homepage', AdminContentModel::definition('homepage'), $hero ?? [
            'section_key' => 'hero', 'item_key' => 'main', 'is_active' => 1,
        ], heroEditor: true);
    }

    public function image(string $resource, string $id, string $field): ResponseInterface
    {
        $definition = AdminContentModel::definition($resource);
        $row = $this->found(model(AdminContentModel::class)->record($resource, (int) $id));
        $key = $row[$field] ?? '';
        if (($definition['fields'][$field][1] ?? '') !== 'image' || ! is_string($key) || ! jm_media_key_is_valid($key)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $root = realpath(WRITEPATH . 'uploads/media');
        $path = realpath(WRITEPATH . 'uploads/media/' . $key);
        if ($root === false || $path === false || dirname($path) !== $root || ! is_file($path)
            || ! in_array((new \finfo(FILEINFO_MIME_TYPE))->file($path), ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response->download($path, null, true)->inline()->setHeader('Cache-Control', 'private, no-store')->setHeader('X-Content-Type-Options', 'nosniff');
    }

    public function savedPreview(string $resource): ResponseInterface
    {
        $content = model(PublicContentModel::class);
        $data = ['profile' => $content->profile(), 'isHomepagePreview' => true, 'titleAnimations' => $content->titleAnimations()];
        if ($resource === 'tentang') {
            $view = 'about';
            $data += ['pageTitle' => 'Tentang Kami', 'strengths' => $content->section('strength'), 'branches' => $content->branches()];
        } else {
            $view = 'services';
            $data += ['pageTitle' => 'Layanan', 'hero' => $content->section('services_hero')[0] ?? [], 'services' => $content->services()];
        }

        return $this->response->setBody(view('Public/' . $view, $data + ['activePage' => $view], ['saveData' => false]));
    }

    public function index(string $resource): ResponseInterface
    {
        $definition = AdminContentModel::definition($resource);
        $categories = $this->filterCategories($resource);
        ['q' => $search, 'active' => $active, 'category' => $category] = $filters = $this->contentFilters($categories);
        $result = model(AdminContentModel::class)->listing($resource, $search, $active, max(1, (int) $this->text($this->request->getGet('page'))), (int) $category);

        return $this->render('Admin/content_list', $result + compact('resource', 'definition', 'search', 'active', 'category', 'categories') + [
            'pageTitle' => 'Kelola ' . $definition['label'], 'query' => $this->query($filters),
            'promoTitles' => $resource === 'produk-promo' ? array_column(db_connect()->table('promos')->select('id, title')->get()->getResultArray(), 'title', 'id') : [],
            'shownSlides' => $resource === 'banner-promo' ? array_column(model(PublicContentModel::class)->promoSlides(), 'id') : [],
            'servicesHero' => $resource === 'layanan' ? db_connect()->table('homepage_contents')->where('section_key', 'services_hero')->where('item_key', 'main')->get()->getRowArray() : null,
        ]);
    }

    public function previewAbout(): ResponseInterface
    {
        $old = db_connect()->table('company_profiles')->where('profile_key', 'main')->get()->getRowArray();
        if ((int) $this->text($this->request->getPost('preview_id')) !== (int) ($old['id'] ?? 0)) {
            return $this->response->setStatusCode(404)->setJSON(['token' => csrf_hash()]);
        }
        [$data] = (new AdminContent(db_connect()))->validate('tentang', $this->request->getPost(), $old);
        $profile = array_replace($old ?? [], $data);
        $profile['hero_background_key'] = $old['hero_background_key'] ?? null;
        $profile['draft_hero_image'] = $this->request->getPost('preview_image') === '1';
        if ($this->request->getPost('remove_hero_background_key') === '1' && ! $profile['draft_hero_image']) {
            $profile['hero_background_key'] = null;
        }
        if ($profile['hero_background_key'] !== null && jm_media_url('about-hero', $profile['hero_background_key']) !== null) {
            $profile['preview_hero_image_url'] = site_url('admin/tentang/gambar/' . $old['id'] . '/hero_background_key');
        }
        $content = model(PublicContentModel::class);
        $html = view('Public/about', [
            'profile' => $profile, 'branches' => $content->branches(), 'strengths' => $content->section('strength'),
            'pageTitle' => 'Pratinjau Tentang Kami', 'activePage' => 'about', 'isHomepagePreview' => true, 'titleAnimations' => $content->titleAnimations(),
        ], ['saveData' => false]);
        return $this->response->setJSON(['html' => $html, 'token' => csrf_hash()]);
    }

    public function previewCarousel(string $id = '0'): ResponseInterface
    {
        $old = (int) $id ? $this->found(model(AdminContentModel::class)->record('banner-promo', (int) $id)) : [];
        $slide = $old + ['title' => 'Promo Jember Mart', 'description' => '', 'image_alt' => '', 'background_mode' => 'auto', 'text_position' => 'left', 'button_label' => 'Jelajahi', 'button_target' => 'list'];
        if ($this->request->is('post')) {
            [$data] = (new AdminContent(db_connect()))->validate('banner-promo', $this->request->getPost(), $old ?: null);
            $slide = array_replace($slide, $data);
        }
        foreach (['image_key' => 'resolved_image', 'background_key' => 'resolved_background'] as $field => $resolved) {
            $slide[$field] = $old[$field] ?? null;
            $slide['draft_' . $field] = $this->request->is('post') && $this->request->getPost('preview_' . $field) === '1';
            if ($this->request->is('post') && $this->request->getPost('remove_' . $field) === '1' && ! $slide['draft_' . $field]) $slide[$field] = null;
            if ($slide[$field] !== null && jm_media_url('promo-slide', $slide[$field]) !== null) {
                $slide[$resolved] = site_url('admin/promo/banner-carousel/gambar/' . $id . '/' . $field);
            }
        }
        $html = view('Admin/carousel_preview_document', ['slides' => [$slide], 'promos' => model(PublicContentModel::class)->promos(), 'carouselSettings' => [],
            'textStill' => $this->request->is('post') && $this->request->getPost('preview_animate') !== '1'], ['saveData' => false]);
        return $this->request->is('post') ? $this->response->setJSON(['html' => $html, 'token' => csrf_hash()]) : $this->response->setBody($html);
    }

    public function form(string $resource, string $id = '0'): ResponseInterface
    {
        $definition = AdminContentModel::definition($resource);
        $row = (int) $id ? $this->found(model(AdminContentModel::class)->record($resource, (int) $id)) : [];
        if ($resource === 'homepage' && $row === [] && $this->request->getGet('bagian') === 'services_hero') {
            $row = ['section_key' => 'services_hero', 'item_key' => 'main', 'is_active' => 1];
        }
        if ($resource === 'tentang' && $row === []) {
            $main = db_connect()->table('company_profiles')->where('profile_key', 'main')->get()->getRowArray();
            if ($main !== null) {
                if ($this->request->getUri()->getRoutePath() === 'admin/tentang') {
                    return $this->editView($resource, $definition, $main);
                }
                return redirect()->to(site_url('admin/tentang/edit/' . $main['id']), 303);
            }
        }
        if (! isset($row['id'])) {
            // New content appears on the website once saved, unless the admin unticks these.
            $row += array_intersect_key(['is_active' => 1, 'is_featured' => 1], $definition['fields']);
            if ($resource === 'produk-promo') {
                $row['promo_id'] = (int) $this->text($this->request->getGet('promo'));
            }
        }
        foreach (['starts_at', 'ends_at'] as $key) {
            if (isset($row[$key])) {
                $row[$key] = (new \DateTimeImmutable($row[$key], new \DateTimeZone('UTC')))
                    ->setTimezone(new \DateTimeZone('Asia/Jakarta'))->format('Y-m-d\TH:i');
            }
        }

        foreach ($definition['fields'] as $key => [$label, $type]) {
            if ($type === 'price' && isset($row[$key])) {
                $row[$key] = number_format((int) $row[$key], 0, ',', '.');
            }
        }

        return $this->editView($resource, $definition, $row);
    }

    public function save(string $resource, string $id = '0'): ResponseInterface
    {
        $definition = AdminContentModel::definition($resource);
        $old = (int) $id ? $this->found(model(AdminContentModel::class)->record($resource, (int) $id)) : null;
        $input = $this->request->getPost();
        $service = new AdminContent(db_connect());
        [$data, $errors] = $service->validate($resource, $input, $old);
        $row = ($old ?? []) + ['record_version' => 1];
        foreach ($definition['fields'] as $key => [$label, $type]) {
            if ($type !== 'image') {
                $row[$key] = $this->text($input[$key] ?? ($type === 'checkbox' ? '0' : ''), 13000);
            }
        }
        $row['record_version'] = $this->version();
        if (in_array($resource, ['tentang', 'cabang'], true) && array_key_exists('map_coordinates', $input)) {
            $row['map_coordinates'] = $this->text($input['map_coordinates'], 100);
        }
        $newImages = [];
        try {
            // Preserve image keys from the database, never accept storage paths from a form.
            if ($errors === []) {
                foreach ($definition['fields'] as $key => [$label, $type]) {
                    if ($type !== 'image') {
                        continue;
                    }
                    $file = $this->request->getFile($key);
                    $data[$key] = $old[$key] ?? null;
                    if ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                        try {
                            $data[$key] = $service->image($file, $resource, $key, $data['section_key'] ?? '');
                            $newImages[] = $data[$key];
                        } catch (InvalidArgumentException $error) {
                            $errors[$key] = $error->getMessage();
                        }
                    } elseif ($this->request->getPost('remove_' . $key) === '1') {
                        $data[$key] = null;
                    }
                }
                if ($resource === 'promo' && empty($data['banner_key'])) {
                    $errors['banner_key'] = 'Banner promo wajib diunggah.';
                }
            }
            if ($errors === []) {
                $service->save($resource, $data, $old, $this->version(), $this->actor());
                session()->setFlashdata('admin_notice', 'Perubahan berhasil disimpan.');

                return redirect()->to(site_url('admin/' . ContentConfig::path($resource === 'pengaturan-carousel' ? 'banner-promo' : $resource)), 303);
            }
        } catch (InvalidArgumentException $error) {
            $errors['_form'] = $error->getMessage();
        } catch (Throwable $error) {
            log_message('error', 'Admin content save failed ({class}).', ['class' => $error::class]);
            $errors['_form'] = 'Perubahan gagal disimpan. Periksa keunikan data dan coba lagi.';
        }
        foreach ($newImages as $key) {
            @unlink(WRITEPATH . 'uploads/media/' . $key);
        }

        return $this->editView($resource, $definition, $row, $errors, 422);
    }

    /** Catalog products to tick for one promo. */
    public function pickProducts(string $id): ResponseInterface
    {
        $promo = $this->found(model(AdminContentModel::class)->record('promo', (int) $id));
        // "Diskon 30%" in the promo text is most likely the discount of its products.
        $discount = preg_match('/(?<!\d)([1-9]\d?)\s*%/', $promo['title'] . ' ' . $promo['description'], $match) === 1 ? $match[1] : '';

        return $this->pickView($promo, [], $discount);
    }

    public function savePicked(string $id): ResponseInterface
    {
        $promo = $this->found(model(AdminContentModel::class)->record('promo', (int) $id));
        $posted = $this->request->getPost('products');
        $posted = array_filter(is_array($posted) ? $posted : [], static fn (mixed $value): bool => is_string($value) && preg_match('/\A[1-9][0-9]{0,9}\z/', $value) === 1);
        $products = array_values(array_unique(array_map('intval', $posted)));
        $discount = $this->text($this->request->getPost('discount'), 5);
        try {
            (new AdminContent(db_connect()))->addToPromo((int) $promo['id'], $products, ctype_digit($discount) ? (int) $discount : 0, $this->actor());
        } catch (InvalidArgumentException $error) {
            return $this->pickView($promo, $products, $discount, $error->getMessage());
        } catch (Throwable $error) {
            log_message('error', 'Admin promo products failed ({class}).', ['class' => $error::class]);

            return $this->pickView($promo, $products, $discount, 'Barang gagal dimasukkan. Muat ulang halaman, lalu coba lagi.');
        }
        session()->setFlashdata('admin_notice', count($products) . ' barang masuk ke promo.');

        return redirect()->to(site_url('admin/promo/barang/' . $promo['id']), 303);
    }

    private function pickView(array $promo, array $selected, string $discount, ?string $error = null): ResponseInterface
    {
        return $this->render('Admin/promo_products_pick', compact('promo', 'selected', 'discount', 'error') + [
            'pageTitle' => 'Pilih barang promo', 'products' => $this->catalog(),
            'chosen' => array_column(db_connect()->table('promo_items')->select('id, product_id, promo_price')->where('promo_id', $promo['id'])->get()->getResultArray(), null, 'product_id'),
        ], $error === null ? 200 : 422);
    }

    /** Products a promo can choose from, grouped by category. */
    private function catalog(bool $activeOnly = true): array
    {
        return db_connect()->table('products p')->select('p.id, p.name, p.unit, p.normal_price, c.name AS category_name')->join('product_categories c', 'c.id = p.category_id')
            ->whereIn('p.is_active', $activeOnly ? [1] : [0, 1])->orderBy('c.display_order')->orderBy('c.id')->orderBy('p.name')->get()->getResultArray();
    }

    public function confirm(string $resource, string $id): ResponseInterface
    {
        $definition = AdminContentModel::definition($resource);
        $row = $this->found(model(AdminContentModel::class)->record($resource, (int) $id));
        if ($resource === 'tentang') {
            return redirect()->to(site_url('admin/tentang'), 303);
        }

        return $this->render('Admin/confirm_delete', compact('resource', 'definition', 'row') + [
            'pageTitle' => 'Hapus konten', 'contentPath' => 'admin/' . ContentConfig::path($resource),
            'slides' => $resource === 'promo' ? $this->slidesUsing([(int) $id]) : [],
        ]);
    }

    public function delete(string $resource, string $id): ResponseInterface
    {
        $this->found(model(AdminContentModel::class)->record($resource, (int) $id));
        try {
            (new AdminContent(db_connect()))->delete($resource, (int) $id, $this->version(), $this->actor());
            session()->setFlashdata('admin_notice', 'Konten berhasil dihapus.');
        } catch (InvalidArgumentException $error) {
            session()->setFlashdata('admin_error', $error->getMessage());
        } catch (Throwable $error) {
            log_message('error', 'Admin content delete failed ({class}).', ['class' => $error::class]);
            session()->setFlashdata('admin_error', 'Konten gagal dihapus. Data mungkin masih digunakan.');
        }

        return redirect()->to(site_url('admin/' . ContentConfig::path($resource)), 303);
    }

    /** The list posts the selection here first; only the confirmation page sends the confirm field. */
    public function deleteSelected(string $resource): ResponseInterface
    {
        $definition = AdminContentModel::definition($resource);
        $query = $this->query($this->contentFilters($this->filterCategories($resource)));
        $path = 'admin/' . ContentConfig::path($resource);
        $back = site_url($resource === 'homepage' ? 'admin/homepage/bagian' : $path) . $query;
        $versions = $this->selection('items');
        $rows = model(AdminContentModel::class)->records($resource, array_keys($versions));
        if ($versions === []) {
            session()->setFlashdata('admin_error', 'Pilih minimal satu konten yang ingin dihapus.');
        } elseif (count($rows) !== count($versions)) {
            session()->setFlashdata('admin_error', 'Sebagian konten sudah dihapus. Periksa daftar terbaru, lalu pilih kembali.');
        } elseif ($this->request->getPost('confirm') !== '1') {
            return $this->render('Admin/delete_selected', compact('versions', 'back') + [
                'pageTitle' => 'Hapus konten', 'field' => 'items', 'noun' => 'konten ' . $definition['label'],
                'action' => site_url($path . '/hapus') . $query,
                'explanation' => ($resource === 'produk-promo' ? 'Barang hanya dikeluarkan dari promo dan tetap ada di daftar Produk.' : 'Konten akan dihapus permanen dari database dan website publik.') . ' Aktivitas penghapusan tetap tercatat.',
                'submitLabel' => 'Ya, hapus ' . count($versions) . ' konten',
                'slides' => $resource === 'promo' ? $this->slidesUsing(array_keys($versions)) : [],
                'items' => array_map(static fn (array $row): array => [$row[$definition['name']], ($row['is_active'] ?? 1) ? 'Aktif' : 'Nonaktif'], $rows),
            ]);
        } else {
            try {
                (new AdminContent(db_connect()))->deleteMany($resource, $rows, $versions, $this->actor());
                session()->setFlashdata('admin_notice', count($versions) . ' konten berhasil dihapus.');
            } catch (InvalidArgumentException $error) {
                session()->setFlashdata('admin_error', 'Tidak ada konten yang dihapus. ' . $error->getMessage());
            } catch (Throwable $error) {
                log_message('error', 'Admin content bulk delete failed ({class}).', ['class' => $error::class]);
                session()->setFlashdata('admin_error', 'Konten gagal dihapus. Data mungkin masih digunakan.');
            }
        }

        return redirect()->to($back, 303);
    }

    /**
     * Carousel slides whose button opens one of these promos.
     *
     * @param list<int> $promos
     *
     * @return list<string> Slide titles.
     */
    private function slidesUsing(array $promos): array
    {
        return array_column(db_connect()->table('promo_slides')->select('title')->where('button_target', 'promo')
            ->whereIn('promo_id', $promos)->orderBy('display_order')->orderBy('id')->get()->getResultArray(), 'title');
    }

    /** @return array{q: string, active: string} */
    /** Category names by id for the lists that can be filtered by category. */
    private function filterCategories(string $resource): array
    {
        return $resource !== 'produk' ? [] : array_column(db_connect()->table('product_categories')->select('id, name')->orderBy('display_order')->orderBy('id')->get()->getResultArray(), 'name', 'id');
    }

    private function contentFilters(array $categories): array
    {
        $active = $this->text($this->request->getGet('active'));
        $category = $this->text($this->request->getGet('category'));

        return ['q' => $this->text($this->request->getGet('q')), 'active' => in_array($active, ['0', '1'], true) ? $active : '', 'category' => isset($categories[$category]) ? $category : ''];
    }

    private function editView(string $resource, array $definition, array $row, array $errors = [], int $status = 200, bool $heroEditor = false): ResponseInterface
    {
        return $this->render('Admin/content_form', compact('resource', 'definition', 'row', 'errors', 'heroEditor') + [
            'pageTitle' => $heroEditor ? 'CMS · Kelola Homepage' : (isset($row['id']) ? 'Edit ' : 'Tambah ') . $definition['label'],
            'categories' => db_connect()->table('product_categories')->select('id, name, is_active')->orderBy('name')->get()->getResultArray(),
            'productOptions' => $resource === 'produk-promo' ? $this->catalog(false) : [],
            'carouselPromoOptions' => in_array($resource, ['banner-promo', 'produk-promo'], true) ? db_connect()->table('promos')->select('id, title, is_active')->orderBy('title')->get()->getResultArray() : [],
        ], $status);
    }
}
