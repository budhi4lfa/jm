<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class AdminActivityModel extends Model
{
    protected $table = 'admin_activity_logs';
    protected $allowedFields = ['admin_id', 'action', 'entity_type', 'entity_id', 'summary'];
    protected $useTimestamps = true;

    public function recent(array $admin, int $limit = 6, int $offset = 0, array $filters = []): array
    {
        if (! AdminModel::can($admin, 'activity')) {
            return [];
        }
        $query = $this->filtered($filters)->select('l.id, l.action, l.summary, l.created_at, a.name AS admin_name');

        return $query->orderBy('l.created_at', 'DESC')->orderBy('l.id', 'DESC')->limit($limit, $offset)->get()->getResultArray();
    }

    /** @param list<int> $ids */
    public function records(array $ids): array
    {
        return $ids === [] ? [] : $this->filtered([])->select('l.id, l.action, l.summary, l.created_at, a.name AS admin_name')
            ->whereIn('l.id', $ids)->orderBy('l.created_at', 'DESC')->orderBy('l.id', 'DESC')->get()->getResultArray();
    }

    public function total(array $filters): int
    {
        return $this->filtered($filters)->countAllResults();
    }

    private function filtered(array $filters): BaseBuilder
    {
        $zone = jm_timezone();
        $query = $this->db->table('admin_activity_logs l')->join('admins a', 'a.id = l.admin_id');
        if (($filters['q'] ?? '') !== '') {
            $query->groupStart()->like('a.name', $filters['q'])->orLike('l.summary', $filters['q'])->groupEnd();
        }
        foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
            if (($filters[$key] ?? '') !== '') {
                $time = new \DateTimeImmutable($filters[$key] . ($key === 'from' ? ' 00:00:00' : ' 23:59:59'), $zone);
                $query->where('l.created_at ' . $operator, $time->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'));
            }
        }

        return $query;
    }
}
