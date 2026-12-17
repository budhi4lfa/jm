<?php

namespace App\Services;

use App\Models\AdminActivityModel;
use App\Models\AdminModel;
use Throwable;

class AdminSession
{
    private const KEY = 'jembermart_admin_auth';
    // Same cost as real hashes, so unknown emails take as long as known ones.
    private const DUMMY_HASH = '$2y$' . (PASSWORD_BCRYPT_DEFAULT_COST < 10 ? '0' : '') . PASSWORD_BCRYPT_DEFAULT_COST . '$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

    public function current(): ?array
    {
        $auth = session()->get(self::KEY);
        $now = time();
        if ($auth === null) {
            return null;
        }

        $admin = $auth['expires'] > $now && $auth['last_activity'] + 1800 > $now
            ? model(AdminModel::class)->identity($auth['id'])
            : null;
        if ($admin === null || (int) $admin['session_version'] !== $auth['version'] || ! AdminModel::can($admin, 'dashboard')) {
            session()->remove(self::KEY);

            return null;
        }

        $auth['last_activity'] = $now;
        session()->set(self::KEY, $auth);

        return $admin;
    }

    public function authenticate(string $email, #[\SensitiveParameter] string $password): bool
    {
        $validEmail = strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        $admin = $validEmail ? model(AdminModel::class)->forLogin($email) : null;
        $validPassword = $password !== '' && strlen($password) <= 72 && ! str_contains($password, "\0");
        $matches = password_verify($validPassword ? $password : '', $admin['password_hash'] ?? self::DUMMY_HASH);

        if (! $matches || ! $validPassword || $admin === null || ! AdminModel::can($admin, 'dashboard')) {
            return false;
        }

        session()->regenerate(true);
        service('security')->generateHash();
        $now = time();
        session()->set(self::KEY, [
            'id' => (int) $admin['id'], 'version' => (int) $admin['session_version'],
            'last_activity' => $now, 'expires' => $now + 28800,
        ]);
        $this->record((int) $admin['id'], 'login', 'Masuk ke panel admin.');

        return true;
    }

    public function logout(): void
    {
        $admin = $this->current();
        session()->remove(self::KEY);
        session()->regenerate(true);
        service('security')->generateHash();
        if ($admin !== null) {
            $this->record((int) $admin['id'], 'logout', 'Keluar dari panel admin.');
        }
    }

    private function record(int $adminId, string $action, string $summary): void
    {
        try {
            $result = model(AdminActivityModel::class)->insert([
                'admin_id' => $adminId, 'action' => $action, 'entity_type' => 'admin_session', 'summary' => $summary,
            ]);
            if ($result === false) {
                log_message('error', 'Admin activity could not be saved.');
            }
        } catch (Throwable $error) {
            log_message('error', 'Admin activity could not be saved ({class}).', ['class' => $error::class]);
        }
    }
}
