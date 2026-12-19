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

        $admin = $auth['expires'] > $now && $auth['last_activity'] + 1800 > $now && ! $this->loggedOut($auth)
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

        $this->refreshHash($admin, $password);
        session()->regenerate(true);
        service('security')->generateHash();
        $now = time();
        session()->set(self::KEY, [
            'id' => (int) $admin['id'], 'version' => (int) $admin['session_version'],
            'last_activity' => $now, 'expires' => $now + 28800, 'login' => bin2hex(random_bytes(16)),
        ]);
        $this->record((int) $admin['id'], 'login', 'Masuk ke panel admin.');

        return true;
    }

    /** A newer PHP may use a higher cost. Old hashes would answer faster than DUMMY_HASH and reveal known emails. */
    private function refreshHash(array $admin, #[\SensitiveParameter] string $password): void
    {
        if (! password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
            return;
        }
        try {
            db_connect()->table('admins')->where('id', $admin['id'])->where('password_hash', $admin['password_hash'])
                ->update(['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        } catch (Throwable $error) {
            log_message('error', 'Admin password hash could not be refreshed ({class}).', ['class' => $error::class]);
        }
    }

    public function logout(): void
    {
        $admin = $this->current();
        $auth = session()->get(self::KEY);
        // The session ID changes every few minutes, and a copy stays behind under each old ID. This ends them all.
        if (isset($auth['login'])) {
            cache()->save('admin_logout_' . $auth['login'], 1, max(1, $auth['expires'] - time()));
        }
        session()->remove(self::KEY);
        session()->regenerate(true);
        service('security')->generateHash();
        if ($admin !== null) {
            $this->record((int) $admin['id'], 'logout', 'Keluar dari panel admin.');
        }
    }

    private function loggedOut(array $auth): bool
    {
        return isset($auth['login']) && cache()->get('admin_logout_' . $auth['login']) !== null;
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
