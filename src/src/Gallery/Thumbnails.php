<?php

/**
 * @package     QrzLite Gallery
 * @copyright   (C) 2026 Yuriy Wozniak
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace QrzLite\Plugin\Content\Gallery\Gallery;

\defined('_JEXEC') or die;

/**
 * Thumbnails next to the photos: <folder>/thumbs/<prefix><photo>, the place and the name that YOOgallery ("thumb_")
 * and SIGE (no prefix) used, so the thumbnails they left are used again.
 *
 * That file is used when it has the wanted size. A second size of the same photo (another size in a tag, or after the
 * size in the settings changed) goes to <folder>/thumbs/<size>/, so two galleries never overwrite each other's files
 * and existing thumbnails are never replaced by another size.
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

    public function __construct(private readonly string $prefix, private readonly int $quality)
    {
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

        if ($this->make($photo, $dir . '/' . $target, $type, $orientation, $w, $h)) {
            return [$target, $w, $h];
        }

        return [$file, $w, $h];
    }

    /**
     * Width and height as a browser shows them, image type and EXIF orientation.
     *
     * @return array{int, int, int, int}|null
     */
    private static function dimensions(string $photo): ?array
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

        // 6 and 8: turned by 90 degrees
        return \in_array($orientation, [6, 8], true)
            ? [$info[1], $info[0], $info[2], $orientation]
            : [$info[0], $info[1], $info[2], $orientation];
    }

    private function make(string $photo, string $target, int $type, int $orientation, int $width, int $height): bool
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

        $angle = [3 => 180, 6 => 270, 8 => 90][$orientation] ?? 0;

        if ($angle !== 0) {
            $source = imagerotate($source, $angle, 0) ?: $source;
        }

        $thumb = imagecreatetruecolor(max(1, $width), max(1, $height));

        if ($thumb === false) {
            return false;
        }

        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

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
