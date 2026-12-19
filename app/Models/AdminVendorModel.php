<?php

namespace App\Models;

use CodeIgniter\Model;
use CodeIgniter\Database\BaseBuilder;

class AdminVendorModel extends Model
{
    protected $table = 'vendor_applications';

    public function listing(array $filters, int $page, bool $archived = false): array
    {
        $query = $this->filteredApplications($filters, $archived)->select('a.*, c.name AS company_name, c.email');
        $total = $query->countAllResults(false);
        $page = min(max(1, $page), max(1, (int) ceil($total / 15)));

        return ['rows' => $query->orderBy('a.submitted_at', 'DESC')->orderBy('a.id', 'DESC')->limit(15, ($page - 1) * 15)->get()->getResultArray(), 'total' => $total, 'page' => $page];
    }

    /** A printed recap contains every matching application, not just the current list page. */
    public function recap(array $filters, bool $archived = false): array
    {
        $rows = $this->filteredApplications($filters, $archived)
            ->select('a.registration_number, a.status, a.submitted_at, c.name AS company_name, c.contact_name, c.phone, c.email')
            ->orderBy('a.submitted_at', 'DESC')->orderBy('a.id', 'DESC')->get()->getResultArray();
        $counts = array_fill_keys(array_keys(VendorApplicationModel::STATUS_LABELS), 0);
        foreach ($rows as $row) {
            if (isset($counts[$row['status']])) {
                $counts[$row['status']]++;
            }
        }

        return compact('rows', 'counts') + ['total' => count($rows)];
    }

    private function filteredApplications(array $filters, bool $archived): BaseBuilder
    {
        $zone = jm_timezone();
        $query = $this->db->table('vendor_applications a')->join('companies c', 'c.id = a.company_id');
        $query->where($archived ? 'a.deleted_at IS NOT NULL' : 'a.deleted_at IS NULL', null, false);
        if ($filters['q'] !== '') {
            $query->groupStart()->like('a.registration_number', $filters['q'])->orLike('c.name', $filters['q'])->orLike('c.email', $filters['q'])->groupEnd();
        }
        if ($filters['status'] !== '') {
            $query->where('a.status', $filters['status']);
        }
        foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
            if ($filters[$key] !== '') {
                $time = new \DateTimeImmutable($filters[$key] . ($key === 'from' ? ' 00:00:00' : ' 23:59:59'), $zone);
                $query->where('a.submitted_at ' . $operator, $time->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'));
            }
        }
        return $query;
    }

    /** @param list<int> $ids */
    public function activeRecords(array $ids): array
    {
        return $ids === [] ? [] : $this->db->table('vendor_applications a')->select('a.id, a.registration_number, a.status, c.name AS company_name')
            ->join('companies c', 'c.id = a.company_id')->whereIn('a.id', $ids)->where('a.deleted_at IS NULL', null, false)
            ->orderBy('a.submitted_at', 'DESC')->orderBy('a.id', 'DESC')->get()->getResultArray();
    }

    public function detail(int $id, bool $includeArchived = false): ?array
    {
        $query = $this->db->table('vendor_applications')->select('id, company_id, registration_number, status, version, submitted_at, consented_at, deleted_at, access_version')->where('id', $id);
        if (! $includeArchived) {
            $query->where('deleted_at', null);
        }
        $application = $query->get()->getRowArray();
        if ($application === null) {
            return null;
        }

        return [
            'application' => $application,
            'company' => $this->db->table('companies')->where('id', $application['company_id'])->get()->getRowArray(),
            'products' => $this->db->table('vendor_products p')->select('p.*, c.name AS category_name')
                ->join('product_categories c', 'c.id = p.category_id')->where('p.application_id', $id)->where('p.removed_at', null)->orderBy('p.id')->get()->getResultArray(),
            'documents' => $this->db->table('vendor_documents')->select('id, vendor_product_id, document_type, original_name, mime_type, size_bytes, retired_at')
                ->where('application_id', $id)->orderBy('id', 'DESC')->get()->getResultArray(),
            'histories' => $this->db->table('application_status_histories h')->select('h.*, a.name AS admin_name')
                ->join('admins a', 'a.id = h.admin_id', 'left')->where('application_id', $id)->orderBy('h.id', 'DESC')->get()->getResultArray(),
        ];
    }
}
