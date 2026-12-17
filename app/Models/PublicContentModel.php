<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class PublicContentModel extends Model
{
    /** The carousel is for a few big or seasonal promos; the rest belongs in Promo Aktif. */
    public const PROMO_SLIDE_LIMIT = 3;

    protected $table = 'homepage_contents';

    public function homepage(mixed $requested = null): array
    {
        $categories = $this->categories();
        $selectedCategory = null;
        foreach ($categories as $category) {
            if ($category['slug'] === $requested) {
                $selectedCategory = $category;
                break;
            }
        }

        return [
            'hero' => $this->section('hero')[0] ?? [],
            'vendorCta' => $this->section('vendor_cta')[0] ?? [],
            'strengths' => $this->section('strength'),
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'products' => $this->products(isset($selectedCategory['id']) ? (int) $selectedCategory['id'] : null),
            'promoProducts' => isset($selectedCategory['id']) ? $this->promoProductsInCategory((int) $selectedCategory['id']) : [],
            'productsBackground' => $this->db->table('homepage_product_backgrounds')->where('id', 1)->get()->getRowArray() ?? [],
            'promos' => $this->promos(4),
            'profile' => $this->profile(),
        ];
    }

    public function profile(): array
    {
        return $this->profileQuery()->get()->getRowArray() ?? [];
    }

    public function section(string $key): array
    {
        return $this->sectionQuery()
            ->where('section_key', $key)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()->getResultArray();
    }

    /** @return array<string, mixed> page => title animation, words => marked words per page */
    public function titleAnimations(): array
    {
        return \Config\TitleAnimation::resolve($this->section(\Config\TitleAnimation::SECTION)[0]['body'] ?? null);
    }

    public function categories(): array
    {
        return $this->categoryQuery()->orderBy('display_order')->orderBy('id')->get()->getResultArray();
    }

    public function branches(): array
    {
        return $this->db->table('company_branches')->where('is_active', 1)
            ->orderBy('display_order')->orderBy('id')->get()->getResultArray();
    }

    public function products(?int $categoryId = null): array
    {
        $query = $this->productQuery()->select('p.*, c.name AS category_name');

        if ($categoryId === null) {
            $query->where('p.is_featured', 1)->limit(8);
        } else {
            $query->where('p.category_id', $categoryId);
        }

        return $query->orderBy('p.display_order')->orderBy('p.id')->get()->getResultArray();
    }

    public function promos(?int $limit = null): array
    {
        $query = $this->promoQuery()->orderBy('starts_at', 'DESC')->orderBy('id', 'DESC');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get()->getResultArray();
    }

    public function promoProducts(int $promoId): array
    {
        return $this->promoProductQuery()->select('p.*, c.name AS category_name, c.slug AS category_slug')->where('p.promo_id', $promoId)
            ->orderBy('p.display_order')->orderBy('p.id')->get()->getResultArray();
    }

    /** Products of every running promo in one category, soonest ending first. */
    public function promoProductsInCategory(int $categoryId): array
    {
        return $this->promoProductQuery()->select('p.*, c.name AS category_name, c.slug AS category_slug, o.title AS promo_title, o.slug AS promo_slug')
            ->where('p.category_id', $categoryId)
            ->orderBy('o.ends_at')->orderBy('o.id')->orderBy('p.display_order')->orderBy('p.id')->get()->getResultArray();
    }

    /** @return array<int, array{count: int, categories: list<string>}> Published products per promo. */
    public function promoProductSummary(): array
    {
        $summary = [];
        foreach ($this->promoProductQuery()->select('p.promo_id, c.slug, COUNT(*) AS total')->groupBy('p.promo_id, c.slug')->get()->getResultArray() as $row) {
            $promo = $summary[(int) $row['promo_id']] ?? ['count' => 0, 'categories' => []];
            $summary[(int) $row['promo_id']] = ['count' => $promo['count'] + (int) $row['total'], 'categories' => [...$promo['categories'], $row['slug']]];
        }

        return $summary;
    }

    public function promo(string $slug): ?array
    {
        return $this->promoQuery()->where('slug', $slug)->get()->getRowArray();
    }

    public function services(): array
    {
        return $this->serviceQuery()->orderBy('display_order')->orderBy('id')->get()->getResultArray();
    }

    public function promoSlides(): array
    {
        return $this->db->table('promo_slides')->where('is_active', 1)->orderBy('display_order')->orderBy('id')
            ->limit(self::PROMO_SLIDE_LIMIT)->get()->getResultArray();
    }

    public function carouselSettings(): array
    {
        return $this->db->table('promo_carousel_settings')->where('id', 1)->get()->getRowArray() ?? [];
    }

    public function hasPublishedMedia(string $kind, string $key): bool
    {
        $query = match ($kind) {
            'logo' => $this->profileQuery()->where('logo_key', $key),
            'profil' => $this->profileQuery()->where('about_image_key', $key),
            'about-hero' => $this->profileQuery()->where('hero_background_mode', 'photo')->where('hero_background_key', $key),
            'bagian' => $this->sectionQuery()->where('image_key', $key),
            'kategori' => $this->categoryQuery()->where('image_key', $key),
            'produk' => $this->productQuery()->where('p.image_key', $key),
            'produk-latar' => $this->db->table('homepage_product_backgrounds')->where('id', 1)->where('background_mode', 'photo')->where('image_key', $key),
            'promo' => $this->promoQuery()->where('banner_key', $key),
            'promo-produk' => $this->promoProductQuery()->where('p.image_key', $key),
            'promo-card' => $this->promoQuery()->where('card_background_mode', 'photo')->where('card_background_key', $key),
            'promo-slide' => $this->db->table('promo_slides')->where('is_active', 1)->where('image_key', $key),
            'promo-slide-bg' => $this->db->table('promo_slides')->where('is_active', 1)->where('background_mode', 'photo')->where('background_key', $key),
            'layanan' => $this->serviceQuery()->where('image_key', $key),
            default => null,
        };

        return $query !== null && $query->select('1', false)->limit(1)->get()->getRowArray() !== null;
    }

    private function profileQuery(): BaseBuilder
    {
        return $this->db->table('company_profiles')->where('profile_key', 'main');
    }

    private function sectionQuery(): BaseBuilder
    {
        return $this->builder()->where('is_active', 1);
    }

    private function categoryQuery(): BaseBuilder
    {
        return $this->db->table('product_categories')->where('is_active', 1);
    }

    private function productQuery(): BaseBuilder
    {
        return $this->db->table('products p')
            ->join('product_categories c', 'c.id = p.category_id')
            ->where('p.is_active', 1)
            ->where('c.is_active', 1);
    }

    private function promoQuery(): BaseBuilder
    {
        $now = gmdate('Y-m-d H:i:s');

        return $this->db->table('promos')
            ->where('is_active', 1)
            ->where('starts_at <=', $now)
            ->where('ends_at >=', $now);
    }

    private function promoProductQuery(): BaseBuilder
    {
        $now = gmdate('Y-m-d H:i:s');

        return $this->db->table('promo_products p')
            ->join('product_categories c', 'c.id = p.category_id')
            ->join('promos o', 'o.id = p.promo_id')
            ->where('p.is_active', 1)
            ->where('c.is_active', 1)
            ->where('o.is_active', 1)
            ->where('o.starts_at <=', $now)
            ->where('o.ends_at >=', $now);
    }

    private function serviceQuery(): BaseBuilder
    {
        return $this->db->table('services')->where('is_active', 1);
    }
}
