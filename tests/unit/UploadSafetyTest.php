<?php

use App\Services\ImageMetadata;
use App\Services\VendorFiles;
use App\Services\VirusScanner;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Test\CIUnitTestCase;
use Config\VendorPortal;

/** Photo metadata removal and the optional ClamAV scan. */
final class UploadSafetyTest extends CIUnitTestCase
{
    private const SECRET = 'LOKASI-RAHASIA';
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function file(string $content, string $extension): string
    {
        $path = WRITEPATH . 'cache/upload-safety-' . bin2hex(random_bytes(4)) . '.' . $extension;
        file_put_contents($path, $content);

        return $this->files[] = $path;
    }

    private function photo(string $type): string
    {
        $image = imagecreatetruecolor(64, 48);
        for ($i = 0; $i < 300; $i++) {
            imagesetpixel($image, random_int(0, 63), random_int(0, 47), random_int(0, 0xFFFFFF));
        }
        ob_start();
        $type === 'jpeg' ? imagejpeg($image, null, 95) : ($type === 'png' ? imagepng($image) : imagewebp($image, null, 90));

        return ob_get_clean();
    }

    /** Little-endian EXIF with rotation 6, followed by private text. */
    private function exif(int $orientation = 6): string
    {
        return "II*\0" . pack('VvvvVvvV', 8, 1, 0x0112, 3, 1, $orientation, 0, 0) . self::SECRET;
    }

    private function segment(int $marker, string $body): string
    {
        return "\xFF" . chr($marker) . pack('n', strlen($body) + 2) . $body;
    }

    private function pixels(string $data): string
    {
        $image = imagecreatefromstring($data);
        ob_start();
        imagepng($image);

        return md5(ob_get_clean());
    }

    private function assertCleaned(string $dirty, string $original, string $extension): string
    {
        $path = $this->file($dirty, $extension);
        $this->assertTrue((new ImageMetadata())->strip($path));
        $clean = file_get_contents($path);
        $this->assertStringNotContainsString(self::SECRET, $clean);
        $this->assertSame($this->pixels($original), $this->pixels($clean));
        $this->assertFileDoesNotExist($path . '.tmp');
        $this->assertTrue((new ImageMetadata())->strip($path));
        $this->assertSame($clean, file_get_contents($path));

        return $clean;
    }

    public function testJpegLosesPrivateDataButKeepsPixelsRotationAndColorProfile(): void
    {
        $photo = $this->photo('jpeg');
        $icc = $this->segment(0xE2, "ICC_PROFILE\0\x01\x01profil");
        $dirty = substr($photo, 0, 2) . $this->segment(0xE1, "Exif\0\0" . $this->exif())
            . $this->segment(0xE1, "http://ns.adobe.com/xap/1.0/\0" . self::SECRET) . $this->segment(0xED, self::SECRET)
            . $this->segment(0xFE, self::SECRET) . $this->segment(0xE2, "MPF\0" . self::SECRET) . $icc
            . substr($photo, 2) . self::SECRET;
        $clean = $this->assertCleaned($dirty, $photo, 'jpg');
        $this->assertStringContainsString($icc, $clean);
        if (function_exists('exif_read_data')) {
            $this->assertSame(6, exif_read_data($this->file($clean, 'jpg'))['Orientation']);
        }
    }

    public function testProgressiveJpegWithSeveralScansStaysIntact(): void
    {
        $image = imagecreatefromstring($this->photo('jpeg'));
        imageinterlace($image, true);
        ob_start();
        imagejpeg($image, null, 90);
        $photo = ob_get_clean();
        $dirty = substr($photo, 0, 2) . $this->segment(0xE1, "Exif\0\0" . $this->exif(1)) . substr($photo, 2) . $photo . self::SECRET;
        $this->assertStringNotContainsString('Exif', $this->assertCleaned($dirty, $photo, 'jpg'));
    }

    public function testPngAndWebpLosePrivateData(): void
    {
        $photo = $this->photo('png');
        $chunk = static fn (string $type, string $body): string => pack('N', strlen($body)) . $type . $body . pack('N', crc32($type . $body));
        $dirty = substr($photo, 0, 33) . $chunk('tEXt', "Author\0" . self::SECRET) . $chunk('eXIf', $this->exif()) . substr($photo, 33) . self::SECRET;
        $this->assertStringContainsString('eXIf', $this->assertCleaned($dirty, $photo, 'png'));

        $photo = $this->photo('webp');
        $chunk = static fn (string $type, string $body): string => $type . pack('V', strlen($body)) . $body . (strlen($body) % 2 ? "\0" : '');
        $body = 'WEBP' . $chunk('VP8X', "\x0C\0\0\0" . substr(pack('V', 63), 0, 3) . substr(pack('V', 47), 0, 3))
            . substr($photo, 12) . $chunk('EXIF', $this->exif(1)) . $chunk('XMP ', self::SECRET);
        $clean = $this->assertCleaned('RIFF' . pack('V', strlen($body)) . $body, $photo, 'webp');
        $this->assertSame(0, ord($clean[20]) & 0x0C);
    }

    public function testBrokenImageIsLeftUntouched(): void
    {
        $path = $this->file('bukan gambar', 'jpg');
        $this->assertFalse((new ImageMetadata())->strip($path));
        $this->assertSame('bukan gambar', file_get_contents($path));
    }

    public function testScannerIsOffByDefaultAndNeverAcceptsAFileItCouldNotCheck(): void
    {
        $path = $this->file('%PDF-aman', 'pdf');
        $this->assertFalse((new VirusScanner((new VendorPortal())->clamavAddress))->enabled());
        (new VirusScanner(''))->check($path);

        $this->expectException(RuntimeException::class);
        (new VirusScanner('tcp://127.0.0.1:1', 2))->check($path);
    }

    private function upload(string $path, string $name, string $mime): UploadedFile
    {
        return new class ($path, $name, $mime, filesize($path), UPLOAD_ERR_OK) extends UploadedFile {
            public function isValid(): bool
            {
                return true;
            }

            public function move(string $targetPath, ?string $name = null, bool $overwrite = false): bool
            {
                return copy($this->getTempName(), $targetPath . '/' . $name);
            }
        };
    }

    public function testLongVendorFileNameCannotChangeTheFileType(): void
    {
        $path = $this->file($this->photo('png') . '<p>uji</p>', 'png');
        $files = new VendorFiles(new VendorPortal());
        $draft = bin2hex(random_bytes(16));
        try {
            $file = $files->stage($draft, $this->upload($path, str_repeat('a', 175) . '.html.png', 'image/png'), true, 1000000);
            $this->assertSame(180, mb_strlen($file['original_name']));
            $this->assertStringEndsWith('.png', $file['original_name']);

            $response = $files->stagedResponse(service('response'), $draft, $file);
            $response->buildHeaders();
            $this->assertSame('image/png', $response->getHeaderLine('Content-Type'));
        } finally {
            $files->discardDraft($draft);
        }
    }

    public function testStoredNamesFromBeforeTheFixAreServedByTheirRealType(): void
    {
        $path = $this->file($this->photo('webp'), 'webp');
        foreach (['image/webp' => 'image/webp', 'text/html' => 'application/octet-stream'] as $mime => $expected) {
            $response = VendorFiles::fileResponse(service('response'), $path, str_repeat('a', 175) . '.html', $mime);
            $response->inline()->buildHeaders();
            $this->assertSame($expected, $response->getHeaderLine('Content-Type'));
            $this->assertDoesNotMatchRegularExpression('/\.html"/', $response->getHeaderLine('Content-Disposition'));
        }
        $this->assertSame('Foto Produk.jpg', VendorFiles::safeName('Foto Produk.JPG', 'image/jpeg'));
        $this->assertSame('nib.pdf', VendorFiles::safeName(' nib.pdf ', 'application/pdf'));
        $this->assertSame('berkas.png', VendorFiles::safeName('.png', 'image/png'));
    }

    public function testVendorUploadStopsWhenStorageIsFull(): void
    {
        $path = $this->file($this->photo('png'), 'png');
        $draft = bin2hex(random_bytes(16));
        $used = (new VendorFiles(new VendorPortal()))->storedBytes();

        $room = new VendorPortal();
        $room->maxStorageBytes = $used + filesize($path);
        $files = new VendorFiles($room);
        try {
            $files->stage($draft, $this->upload($path, 'foto.png', 'image/png'), true, 1000000);
            $this->assertSame($used + filesize($path), $files->storedBytes());

            $disk = new VendorPortal();
            $disk->minFreeBytes = PHP_INT_MAX;
            foreach ([$files, new VendorFiles($room), new VendorFiles($disk)] as $full) {
                try {
                    $full->stage($draft, $this->upload($path, 'foto.png', 'image/png'), true, 1000000);
                    $this->fail('A full storage must reject the upload.');
                } catch (InvalidArgumentException $error) {
                    $this->assertStringContainsString('Penyimpanan berkas sedang penuh', $error->getMessage());
                }
            }
            $this->assertCount(1, glob(WRITEPATH . 'uploads/staging/' . $draft . '/*'));
        } finally {
            $files->discardDraft($draft);
        }
    }

    public function testVendorUploadWaitsForAnotherUploadBeforeItCountsTheStorage(): void
    {
        $path = $this->file($this->photo('png'), 'png');
        $draft = bin2hex(random_bytes(16));
        $other = WRITEPATH . 'uploads/staging/' . bin2hex(random_bytes(16));
        $room = new VendorPortal();
        $room->maxStorageBytes = (new VendorFiles($room))->storedBytes() + filesize($path);
        // Another request holds the lock, and stores its file just before it releases the lock.
        $code = '$lock = fopen($argv[1], "c"); flock($lock, LOCK_EX); echo "siap\n"; usleep(700000); mkdir($argv[2], 0700, true); file_put_contents($argv[2] . "/lain.png", "x");';
        $process = proc_open([PHP_BINARY, '-r', $code, '--', WRITEPATH . 'cache/vendor_storage.lock', $other], [1 => ['pipe', 'w']], $pipes);
        try {
            $this->assertSame("siap\n", fgets($pipes[1]));
            (new VendorFiles($room))->stage($draft, $this->upload($path, 'foto.png', 'image/png'), true, 1000000);
            $this->fail('The upload must count the file of the other request.');
        } catch (InvalidArgumentException $error) {
            $this->assertStringContainsString('Penyimpanan berkas sedang penuh', $error->getMessage());
            $this->assertDirectoryDoesNotExist(WRITEPATH . 'uploads/staging/' . $draft);
        } finally {
            proc_close($process);
            @unlink($other . '/lain.png');
            @rmdir($other);
            (new VendorFiles($room))->discardDraft($draft);
        }
    }

    public function testVendorUploadIsScannedBeforeItIsStored(): void
    {
        $process = proc_open([PHP_BINARY, SUPPORTPATH . 'fake_clamd.php'], [1 => ['pipe', 'w'], 2 => ['file', WRITEPATH . 'cache/fake-clamd.log', 'w']], $pipes);
        $this->files[] = WRITEPATH . 'cache/fake-clamd.log';
        try {
            $address = 'tcp://' . trim(fgets($pipes[1]));
            $scanner = new VirusScanner($address, 5);
            $this->assertTrue($scanner->ping());
            $scanner->check($this->file('%PDF-aman' . str_repeat('x', 200000), 'pdf'));
            try {
                $scanner->check($this->file('%PDF-RUSAK', 'pdf'));
                $this->fail('An inconclusive scan must not pass.');
            } catch (RuntimeException $error) {
                $this->assertSame('Virus scan failed.', $error->getMessage());
            }

            $config = new VendorPortal();
            $config->clamavAddress = $address;
            $path = $this->file("%PDF-1.4\nUJI-VIRUS", 'pdf');
            $draft = bin2hex(random_bytes(16));
            $upload = new class ($path, 'dokumen.pdf', 'application/pdf', filesize($path), UPLOAD_ERR_OK) extends UploadedFile {
                public function isValid(): bool
                {
                    return true;
                }
            };
            try {
                (new VendorFiles($config))->stage($draft, $upload, false, 1000000);
                $this->fail('An infected upload must be rejected.');
            } catch (InvalidArgumentException $error) {
                $this->assertStringContainsString('terdeteksi berbahaya', $error->getMessage());
            }
            $this->assertDirectoryDoesNotExist(WRITEPATH . 'uploads/staging/' . $draft);
        } finally {
            proc_terminate($process);
            fclose($pipes[1]);
            proc_close($process);
        }
    }
}
