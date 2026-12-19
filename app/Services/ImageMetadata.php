<?php

namespace App\Services;

use RuntimeException;
use Throwable;

/**
 * Removes private metadata (GPS, camera, author, embedded previews) from website photos.
 * Pixels are not recompressed. Only the rotation flag and color profile are kept.
 */
class ImageMetadata
{
    /** Returns true when the file no longer contains metadata. An unreadable file is left untouched. */
    public function strip(string $path): bool
    {
        $temporary = $path . '.tmp';
        try {
            $info = getimagesize($path);
            $data = file_get_contents($path);
            if ($info === false || $data === false) {
                throw new RuntimeException('Unreadable image.');
            }
            $clean = match ($info['mime']) {
                'image/jpeg' => $this->jpeg($data),
                'image/png' => $this->png($data),
                'image/webp' => $this->webp($data),
                default => throw new RuntimeException('Unsupported image.'),
            };
            if ($clean === $data) {
                return true;
            }
            if (file_put_contents($temporary, $clean) !== strlen($clean)) {
                throw new RuntimeException('Could not write the cleaned image.');
            }
            $result = getimagesize($temporary);
            if ($result === false || [$result[0], $result[1], $result['mime']] !== [$info[0], $info[1], $info['mime']] || ! rename($temporary, $path)) {
                throw new RuntimeException('Could not verify the cleaned image.');
            }
            clearstatcache();

            return true;
        } catch (Throwable $error) {
            log_message('error', 'Image metadata removal failed ({class}).', ['class' => $error::class]);

            return false;
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }

    private function jpeg(string $data): string
    {
        $length = strlen($data);
        $position = 2;
        $segments = '';
        $orientation = 1;
        while ($position < $length) {
            if ($data[$position] !== "\xFF") {
                throw new RuntimeException('Invalid JPEG segment.');
            }
            $marker = ord($this->read($data, $position + 1, 1));
            if ($marker === 0xFF) {
                $position++;
                continue;
            }
            // Anything after the end marker is a second embedded image or video.
            if ($marker === 0xD9) {
                break;
            }
            $size = unpack('n', $this->read($data, $position + 2, 2))[1];
            if ($size < 2) {
                throw new RuntimeException('Invalid JPEG segment.');
            }
            $segment = $this->read($data, $position, $size + 2);
            $body = substr($segment, 4);
            $position += $size + 2;
            if ($marker === 0xE1 && str_starts_with($body, "Exif\0\0")) {
                $orientation = $this->orientation(substr($body, 6));
            }
            $private = $marker === 0xFE || ($marker >= 0xE1 && $marker <= 0xEF && $marker !== 0xEE && ! ($marker === 0xE2 && str_starts_with($body, "ICC_PROFILE\0")));
            if (! $private) {
                $segments .= $segment;
            }
            if ($marker === 0xDA) {
                $end = $this->scanEnd($data, $position);
                $segments .= substr($data, $position, $end - $position);
                $position = $end;
            }
        }
        $exif = '';
        if ($orientation !== 1) {
            $body = "Exif\0\0" . $this->orientationOnly($orientation);
            $exif = "\xFF\xE1" . pack('n', strlen($body) + 2) . $body;
        }
        // JFIF must stay the first segment when it is present.
        $start = str_starts_with($segments, "\xFF\xE0") ? unpack('n', $segments, 2)[1] + 2 : 0;

        return "\xFF\xD8" . substr($segments, 0, $start) . $exif . substr($segments, $start) . "\xFF\xD9";
    }

    /** Finds the next real marker after compressed JPEG data. */
    private function scanEnd(string $data, int $position): int
    {
        while (($position = strpos($data, "\xFF", $position)) !== false) {
            $next = ord($data[$position + 1] ?? "\xD9");
            if ($next !== 0x00 && $next !== 0xFF && ($next < 0xD0 || $next > 0xD7)) {
                return $position;
            }
            $position += $next === 0xFF ? 1 : 2;
        }

        return strlen($data);
    }

    private function png(string $data): string
    {
        $clean = substr($data, 0, 8);
        $position = 8;
        do {
            $size = unpack('N', $this->read($data, $position, 4))[1];
            $chunk = $this->read($data, $position, $size + 12);
            $type = substr($chunk, 4, 4);
            $position += $size + 12;
            if ($type === 'eXIf') {
                $orientation = $this->orientation(substr($chunk, 8, $size));
                $body = 'eXIf' . $this->orientationOnly($orientation);
                $clean .= $orientation === 1 ? '' : pack('N', strlen($body) - 4) . $body . pack('N', crc32($body));
            } elseif (! in_array($type, ['tEXt', 'zTXt', 'iTXt', 'tIME'], true)) {
                $clean .= $chunk;
            }
        } while ($type !== 'IEND');

        return $clean;
    }

    private function webp(string $data): string
    {
        $end = min(strlen($data), unpack('V', $this->read($data, 4, 4))[1] + 8);
        $position = 12;
        $chunks = '';
        $orientation = 1;
        $header = null;
        while ($position + 8 <= $end) {
            $type = substr($data, $position, 4);
            $size = unpack('V', $data, $position + 4)[1];
            $body = $this->read($data, $position + 8, $size);
            $position += 8 + $size + $size % 2;
            if ($type === 'EXIF') {
                $orientation = $this->orientation(str_starts_with($body, "Exif\0\0") ? substr($body, 6) : $body);
            } elseif ($type === 'VP8X') {
                $header = $body;
            } elseif (in_array($type, ['VP8 ', 'VP8L', 'ALPH', 'ANIM', 'ANMF', 'ICCP'], true)) {
                $chunks .= $type . pack('V', $size) . $body . ($size % 2 ? "\0" : '');
            }
        }
        if ($header !== null) {
            // Bits 0x08 and 0x04 announce the EXIF and XMP chunks.
            $header[0] = chr((ord($header[0]) & ~0x0C) | ($orientation === 1 ? 0 : 0x08));
            $chunks = 'VP8X' . pack('V', strlen($header)) . $header . $chunks;
            if ($orientation !== 1) {
                $exif = $this->orientationOnly($orientation);
                $chunks .= 'EXIF' . pack('V', strlen($exif)) . $exif;
            }
        }

        return 'RIFF' . pack('V', strlen($chunks) + 4) . 'WEBP' . $chunks;
    }

    /** Reads only the rotation flag (tag 0x0112) from a TIFF/EXIF block. */
    private function orientation(string $tiff): int
    {
        $little = str_starts_with($tiff, 'II');
        if (strlen($tiff) < 10 || (! $little && ! str_starts_with($tiff, 'MM'))) {
            return 1;
        }
        [$short, $long] = $little ? ['v', 'V'] : ['n', 'N'];
        $offset = unpack($long, $tiff, 4)[1];
        if ($offset + 2 > strlen($tiff)) {
            return 1;
        }
        $count = unpack($short, $tiff, $offset)[1];
        for ($i = 0; $i < $count; $i++) {
            $entry = $offset + 2 + $i * 12;
            if ($entry + 12 > strlen($tiff)) {
                break;
            }
            if (unpack($short, $tiff, $entry)[1] === 0x0112) {
                $value = unpack($short, $tiff, $entry + 8)[1];

                return $value >= 1 && $value <= 8 ? $value : 1;
            }
        }

        return 1;
    }

    /** Minimal EXIF block that contains the rotation flag and nothing else. */
    private function orientationOnly(int $orientation): string
    {
        return "MM\0*" . pack('NnnnNnnN', 8, 1, 0x0112, 3, 1, $orientation, 0, 0);
    }

    private function read(string $data, int $position, int $length): string
    {
        if ($position + $length > strlen($data)) {
            throw new RuntimeException('Truncated image.');
        }

        return substr($data, $position, $length);
    }
}
