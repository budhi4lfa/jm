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
        return $this->db->table(self::definition($resource)['table'])->where('id', $id)->get()->getRowArray();
    }

    public function listing(string $resource, string $search, string $active, int $page): array
    {
        $definition = self::definition($resource);
        $query = $this->db->table($definition['table']);
        if ($search !== '') {
            $query->like($definition['name'], $search);
        }
        if ($active !== '' && isset($definition['fields']['is_active'])) {
            $query->where('is_active', (int) $active);
        }
        $total = $query->countAllResults(false);
        $page = min(max(1, $page), max(1, (int) ceil($total / 15)));

        if (in_array($resource, ['cabang', 'banner-promo'], true)) {
            $query->orderBy('display_order')->orderBy('id');
        } else {
            $query->orderBy('id', 'DESC');
        }
        return ['rows' => $query->limit(15, ($page - 1) * 15)->get()->getResultArray(), 'total' => $total, 'page' => $page];
    }
}
