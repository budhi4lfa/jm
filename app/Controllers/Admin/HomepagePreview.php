<?php

namespace App\Controllers\Admin;

use App\Models\AdminContentModel;
use App\Models\PublicContentModel;
use App\Services\AdminContent;
use CodeIgniter\HTTP\ResponseInterface;
use Config\AdminContent as ContentConfig;

class HomepagePreview extends Manage
{
    public function index(): ResponseInterface
    {
        $section = $this->request->getGet('section');
        if (in_array($section, ['services_hero', 'promo_hero'], true)) {
            return $this->response->setBody($this->sectionPage($section));
        }
        return $this->response->setBody($this->page(model(PublicContentModel::class)->homepage($this->text($this->request->getGet('kategori'), 120))));
    }

    public function renderDraft(): ResponseInterface
    {
        $resource = $this->text($this->request->getPost('preview_resource'));
        if (! in_array($resource, ['homepage', 'kategori', 'produk', 'latar-produk'], true)) {
            return $this->response->setStatusCode(400)->setJSON(['token' => csrf_hash()]);
        }
        $id = (int) $this->text($this->request->getPost('preview_id'));
        if ($resource === 'latar-produk' && $id !== 1) {
            return $this->response->setStatusCode(404)->setJSON(['token' => csrf_hash()]);
        }
        $old = $id > 0 ? model(AdminContentModel::class)->record($resource, $id) : null;
        if ($id > 0 && $old === null) {
            return $this->response->setStatusCode(404)->setJSON(['token' => csrf_hash()]);
        }
        [$draft, $errors] = (new AdminContent(db_connect()))->validate($resource, $this->request->getPost(), $old);
        if (isset($errors['normal_price'])) {
            $draft['normal_price'] = null;
        }
        $draft['id'] = $id > 0 ? $id : PHP_INT_MAX;
        $draft['preview_record_id'] = $id;
        $draft['image_key'] = $old['image_key'] ?? null;
        $draft['draft_image'] = $this->request->getPost('preview_image') === '1';
        if ($this->request->getPost('remove_image_key') === '1' && ! $draft['draft_image']) {
            $draft['image_key'] = null;
        }
        if ($draft['image_key'] !== null && $old !== null) {
            $draft['preview_image_url'] = site_url('admin/' . ContentConfig::path($resource) . '/gambar/' . $id . '/image_key');
        }

        if ($resource === 'homepage' && in_array($draft['section_key'], ['services_hero', 'promo_hero'], true)) {
            return $this->response->setJSON(['html' => $this->sectionPage($draft['section_key'], $draft), 'token' => csrf_hash()]);
        }

        $requestedCategory = $this->text($this->request->getPost('preview_category'), 120);
        $data = model(PublicContentModel::class)->homepage($requestedCategory);
        if ($resource === 'latar-produk') {
            $data['productsBackground'] = $draft;
        } elseif ($resource === 'homepage') {
            $sections = db_connect()->table('homepage_contents')->whereIn('section_key', ['hero', 'vendor_cta', 'strength'])->get()->getResultArray();
            $sections = $this->applyDraft($sections, $draft);
            $groups = [];
            foreach ($sections as $section) {
                $groups[$section['section_key']][] = $section;
            }
            $data['hero'] = $groups['hero'][0] ?? [];
            $data['vendorCta'] = $groups['vendor_cta'][0] ?? [];
            $data['strengths'] = $groups['strength'] ?? [];
        } else {
            $categories = $data['categories'];
            if ($resource === 'kategori') {
                $categories = $this->applyDraft($categories, $draft);
            }
            $data['categories'] = $categories;
            $data['selectedCategory'] = null;
            foreach ($categories as $candidate) {
                if ($candidate['slug'] === $requestedCategory || ($resource === 'kategori' && $requestedCategory !== ''
                    && ($old['slug'] ?? '') === $requestedCategory && (int) $candidate['id'] === $id)) {
                    $data['selectedCategory'] = $candidate;
                    break;
                }
            }
            $categoryId = $data['selectedCategory']['id'] ?? null;
            $names = array_column($categories, 'name', 'id');
            $slugs = array_column($categories, 'slug', 'id');
            $query = db_connect()->table('products')->where('is_active', 1);
            $query->where($categoryId === null ? 'is_featured' : 'category_id', $categoryId ?? 1);
            $products = $query->get()->getResultArray();
            if ($resource === 'produk') {
                $visible = $categoryId === null ? $draft['is_featured'] === '1' : (int) $draft['category_id'] === (int) $categoryId;
                $products = $this->applyDraft($products, $visible ? $draft : array_replace($draft, ['is_active' => 0]));
            }
            $data['products'] = [];
            foreach ($this->ordered($products) as $product) {
                if (isset($names[$product['category_id']])) {
                    $data['products'][] = $product + ['category_name' => $names[$product['category_id']], 'category_slug' => $slugs[$product['category_id']]];
                }
            }
            $data['products'] = model(PublicContentModel::class)->withPromos($categoryId === null ? array_slice($data['products'], 0, 8) : $data['products']);
        }

        return $this->response->setJSON(['html' => $this->page($data), 'token' => csrf_hash()]);
    }

    private function applyDraft(array $rows, array $draft): array
    {
        $rows = array_filter($rows, static fn (array $row): bool => (int) $row['id'] !== $draft['id'] && (int) $row['is_active'] === 1);
        if ((int) $draft['is_active'] === 1) {
            $rows[] = $draft;
        }

        return $this->ordered($rows);
    }

    private function ordered(array $rows): array
    {
        usort($rows, static fn (array $a, array $b): int => [(int) $a['display_order'], (int) $a['id']] <=> [(int) $b['display_order'], (int) $b['id']]);
        return $rows;
    }

    private function page(array $data): string
    {
        return view('Public/home', $data + ['pageTitle' => 'Pratinjau Beranda', 'activePage' => 'home', 'isHomepagePreview' => true, 'titleAnimations' => model(PublicContentModel::class)->titleAnimations()], ['saveData' => false]);
    }

    private function sectionPage(string $section, ?array $draft = null): string
    {
        $content = model(PublicContentModel::class);
        $hero = $draft ?? ($content->section($section)[0] ?? ['section_key' => $section]);
        $view = $section === 'services_hero' ? 'services' : 'promos';
        return view('Public/' . $view, [
            'hero' => $hero, 'profile' => $content->profile(), 'services' => $content->services(),
            'promos' => $content->promos(), 'slides' => [], 'carouselSettings' => [],
            'productSummary' => $content->promoProductSummary(), 'categories' => $content->categories(),
            'pageTitle' => 'Pratinjau banner', 'activePage' => $view, 'isHomepagePreview' => true,
            'titleAnimations' => $content->titleAnimations(),
        ], ['saveData' => false]);
    }
}
