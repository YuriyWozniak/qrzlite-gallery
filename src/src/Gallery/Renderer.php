<?php

/**
 * @package     QrzLite Gallery
 * @copyright   (C) 2026 Yuriy Wozniak
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace QrzLite\Plugin\Content\Gallery\Gallery;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * The HTML of galleries, random photos and single photos.
 */
final class Renderer
{
    private int $count = 0;

    private readonly Thumbnails $thumbnails;

    /**
     * @param  string  $root  The site's folder
     * @param  string  $base  The site's path in URLs, without a slash at the end: "" or "/joomla"
     */
    public function __construct(
        private readonly Options $options,
        private readonly string $root,
        private readonly string $base
    ) {
        $this->thumbnails = $options->thumbnails();
    }

    /**
     * Whether every photo got its thumbnail. When not, the next view of the page makes more of them.
     */
    public function isComplete(): bool
    {
        return $this->thumbnails->isComplete();
    }

    /**
     * All photos of a folder; an empty string when it has none.
     *
     * @param  array<string, string>  $tag  width and height of the tag
     */
    public function gallery(string $path, array $tag = []): string
    {
        $folder = Folder::open($this->root, $path);

        if ($folder === null) {
            return '';
        }

        $id    = $this->id($folder->path);
        $items = '';

        foreach ($folder->files as $i => $file) {
            $link = $this->photo($folder, $file, $this->options->size($tag), $id, $i + 1);
            $items .= $link === '' ? '' : '<li>' . $link . '</li>';
        }

        return $items === '' ? '' : '<ul class="' . $this->classes('qg-gallery') . '" role="list">' . $items . '</ul>';
    }

    /**
     * One random photo of a folder.
     *
     * @param  array<string, string>  $tag  width and height of the tag
     */
    public function random(string $path, array $tag = []): string
    {
        $folder = Folder::open($this->root, $path);

        if ($folder === null) {
            return '';
        }

        $file = $folder->files[random_int(0, \count($folder->files) - 1)];
        $link = $this->photo($folder, $file, $this->options->size($tag), $this->id($folder->path), 1);

        if ($link === '') {
            return '';
        }

        $class = 'qg-random' . ($this->options->on('random_frame') ? ' qg-frame' : '');

        return '<div class="' . $this->classes($class) . '">' . $link . '</div>';
    }

    /**
     * Links every image with the zoom class to its full-size photo; the images of one text are one series. An image
     * that already is in a link stays as it is.
     */
    public function zoom(string $html, string $class): string
    {
        $group = $this->id('zoom');

        return (string) preg_replace_callback(
            '#(<a\b[^>]*>\s*)?(<img\b[^>]*>)#i',
            function (array $match) use ($class, $group): string {
                $classes = preg_split('/\s+/', self::attribute($match[2], 'class')) ?: [];

                return $match[1] === '' && \in_array($class, $classes, true) ? $this->zoomed($match[2], $group) : $match[0];
            },
            $html
        );
    }

    private function zoomed(string $img, string $group): string
    {
        $src = self::attribute($img, 'src');

        if ($src === '') {
            return $img;
        }

        $path = $this->localPath($src);
        $href = $src;

        if ($path !== null) {
            $full = $this->fullPhoto($path);
            $href = $this->url($full);

            if ($full !== $path && !is_file($this->root . '/' . $path)) {
                // The thumbnail is gone: make it again, as wide as the tag says
                $width = (int) self::attribute($img, 'width');
                $size  = $width > 0 ? $this->options->size(['width' => (string) $width]) : $this->options->size();
                $thumb = $this->thumbnails->get($this->root . '/' . \dirname($full), basename($full), $size);

                if ($thumb !== null) {
                    $url = self::escape($this->url(\dirname($full) . '/' . $thumb[0]));
                    $img = (string) preg_replace_callback(
                        '#(\ssrc\s*=\s*)("[^"]*"|\'[^\']*\')#i',
                        static fn (array $m): string => $m[1] . '"' . $url . '"',
                        $img,
                        1
                    );
                }
            }
        }

        return $this->link($href, self::attribute($img, 'alt'), $group, $img, 'qg-zoom');
    }

    /**
     * The photo of a thumbnail: folder/thumbs/thumb_x.jpg or folder/thumbs/x.jpg is of folder/x.jpg. The path itself
     * when it is no thumbnail.
     */
    private function fullPhoto(string $path): string
    {
        if (preg_match('#^(.+)/thumbs/(?:[whl]\d+/)?([^/]+)$#', $path, $m) !== 1) {
            return $path;
        }

        foreach ([preg_replace('/^thumb_/', '', $m[2]), $m[2]] as $name) {
            if (is_file($this->root . '/' . $m[1] . '/' . $name)) {
                return $m[1] . '/' . $name;
            }
        }

        return $path;
    }

    private function photo(Folder $folder, string $file, Size $size, string $group, int $number): string
    {
        $thumb = $this->thumbnails->get($folder->dir, $file, $size);

        if ($thumb === null) {
            return ''; // Not an image, whatever its name says
        }

        [$name, $width, $height] = $thumb;

        $title = $this->title($file);
        $alt   = $title !== '' ? $title : Text::sprintf('PLG_CONTENT_QRZLITEGALLERY_PHOTO', $number);
        $img   = '<img src="' . self::escape($this->url($folder->path . '/' . $name)) . '" alt="' . self::escape($alt)
            . '" width="' . $width . '" height="' . $height . '" loading="lazy" decoding="async">';

        return $this->link($this->url($folder->path . '/' . $file), $title, $group, $img);
    }

    private function link(string $href, string $title, string $group, string $content, string $class = ''): string
    {
        return '<a href="' . self::escape($href) . '"'
            . ($class !== '' ? ' class="' . $class . '"' : '')
            . ($title !== '' ? ' title="' . self::escape($title) . '"' : '')
            . ($this->options->on('lightbox') ? ' data-qg-group="' . $group . '"' : '')
            . '>' . $content . '</a>';
    }

    /**
     * A photo's title from its file name.
     */
    private function title(string $file): string
    {
        $name  = pathinfo($file, PATHINFO_FILENAME);
        $words = trim((string) preg_replace('/[_\s]+/u', ' ', $name));

        return match ($this->options->titles()) {
            'words'    => mb_convert_case($words, MB_CASE_TITLE, 'UTF-8'),
            'sentence' => self::sentence(trim((string) preg_replace('/[-\s]+/u', ' ', $words))),
            'file'     => $name,
            default    => '',
        };
    }

    private static function sentence(string $words): string
    {
        return mb_strtoupper(mb_substr($words, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($words, 1, null, 'UTF-8');
    }

    /**
     * An id for the photos that the lightbox shows as one series. The path is in it because a module's HTML can come
     * from a cache, made in a request that counted differently.
     */
    private function id(string $path): string
    {
        return 'qg' . substr(md5($path . '|' . ++$this->count), 0, 10);
    }

    private function classes(string $own): string
    {
        return self::escape(trim($own . ' ' . $this->options->cssClass()));
    }

    /**
     * A URL of an image as a path below the site root (images/...), or null when it is on another site.
     */
    private function localPath(string $src): ?string
    {
        if (preg_match('#^([a-z][a-z0-9+.-]*:|//)#i', $src) === 1) {
            return null;
        }

        $path = rawurldecode((string) preg_replace('/[?\#].*$/s', '', $src));

        if ($this->base !== '' && str_starts_with($path, $this->base . '/')) {
            $path = substr($path, \strlen($this->base));
        }

        $path = Folder::clean($path);

        return $path !== null && Folder::isPhoto(basename($path)) ? $path : null;
    }

    private function url(string $path): string
    {
        return $this->base . '/' . implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    private static function attribute(string $tag, string $name): string
    {
        if (preg_match('#\s' . $name . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\')#i', $tag, $m) !== 1) {
            return '';
        }

        return html_entity_decode($m[2] ?? $m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
