<?php

/**
 * @package     QrzLite Gallery
 * @copyright   (C) 2026 Yuriy Wozniak
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace QrzLite\Plugin\Content\Gallery\Gallery;

\defined('_JEXEC') or die;

/**
 * A folder of photos inside images/ of the site.
 */
final class Folder
{
    private const PHOTO = '/^[^.].*\.(jpe?g|png|gif|webp|avif)$/iu';

    /**
     * @param  string        $path   Relative to the site root: images/...
     * @param  string        $dir    Absolute
     * @param  list<string>  $files  The names of the photos, sorted
     */
    private function __construct(
        public readonly string $path,
        public readonly string $dir,
        public readonly array $files
    ) {
    }

    /**
     * The folder with its photos, or null when it is not inside images/, does not exist or has no photos.
     */
    public static function open(string $root, string $path): ?self
    {
        $path = self::clean($path);

        if ($path === null || !is_dir($root . '/' . $path)) {
            return null;
        }

        $dir   = $root . '/' . $path;
        $files = array_values(array_filter(
            @scandir($dir) ?: [],
            static fn (string $file): bool => self::isPhoto($file) && is_file($dir . '/' . $file)
        ));
        usort($files, 'strcmp');

        return $files ? new self($path, $dir, $files) : null;
    }

    /**
     * The path relative to the site root, or null when it is not inside images/.
     */
    public static function clean(string $path): ?string
    {
        $path = trim(str_replace('\\', '/', trim($path)), '/');

        if (preg_match('#^images(/|$)#', $path) !== 1 || preg_match('#[\x00-\x1f<>"|?*:]#', $path) === 1) {
            return null;
        }

        $parts = array_filter(explode('/', $path), static fn (string $part): bool => $part !== '');

        // No "..", and nothing hidden
        foreach ($parts as $part) {
            if ($part[0] === '.') {
                return null;
            }
        }

        return implode('/', $parts);
    }

    public static function isPhoto(string $file): bool
    {
        return preg_match(self::PHOTO, $file) === 1;
    }
}
