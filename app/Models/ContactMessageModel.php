<?php

namespace App\Models;

use CodeIgniter\Model;

class ContactMessageModel extends Model
{
    public const PER_PAGE = 15;
    public const STATUS_UNREAD = 'unread';
    public const STATUS_READ = 'read';
    public const STATUS_REPLIED = 'replied';

    public const STATUS_LABELS = [
        self::STATUS_UNREAD => 'Belum dibaca',
        self::STATUS_READ => 'Sudah dibaca',
        self::STATUS_REPLIED => 'Sudah dibalas',
    ];

    /** Badge colours shared with the vendor statuses. */
    public const STATUS_TONES = [
        self::STATUS_UNREAD => 'rejected',
        self::STATUS_READ => 'pending_review',
        self::STATUS_REPLIED => 'approved',
    ];

    protected $table = 'contact_messages';
    protected $allowedFields = ['name', 'email', 'message', 'status', 'record_version'];
    protected $useTimestamps = true;

    /** @param array{q: string, status: string, from: string, to: string} $filters */
    public function listing(array $filters, int $page): array
    {
        $zone = jm_timezone();
        $query = $this->db->table($this->table);
        if ($filters['q'] !== '') {
            $query->groupStart()->like('name', $filters['q'])->orLike('email', $filters['q'])->orLike('message', $filters['q'])->groupEnd();
        }
        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }
        foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
            if ($filters[$key] !== '') {
                $time = new \DateTimeImmutable($filters[$key] . ($key === 'from' ? ' 00:00:00' : ' 23:59:59'), $zone);
                $query->where('created_at ' . $operator, $time->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'));
            }
        }
        $total = $query->countAllResults(false);
        $page = min(max(1, $page), max(1, (int) ceil($total / self::PER_PAGE)));

        return ['rows' => $query->orderBy('id', 'DESC')->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)->get()->getResultArray(), 'total' => $total, 'page' => $page];
    }

    public function record(int $id): ?array
    {
        return $this->db->table($this->table)->where('id', $id)->get()->getRowArray();
    }

    /** @param list<int> $ids */
    public function records(array $ids): array
    {
        return $ids === [] ? [] : $this->db->table($this->table)->whereIn('id', $ids)->orderBy('id', 'DESC')->get()->getResultArray();
    }

    public function unreadCount(): int
    {
        return $this->db->table($this->table)->where('status', self::STATUS_UNREAD)->countAllResults();
    }
}
