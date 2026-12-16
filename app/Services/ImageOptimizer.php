<?php

namespace App\Services;

use App\Filters\RequestSafety;
use GdImage;
use Throwable;

/** Reduces oversized website photos in place. Vendor documents are never touched. */
class ImageOptimizer
{
    public const MAX_SIDE = 1920;

    /** Returns true only when the file was replaced by a smaller version. */
    public function shrink(string $path, int $minWidth = 1280, int $minHeight = 720): bool
    {
        $temporary = $path . '.tmp';
        $previousLimit = (string) ini_get('memory_limit');
        $source = $target = null;
        try {
            $info = @getimagesize($path);
            if (! extension_loaded('gd') || $info === false || max($info[0], $info[1]) <= self::MAX_SIDE) {
                return false;
            }
            [$width, $height] = $info;
            // Very wide or tall images keep the minimum size required by the CMS.
            $scale = max(self::MAX_SIDE / max($width, $height), $minWidth / $width, $minHeight / $height);
            if ($scale >= 1) {
                return false;
            }
            $targetWidth = (int) round($width * $scale);
            $targetHeight = (int) round($height * $scale);
            if (! $this->reserveMemory($width * $height, $targetWidth * $targetHeight)) {
                return false;
            }
            $source = match ($info['mime']) {
                'image/jpeg' => @imagecreatefromjpeg($path),
                'image/png' => @imagecreatefrompng($path),
                'image/webp' => @imagecreatefromwebp($path),
                default => false,
            };
            if ($source === false) {
                return false;
            }
            $target = imagecreatetruecolor($targetWidth, $targetHeight);
            imagealphablending($target, false);
            imagesavealpha($target, true);
            imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
            $source = null;
            if ($info['mime'] === 'image/jpeg') {
                $target = $this->applyOrientation($target, $path);
                imageinterlace($target, true);
            }
            $saved = match ($info['mime']) {
                'image/jpeg' => imagejpeg($target, $temporary, 82),
                'image/png' => imagepng($target, $temporary, 7),
                'image/webp' => imagewebp($target, $temporary, 82),
            };
            clearstatcache();

            return $saved && filesize($temporary) > 0 && filesize($temporary) < filesize($path) && rename($temporary, $path);
        } catch (Throwable $error) {
            log_message('error', 'Image optimization failed ({class}).', ['class' => $error::class]);

            return false;
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
            $source = $target = null;
            @ini_set('memory_limit', $previousLimit);
        }
    }

    /** Re-encoding drops EXIF data, so the camera rotation must be applied first. */
    private function applyOrientation(GdImage $image, string $path): GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($path) : false;
        $orientation = (int) ($exif['Orientation'] ?? 1);
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }
        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }

    private function reserveMemory(int $sourcePixels, int $targetPixels): bool
    {
        $needed = memory_get_usage() + $sourcePixels * 5 + $targetPixels * 10 + 16 * 1024 * 1024;
        $limit = RequestSafety::iniBytes((string) ini_get('memory_limit'));

        return $limit === 0 || $needed <= $limit || @ini_set('memory_limit', (string) $needed) !== false;
    }
}
