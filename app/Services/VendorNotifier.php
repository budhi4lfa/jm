<?php

namespace App\Services;

use App\Models\VendorApplicationModel;
use CodeIgniter\Database\BaseConnection;
use Config\Email;
use Config\VendorPortal;
use Throwable;

/**
 * Optional email notices. Nothing is sent until email.fromEmail is set in .env,
 * and a failed email never blocks the application that triggered it.
 * Revision codes are never emailed.
 */
class VendorNotifier
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    public function submitted(string $registration): void
    {
        $this->guard(function () use ($registration): void {
            $row = $this->application('a.registration_number', $registration);
            if ($row === null) {
                return;
            }
            // Anyone can type any address in the public form: no text from the form, and few emails per address.
            if (service('throttler')->check('vendor_mail_' . hash('sha256', strtolower($row['email'])), 5, DAY)) {
                $this->send($row['email'], 'Pengajuan diterima: ' . $registration, [
                    'Halo,',
                    'Pengajuan vendor Anda sudah kami terima dan menunggu peninjauan.',
                    'Nomor registrasi: ' . $registration,
                    'Cek status dengan nomor registrasi dan email ini: ' . url_to('vendor.status'),
                    'Simpan kode revisi yang tampil setelah pengajuan dikirim. Kode itu tidak kami kirim lewat email.',
                    'Abaikan email ini jika Anda tidak mengirim pengajuan ke Jember Mart.',
                ]);
            }
            $this->notifyAdmin('Pengajuan vendor baru: ' . $registration, $row, 'Pengajuan vendor baru menunggu peninjauan.');
        });
    }

    public function revised(int $id): void
    {
        $this->guard(function () use ($id): void {
            $row = $this->application('a.id', $id);
            if ($row !== null) {
                $this->notifyAdmin('Revisi vendor diterima: ' . $row['registration_number'], $row, 'Vendor sudah mengirim perbaikan dan menunggu peninjauan.');
            }
        });
    }

    public function statusChanged(int $id, string $publicNote): void
    {
        $this->guard(function () use ($id, $publicNote): void {
            $row = $this->application('a.id', $id);
            if ($row === null) {
                return;
            }
            $label = VendorApplicationModel::STATUS_LABELS[$row['status']] ?? $row['status'];
            $this->send($row['email'], 'Status pengajuan ' . $row['registration_number'] . ': ' . $label, array_filter([
                'Halo ' . $row['contact_name'] . ',',
                'Status pengajuan vendor atas nama ' . $row['name'] . ' sekarang: ' . $label . '.',
                trim($publicNote) === '' ? null : "Catatan untuk Anda:\n" . trim($publicNote),
                'Lihat rinciannya di Cek Status: ' . url_to('vendor.status'),
            ]));
        });
    }

    private function notifyAdmin(string $subject, array $row, string $message): void
    {
        $address = config(VendorPortal::class)->notifyEmail;
        if ($address !== '') {
            $this->send($address, $subject, [$message, 'Usaha: ' . $row['name'], 'Nomor registrasi: ' . $row['registration_number'],
                'Buka di panel admin: ' . url_to('admin.vendor.detail', $row['id'])]);
        }
    }

    private function application(string $column, int|string $value): ?array
    {
        return $this->db->table('vendor_applications a')->join('companies c', 'c.id = a.company_id')
            ->select('a.id, a.registration_number, a.status, c.name, c.contact_name, c.email')
            ->where($column, $value)->where('a.deleted_at', null)->get()->getRowArray();
    }

    private function send(string $to, string $subject, array $paragraphs): void
    {
        $settings = config(Email::class);
        $email = service('email');
        $email->clear();
        $email->setFrom($settings->fromEmail, $settings->fromName !== '' ? $settings->fromName : 'Jember Mart');
        $email->setTo([$to]);
        $email->setSubject($subject);
        $email->setMailType('text');
        $email->setMessage(implode("\n\n", $paragraphs) . "\n\nEmail ini dikirim otomatis oleh website Jember Mart.");
        if (! $email->send(false)) {
            // The debugger output may contain addresses, so only the failure is logged.
            log_message('error', 'Vendor notification email could not be sent.');
        }
    }

    private function guard(callable $notify): void
    {
        if (config(Email::class)->fromEmail === '') {
            return;
        }
        try {
            $notify();
        } catch (Throwable $error) {
            log_message('error', 'Vendor notification failed ({class}).', ['class' => $error::class]);
        }
    }
}
