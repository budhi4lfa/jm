<?php

namespace App\Controllers\PublicSite;

use App\Controllers\BaseController;
use App\Models\PublicContentModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Website extends BaseController
{
    protected $helpers = ['url', 'public_site'];

    public function home(): string
    {
        return $this->renderPage('home', 'Beranda', model(PublicContentModel::class)->homepage($this->request->getGet('kategori')));
    }

    public function promos(): string
    {
        $content = model(PublicContentModel::class);

        return $this->renderPage('promos', 'Promo', [
            'hero' => $content->section('promo_hero')[0] ?? [],
            'slides' => $content->promoSlides(), 'carouselSettings' => $content->carouselSettings(),
            'promos' => $content->promos(), 'productSummary' => $content->promoProductSummary(), 'categories' => $content->categories(),
        ]);
    }

    public function promo(string $slug): string
    {
        $promo = model(PublicContentModel::class)->promo($slug);

        if ($promo === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->renderPage('promo', $promo['title'], [
            'promo' => $promo, 'products' => model(PublicContentModel::class)->promoProducts((int) $promo['id']), 'categories' => model(PublicContentModel::class)->categories(),
            'metaDescription' => $promo['description'], 'metaImage' => jm_media_url('promo', $promo['banner_key']),
        ], 'promos');
    }

    public function about(): string
    {
        return $this->renderPage('about', 'Tentang Kami', [
            'strengths' => model(PublicContentModel::class)->section('strength'),
            'branches' => model(PublicContentModel::class)->branches(),
        ]);
    }

    public function privacy(): string
    {
        return $this->renderPage('privacy', 'Kebijakan Privasi', ['portal' => config(\Config\VendorPortal::class)]);
    }

    private function renderPage(string $template, string $title, array $data = [], ?string $activePage = null): string
    {
        return view('Public/' . $template, $data + [
            'pageTitle' => $title,
            'activePage' => $activePage ?? $template,
            'isHomepagePreview' => false,
            'profile' => model(PublicContentModel::class)->profile(),
            'titleAnimations' => model(PublicContentModel::class)->titleAnimations(),
        ], ['saveData' => false]);
    }
}
