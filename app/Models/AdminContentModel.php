<?php

namespace App\Models;

use CodeIgniter\Model;
use Config\AdminContent;
use CodeIgniter\Exceptions\PageNotFoundException;

class AdminContentModel extends Model
{
    protected $table = 'homepage_contents';

    public static function definition(string $resource): array
    {
        return AdminContent::RESOURCES[$resource] ?? throw PageNotFoundException::forPageNotFound();
    }

    public function record(string $resource, int $id): ?array
    {
        $query = $this->db->table(self::definition($resource)['table'])->where('id', $id);
        if ($resource === 'homepage') {
            $query->where('section_key !=', \Config\TitleAnimation::SECTION);
        }

        return $query->get()->getRowArray();
    }

    /** @param list<int> $ids */
    public function records(string $resource, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $query = $this->db->table(self::definition($resource)['table'])->whereIn('id', $ids);
        if ($resource === 'homepage') {
            $query->where('section_key !=', \Config\TitleAnimation::SECTION);
        }

        return $query->orderBy('id', 'DESC')->get()->getResultArray();
    }

    public function listing(string $resource, string $search, string $active, int $page): array
    {
        $definition = self::definition($resource);
        $query = $this->db->table($definition['table']);
        if ($resource === 'homepage') {
            // Title animations share this table but have their own page.
            $query->where('section_key !=', \Config\TitleAnimation::SECTION);
        }
        if ($search !== '') {
            $query->like($definition['name'], $search);
        }
        if ($active !== '' && isset($definition['fields']['is_active'])) {
            $query->where('is_active', (int) $active);
        }
        $total = $query->countAllResults(false);
        $page = min(max(1, $page), max(1, (int) ceil($total / 15)));

        if (in_array($resource, ['cabang', 'banner-promo', 'produk-promo'], true)) {
            $query->orderBy('display_order')->orderBy('id');
        } else {
            $query->orderBy('id', 'DESC');
        }
        return ['rows' => $query->limit(15, ($page - 1) * 15)->get()->getResultArray(), 'total' => $total, 'page' => $page];
    }
}
