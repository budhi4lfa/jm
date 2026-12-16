<?php

namespace App\Models;

use CodeIgniter\Model;

class ContactMessageModel extends Model
{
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

    public function listing(int $page): array
    {
        $query = $this->db->table($this->table);
        $total = $query->countAllResults(false);
        $page = min(max(1, $page), max(1, (int) ceil($total / 15)));

        return ['rows' => $query->orderBy('id', 'DESC')->limit(15, ($page - 1) * 15)->get()->getResultArray(), 'total' => $total, 'page' => $page];
    }

    public function record(int $id): ?array
    {
        return $this->db->table($this->table)->where('id', $id)->get()->getRowArray();
    }

    public function unreadCount(): int
    {
        return $this->db->table($this->table)->where('status', self::STATUS_UNREAD)->countAllResults();
    }
}
