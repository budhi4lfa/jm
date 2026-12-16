<?php

namespace App\Models;

use CodeIgniter\Model;

class AdminActivityModel extends Model
{
    protected $table = 'admin_activity_logs';
    protected $allowedFields = ['admin_id', 'action', 'entity_type', 'entity_id', 'summary'];
    protected $useTimestamps = true;

    public function recent(array $admin, int $limit = 6, int $offset = 0): array
    {
        if (! AdminModel::can($admin, 'activity')) {
            return [];
        }
        $query = $this->db->table('admin_activity_logs l')->select('l.action, l.summary, l.created_at, a.name AS admin_name')
            ->join('admins a', 'a.id = l.admin_id');

        return $query->orderBy('l.created_at', 'DESC')->orderBy('l.id', 'DESC')->limit($limit, $offset)->get()->getResultArray();
    }
}
