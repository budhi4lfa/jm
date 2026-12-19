<?php

namespace App\Services;

use App\Models\ContactMessageModel as Message;
use InvalidArgumentException;
use RuntimeException;

class ContactMessages extends AdminWrite
{
    public const NAME_MAX = 120;
    public const EMAIL_MAX = 254;
    public const MESSAGE_MIN = 10;
    public const MESSAGE_MAX = 1500;

    /** @return array{0: array<string, string>, 1: array<string, string>} */
    public function validate(array $input): array
    {
        $data = [];
        foreach (['name', 'email', 'message'] as $field) {
            $value = is_string($input[$field] ?? null) ? mb_scrub($input[$field], 'UTF-8') : '';
            // Browsers count a line break as one character but send two.
            $value = str_replace(["\r\n", "\r"], "\n", $value);
            $data[$field] = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value));
        }
        $data['name'] = preg_replace('/\s+/u', ' ', $data['name']);
        // One character over the limit is enough to be rejected; the rest must not reach the session.
        foreach (['name' => self::NAME_MAX, 'email' => self::EMAIL_MAX, 'message' => self::MESSAGE_MAX] as $field => $limit) {
            $data[$field] = mb_substr($data[$field], 0, $limit + 1);
        }
        $labels = ['name' => 'Nama lengkap', 'email' => 'Email', 'message' => 'Pesan'];
        $rules = [
            'name' => 'required|max_length[' . self::NAME_MAX . ']',
            'email' => 'required|max_length[' . self::EMAIL_MAX . ']|valid_email',
            'message' => 'required|min_length[' . self::MESSAGE_MIN . ']|max_length[' . self::MESSAGE_MAX . ']',
        ];
        $messages = [
            'required' => '{field} wajib diisi.', 'min_length' => '{field} minimal {param} karakter.', 'max_length' => '{field} maksimal {param} karakter.',
            'valid_email' => 'Masukkan alamat email yang valid, misalnya nama@contoh.com.',
        ];
        $validation = service('validation', null, false);
        foreach ($rules as $field => $rule) {
            $validation->setRule($field, $labels[$field], $rule, $messages);
        }
        $validation->run($data);

        return [$data, $validation->getErrors()];
    }

    public function receive(array $data): void
    {
        $now = gmdate('Y-m-d H:i:s');
        if (! $this->db->table('contact_messages')->insert([
            'name' => $data['name'], 'email' => $data['email'], 'message' => $data['message'],
            'status' => Message::STATUS_UNREAD, 'created_at' => $now, 'updated_at' => $now,
        ])) {
            throw new RuntimeException('Pesan gagal disimpan.');
        }
    }

    /** Opening a message marks it as read. Replied messages keep their status. */
    public function markOpened(int $id): void
    {
        $this->db->table('contact_messages')->where('id', $id)->where('status', Message::STATUS_UNREAD)
            ->set('record_version', 'record_version + 1', false)
            ->update(['status' => Message::STATUS_READ, 'updated_at' => gmdate('Y-m-d H:i:s')]);
    }

    public function changeStatus(int $id, string $status, int $version, int $actor): void
    {
        if (! isset(Message::STATUS_LABELS[$status])) {
            throw new InvalidArgumentException('Pilih status pesan yang tersedia.');
        }
        $this->transaction(function () use ($id, $status, $version, $actor): void {
            $this->requirePermission($actor, 'messages');
            $this->db->table('contact_messages')->where('id', $id)->where('record_version', $version)
                ->update(['status' => $status, 'record_version' => $version + 1, 'updated_at' => gmdate('Y-m-d H:i:s')]);
            $this->requireChanged();
            $this->audit($actor, 'update_message_status', 'contact_messages', $id, 'Pesan masuk ditandai ' . strtolower(Message::STATUS_LABELS[$status]) . '.');
        });
    }

    /**
     * Deletes every given message, or none when one of them has changed.
     *
     * @param array<int, int> $versions Record version of each message, keyed by message ID.
     */
    public function delete(array $versions, int $actor): void
    {
        $this->transaction(function () use ($versions, $actor): void {
            $this->requirePermission($actor, 'messages');
            foreach ($versions as $id => $version) {
                $this->db->table('contact_messages')->where('id', $id)->where('record_version', $version)->delete();
                $this->requireChanged();
                $this->audit($actor, 'delete_message', 'contact_messages', $id, 'Pesan masuk dihapus.');
            }
        });
    }

    private function requireChanged(): void
    {
        if ($this->db->affectedRows() !== 1) {
            throw new InvalidArgumentException('Pesan telah berubah atau dihapus. Periksa data terbaru, lalu coba kembali.');
        }
    }
}
