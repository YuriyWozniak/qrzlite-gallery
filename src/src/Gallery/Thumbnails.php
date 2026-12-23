<?php

/**
 * @package     QrzLite Gallery
 * @copyright   (C) 2026 Yuriy Wozniak
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace QrzLite\Plugin\Content\Gallery\Gallery;

\defined('_JEXEC') or die;

/**
 * Thumbnails next to the photos: <folder>/thumbs/<prefix><photo>, the place and the names that YOOgallery ("thumb_")
 * and SIGE (no prefix) used, so the thumbnails they left are used again.
 *
 * That file is used when it has the wanted size. A second size of the same photo (another size in a tag, or after the
 * size in the settings changed) goes to <folder>/thumbs/<size>/, so two galleries never overwrite each other's files
 * and existing thumbnails are never replaced by another size.
 *
 * Making thumbnails takes a tenth of a second or more for each photo, so one page view makes them for a limited time.
 * The other photos are shown themselves, smaller, and get their thumbnails on the next views.
 */
final class Thumbnails
{
    /** Bytes of memory GD needs for a pixel, with some room for its own tables. */
    private const BYTES_PER_PIXEL = 5;

    private const LOADERS = [
        IMAGETYPE_JPEG => 'imagecreatefromjpeg',
        IMAGETYPE_PNG  => 'imagecreatefrompng',
        IMAGETYPE_GIF  => 'imagecreatefromgif',
        IMAGETYPE_WEBP => 'imagecreatefromwebp',
        IMAGETYPE_AVIF => 'imagecreatefromavif',
    ];

    /** Seconds spent on making thumbnails. */
    private float $spent = 0.0;

    private bool $complete = true;

    /**
     * @param  float  $seconds  How long this object may make thumbnails. It always makes one, so every view gets further.
     */
    public function __construct(
        private readonly string $prefix,
        private readonly int $quality,
        private readonly float $seconds = 10.0
    ) {
    }

    /**
     * Whether every thumbnail asked for was made in time. When not, the page must not be cached.
     */
    public function isComplete(): bool
    {
        return $this->complete;
    }

    /**
     * The time for thumbnails in one page view: ten seconds, or half of PHP's max_execution_time when that is less.
     */
    public static function timeLimit(int $maxExecutionTime): float
    {
        return $maxExecutionTime > 0 ? min(10.0, $maxExecutionTime / 2) : 10.0;
    }

    /**
     * The thumbnail of a photo, made when it is missing or older than the photo.
     *
     * @return array{string, int, int}|null  Path below the photo's folder (the photo itself when no thumbnail can be
     *                                       made), width and height to show; null when the file is not an image
     */
    public function get(string $dir, string $file, Size $size): ?array
    {
        $photo = $dir . '/' . $file;
        $info  = self::dimensions($photo);

        if ($info === null) {
            return null;
        }

        [$width, $height, $type, $orientation] = $info;

        $name   = $this->prefix . $file;
        $places = ['thumbs/' . $name, 'thumbs/' . $size->name() . '/' . $name];
        $target = null;

        foreach ($places as $place) {
            $path = $dir . '/' . $place;

            if (!is_file($path)) {
                $target ??= $place;

                continue;
            }

            $thumb = @getimagesize($path);

            if (!$thumb || !$size->matches($thumb[0], $thumb[1], $width, $height)) {
                continue;
            }

            if (filemtime($path) >= filemtime($photo)) {
                return [$place, $thumb[0], $thumb[1]];
            }

            // Of this size, but the photo was replaced since
            $target = $place;

            break;
        }

        // Both places hold another size: the one named after this size is wrong
        $target ??= $places[1];
        [$w, $h]  = $size->of($width, $height);

        if ($this->spent >= $this->seconds) {
            $this->complete = false;

            return [$file, $w, $h];
        }

        $start = hrtime(true);
        $made  = $this->make($photo, $dir . '/' . $target, $type, $orientation, $w, $h, $size->side === Size::CROP);
        $this->spent += (hrtime(true) - $start) / 1e9;

        return [$made ? $target : $file, $w, $h];
    }

    /**
     * Width and height as a browser shows them, image type and EXIF orientation.
     *
     * @return array{int, int, int, int}|null
     */
    public static function dimensions(string $photo): ?array
    {
        $info = @getimagesize($photo);

        if (!$info || $info[0] < 1 || $info[1] < 1) {
            return null;
        }

        $orientation = 1;

        if ($info[2] === IMAGETYPE_JPEG && \function_exists('exif_read_data')) {
            $exif        = @exif_read_data($photo);
            $orientation = (int) ($exif['Orientation'] ?? 1);
        }

        return self::isTurned($orientation)
            ? [$info[1], $info[0], $info[2], $orientation]
            : [$info[0], $info[1], $info[2], $orientation];
    }

    /**
     * EXIF orientations 5 to 8: the photo lies on its side, so its width is the height that people see.
     */
    private static function isTurned(int $orientation): bool
    {
        return $orientation >= 5 && $orientation <= 8;
    }

    /**
     * @param  int   $width  Of the thumbnail as people see it, like $height
     * @param  bool  $crop   Take the middle of the photo when its proportions differ
     */
    private function make(string $photo, string $target, int $type, int $orientation, int $width, int $height, bool $crop): bool
    {
        $loader = self::LOADERS[$type] ?? '';
        $folder = \dirname($target);

        if (
            !\function_exists('imagecreatetruecolor') || !\function_exists($loader)
            || (!is_dir($folder) && !@mkdir($folder, 0775, true) && !is_dir($folder)) || !is_writable($folder)
            || !self::fits($photo)
        ) {
            return false;
        }

        $source = @$loader($photo);

        if (!$source instanceof \GdImage) {
            return false;
        }

        // Turned after it is scaled: turning the photo itself would need twice the memory
        [$w, $h] = self::isTurned($orientation) ? [$height, $width] : [$width, $height];
        $thumb   = imagecreatetruecolor(max(1, $w), max(1, $h));

        if ($thumb === false) {
            return false;
        }

        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        [$fullWidth, $fullHeight] = [imagesx($source), imagesy($source)];
        $scale                    = max($w / $fullWidth, $h / $fullHeight);
        $partWidth                = $crop ? min($fullWidth, (int) round($w / $scale)) : $fullWidth;
        $partHeight               = $crop ? min($fullHeight, (int) round($h / $scale)) : $fullHeight;
        $left                     = intdiv($fullWidth - $partWidth, 2);
        $top                      = intdiv($fullHeight - $partHeight, 2);
        imagecopyresampled($thumb, $source, 0, 0, $left, $top, $w, $h, $partWidth, $partHeight);
        unset($source);
        $thumb = self::upright($thumb, $orientation);

        // Another request may read the thumbnail while it is written: write next to it, then rename
        $part = $folder . '/.' . bin2hex(random_bytes(6)) . '.part';
        $done = match ($type) {
            IMAGETYPE_PNG  => @imagepng($thumb, $part, 6),
            IMAGETYPE_GIF  => @imagegif($thumb, $part),
            IMAGETYPE_WEBP => @imagewebp($thumb, $part, $this->quality),
            IMAGETYPE_AVIF => @imageavif($thumb, $part, $this->quality),
            default        => @imagejpeg($thumb, $part, $this->quality),
        };

        if ($done && filesize($part) > 0 && @rename($part, $target)) {
            return true;
        }

        @unlink($part);

        return false;
    }

    /**
     * Turns and mirrors a picture as its EXIF orientation says.
     */
    private static function upright(\GdImage $picture, int $orientation): \GdImage
    {
        $angle = [3 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90][$orientation] ?? 0;
        $flip  = [2 => IMG_FLIP_HORIZONTAL, 4 => IMG_FLIP_VERTICAL, 5 => IMG_FLIP_HORIZONTAL, 7 => IMG_FLIP_HORIZONTAL][$orientation] ?? null;

        if ($angle !== 0) {
            $picture = imagerotate($picture, $angle, 0) ?: $picture;
        }

        if ($flip !== null) {
            imageflip($picture, $flip);
        }

        return $picture;
    }

    /**
     * Whether GD can open the photo within PHP's memory limit; running out of memory would break the whole page.
     */
    private static function fits(string $photo): bool
    {
        $limit = self::bytes((string) \ini_get('memory_limit'));
        $info  = @getimagesize($photo);

        return $limit <= 0 || !$info || $info[0] * $info[1] * self::BYTES_PER_PIXEL < $limit - memory_get_usage(true);
    }

    /**
     * A size of php.ini in bytes: 128M, 1G, -1.
     */
    private static function bytes(string $value): int
    {
        return (int) $value * match (strtolower(substr(trim($value), -1))) {
            'g'     => 1 << 30,
            'm'     => 1 << 20,
            'k'     => 1 << 10,
            default => 1,
        };
    }
}
