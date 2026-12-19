<?php

namespace App\Models;

use CodeIgniter\Model;

class AdminModel extends Model
{
    public const ROLES = [
        'super_admin' => 'Super Admin',
        'reviewer' => 'Admin Vendor',
        'content_editor' => 'Editor Konten',
    ];

    private const PERMISSIONS = [
        'super_admin' => ['dashboard', 'vendor', 'vendor_decide', 'vendor_manage', 'content', 'messages', 'admin_users', 'activity', 'settings'],
        'reviewer' => ['dashboard', 'vendor', 'vendor_decide'],
        'content_editor' => ['dashboard', 'content'],
    ];

    protected $table = 'admins';
    protected $allowedFields = ['name', 'email', 'password_hash', 'role', 'is_active', 'session_version'];
    protected $useTimestamps = true;

    public static function can(array $admin, string $permission): bool
    {
        return in_array($permission, self::PERMISSIONS[$admin['role']] ?? [], true);
    }

    public function identity(int $id): ?array
    {
        return $this->builder()->select('id, name, email, role, session_version')
            ->where('id', $id)->where('is_active', 1)->get()->getRowArray();
    }

    public function forLogin(string $email): ?array
    {
        return $this->builder()->select('id, password_hash, role, session_version')
            ->where('email', $email)->where('is_active', 1)->get()->getRowArray();
    }
}
