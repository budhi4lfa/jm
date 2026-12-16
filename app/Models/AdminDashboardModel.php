<?php

namespace App\Models;

use CodeIgniter\Model;
use DateTimeImmutable;
use DateTimeZone;

class AdminDashboardModel extends Model
{
    protected $table = 'vendor_applications';

    public function vendorCounts(): array
    {
        $counts = ['total' => 0] + array_fill_keys(array_keys(VendorApplicationModel::STATUS_LABELS), 0);
        $rows = $this->builder()->where('deleted_at', null)->select('status, COUNT(*) AS quantity')->groupBy('status')->get()->getResultArray();
        foreach ($rows as $row) {
            $counts['total'] += (int) $row['quantity'];
            if (isset(VendorApplicationModel::STATUS_LABELS[$row['status']])) {
                $counts[$row['status']] = (int) $row['quantity'];
            }
        }

        return $counts;
    }

    public function monthlyApplications(): array
    {
        $utc = new DateTimeZone('UTC');
        $local = new DateTimeZone('Asia/Jakarta');
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $first = (new DateTimeImmutable('first day of this month', $local))->setTime(0, 0)->modify('-5 months');
        $series = [];
        for ($offset = 0; $offset < 6; $offset++) {
            $start = $first->modify("+{$offset} months");
            $end = $start->modify('+1 month');
            $series[] = [
                'label' => $months[(int) $start->format('n') - 1] . ' ' . $start->format('y'),
                'count' => $this->builder()->where('deleted_at', null)->where('submitted_at >=', $start->setTimezone($utc)->format('Y-m-d H:i:s'))
                    ->where('submitted_at <', $end->setTimezone($utc)->format('Y-m-d H:i:s'))->countAllResults(),
            ];
        }

        return $series;
    }

    public function latestApplications(string $search, string $status): array
    {
        $query = $this->db->table('vendor_applications a')->select('a.id, a.registration_number, a.status, a.submitted_at, c.name AS company_name')
            ->join('companies c', 'c.id = a.company_id')->where('a.deleted_at', null);
        if ($search !== '') {
            $query->groupStart()->like('a.registration_number', $search)->orLike('c.name', $search)->groupEnd();
        }
        if (isset(VendorApplicationModel::STATUS_LABELS[$status])) {
            $query->where('a.status', $status);
        }

        return $query->orderBy('a.submitted_at', 'DESC')->orderBy('a.id', 'DESC')->limit(8)->get()->getResultArray();
    }

    public function contentCounts(): array
    {
        return [
            'Produk aktif' => $this->db->table('products')->where('is_active', 1)->countAllResults(),
            'Kategori aktif' => $this->db->table('product_categories')->where('is_active', 1)->countAllResults(),
            'Promo aktif' => $this->db->table('promos')->where('is_active', 1)
                ->where('starts_at <=', gmdate('Y-m-d H:i:s'))->where('ends_at >=', gmdate('Y-m-d H:i:s'))->countAllResults(),
            'Layanan aktif' => $this->db->table('services')->where('is_active', 1)->countAllResults(),
        ];
    }
}
