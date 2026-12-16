<?php

namespace App\Services;

use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;
use Config\VendorPortal;
use InvalidArgumentException;
use RuntimeException;

class VendorFiles
{
    private const MIME_EXTENSIONS = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
        'application/pdf' => ['pdf'],
    ];

    public function __construct(private readonly VendorPortal $config)
    {
    }

    public function stage(string $draft, UploadedFile $upload, bool $photo, int $remaining): array
    {
        if (! $upload->isValid() || $upload->hasMoved()) {
            throw new InvalidArgumentException('Berkas gagal diunggah. Pilih berkas yang valid dan periksa batas ukuran.');
        }

        $limit = $photo ? $this->config->maxPhotoBytes : $this->config->maxDocumentBytes;
        $size = $upload->getSize();
        if ($size < 1 || $size > $limit) {
            throw new InvalidArgumentException('Ukuran berkas harus lebih dari nol dan tidak melebihi batas unggahan.');
        }
        if ($size > $remaining) {
            throw new InvalidArgumentException('Batas total ukuran berkas untuk pengajuan ini tercapai.');
        }

        $mime = $upload->getMimeType();
        $extension = strtolower($upload->getClientExtension());
        $allowed = $photo ? ['image/jpeg', 'image/png', 'image/webp'] : ['application/pdf', 'image/jpeg', 'image/png'];
        if (! in_array($mime, $allowed, true) || ! in_array($extension, self::MIME_EXTENSIONS[$mime], true)) {
            throw new InvalidArgumentException('Format atau isi berkas tidak sesuai dengan jenis unggahan ini.');
        }

        $temporaryPath = $upload->getTempName();
        if ($mime === 'application/pdf') {
            if (file_get_contents($temporaryPath, false, null, 0, 5) !== '%PDF-') {
                throw new InvalidArgumentException('Berkas PDF tidak dapat dikenali.');
            }
        } else {
            $image = @getimagesize($temporaryPath);
            if ($image === false || $image['mime'] !== $mime || $image[0] * $image[1] > 40_000_000) {
                throw new InvalidArgumentException('Gambar tidak valid atau resolusinya terlalu besar.');
            }
        }

        $token = bin2hex(random_bytes(16));
        $key = $token . '.' . self::MIME_EXTENSIONS[$mime][0];
        $name = mb_scrub($upload->getClientName(), 'UTF-8');
        $name = preg_replace('/[\x00-\x1f\x7f\/\\\\]+/u', '_', $name);
        $directory = $this->directory('staging', $draft);
        $this->ensureDirectory($directory);
        if (! $upload->move($directory, $key)) {
            throw new RuntimeException('Could not move the vendor upload.');
        }
        @chmod($directory, 0700);
        @chmod($directory . '/' . $key, 0600);

        return [
            'token' => $token,
            'key' => $key,
            'original_name' => mb_substr(trim($name), 0, 180) ?: $key,
            'mime_type' => $mime,
            'size_bytes' => $size,
        ];
    }

    public function stagedPath(string $draft, array $file): string
    {
        return $this->path('staging', $draft, $file['key']);
    }

    public function replace(string $draft, UploadedFile $upload, ?array $previous, bool $photo, int $used): array
    {
        $remaining = $this->config->maxTotalBytes - $used + ($previous['size_bytes'] ?? 0);
        $file = $this->stage($draft, $upload, $photo, $remaining);
        if ($previous !== null) {
            $this->discardStagedFile($draft, $previous);
        }

        return $file;
    }

    public function stagedResponse(ResponseInterface $response, string $draft, array $file): ?ResponseInterface
    {
        $path = $this->stagedPath($draft, $file);
        if (! is_file($path)) {
            return null;
        }

        $download = $response->download($path, null, true)->setFileName($file['original_name']);
        if ($file['mime_type'] !== 'application/pdf') {
            $download->inline();
        }

        return $download->removeHeader('Cache-Control')->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff');
    }

    public function discardStagedFile(string $draft, array $file): void
    {
        $path = $this->stagedPath($draft, $file);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function archive(string $draft, string $batch, array $file): string
    {
        $this->ensureDirectory($this->directory('vendor', $batch));
        $destination = $this->path('vendor', $batch, $file['key']);
        if (! @copy($this->stagedPath($draft, $file), $destination)) {
            throw new RuntimeException('Could not archive the vendor file.');
        }
        @chmod($destination, 0600);

        return $batch . '/' . $file['key'];
    }

    public function discardDraft(string $draft): void
    {
        $this->discardDirectory('staging', $draft);
    }

    public function discardArchive(string $batch): void
    {
        $this->discardDirectory('vendor', $batch);
    }

    /** Files older than this belong to drafts that can no longer be opened. */
    public function stagingCutoff(): int
    {
        return time() - max(86400, $this->config->draftMaxLifetime + 3600);
    }

    /** Clean abandoned drafts at most once per hour, so no server scheduler is required. */
    public function pruneOccasionally(): void
    {
        if (cache()->get('vendor_staging_pruned') !== null) {
            return;
        }
        cache()->save('vendor_staging_pruned', 1, 3600);
        try {
            $this->pruneStaging($this->stagingCutoff());
        } catch (\Throwable $error) {
            log_message('error', 'Vendor staging cleanup failed ({class}).', ['class' => $error::class]);
        }
    }

    public function pruneStaging(int $cutoff): int
    {
        $removed = 0;
        $root = WRITEPATH . 'uploads/staging';

        foreach (glob($root . '/*', GLOB_ONLYDIR) ?: [] as $directory) {
            $id = basename($directory);
            if (! is_link($directory) && self::validToken($id) && filemtime($directory) < $cutoff) {
                $this->discardDraft($id);
                $removed += is_dir($directory) ? 0 : 1;
            }
        }

        return $removed;
    }

    public static function validToken(string $token): bool
    {
        return preg_match('/\A[a-f0-9]{32}\z/', $token) === 1;
    }

    private function directory(string $area, string $id): string
    {
        if (! self::validToken($id)) {
            throw new RuntimeException('Invalid vendor storage key.');
        }

        return WRITEPATH . 'uploads/' . $area . '/' . $id;
    }

    private function path(string $area, string $id, string $key): string
    {
        if (preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp|pdf)\z/', $key) !== 1) {
            throw new RuntimeException('Invalid vendor filename.');
        }

        return $this->directory($area, $id) . '/' . $key;
    }

    private function ensureDirectory(string $directory): void
    {
        if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Could not create vendor storage directory.');
        }
    }

    private function discardDirectory(string $area, string $id): void
    {
        $directory = $this->directory($area, $id);
        if (! is_dir($directory) || is_link($directory)) {
            return;
        }

        foreach (glob($directory . '/*') ?: [] as $path) {
            if (is_file($path) && preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp|pdf)\z/', basename($path)) === 1) {
                @unlink($path);
            }
        }
        @rmdir($directory);
    }
}
