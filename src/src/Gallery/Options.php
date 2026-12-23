<?php

/**
 * @package     QrzLite Gallery
 * @copyright   (C) 2026 Yuriy Wozniak
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace QrzLite\Plugin\Content\Gallery\Gallery;

\defined('_JEXEC') or die;

use Joomla\Registry\Registry;

/**
 * The plugin's settings, checked: a wrong value counts as the default.
 */
final class Options
{
    public const TITLES = ['words', 'sentence', 'file', 'none'];

    /** The choices of the setting Shadow and their CSS. */
    public const SHADOWS = [
        'none'   => 'none',
        'light'  => '0 1px 3px rgba(0, 0, 0, .15)',
        'normal' => '1px 2px 4px rgba(0, 0, 0, .18)',
    ];

    public function __construct(private readonly Registry $params)
    {
    }

    public function on(string $name, bool $default = true): bool
    {
        return (bool) (int) $this->params->get($name, (int) $default);
    }

    /**
     * The thumbnail size: the width or the height given in a tag (the height wins), else the settings.
     *
     * @param  array<string, string>  $tag
     */
    public function size(array $tag = []): Size
    {
        foreach ([Size::HEIGHT, Size::WIDTH] as $side) {
            $pixels = (int) ($tag[$side] ?? 0);

            if ($pixels > 0) {
                return new Size($side, min(2000, max(20, $pixels)));
            }
        }

        return new Size($this->choice('size_by', [Size::WIDTH, Size::HEIGHT, Size::LONGEST]), $this->number('size', 200, 20, 2000));
    }

    /**
     * The size of photos in the text of an article where articles are listed: cut to one size.
     */
    public function listSize(): Size
    {
        return new Size(Size::CROP, $this->number('list_width', 160, 20, 2000), $this->number('list_height', 100, 20, 2000));
    }

    public function thumbnails(): Thumbnails
    {
        return new Thumbnails(
            $this->choice('naming', ['prefix', 'same']) === 'prefix' ? 'thumb_' : '',
            $this->number('quality', 82, 30, 100),
            Thumbnails::timeLimit((int) \ini_get('max_execution_time'))
        );
    }

    public function titles(): string
    {
        return $this->choice('titles', self::TITLES);
    }

    /**
     * CSS classes for every gallery, from the settings.
     */
    public function cssClass(): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{N}_\- ]+/u', '', (string) $this->params->get('css_class', '')));
    }

    /**
     * The class of single photos that open in the lightbox, or an empty string.
     */
    public function zoomClass(): string
    {
        $class = trim((string) $this->params->get('zoom_class', 'smartresize'));

        return $this->on('zoom', false) && preg_match('/^[\p{L}\p{N}_-]+$/u', $class) === 1 ? $class : '';
    }

    /**
     * The look, as a CSS rule for the whole page.
     */
    public function css(): string
    {
        return ':root{' . $this->look() . '}';
    }

    /**
     * The look, as the custom properties that css/gallery.css reads.
     */
    public function look(): string
    {
        $values = [
            'gap'     => $this->number('gap_rows', 14, 0, 200) . 'px ' . $this->number('gap_columns', 18, 0, 200) . 'px',
            'top'     => $this->number('space_above', 15, 0, 200) . 'px',
            'padding' => $this->number('padding', 1, 0, 50) . 'px',
            'border'  => $this->number('border', 1, 0, 20) . 'px',
            'color'   => $this->color('border_color', '#c8c8c8'),
            'hover'   => $this->color('hover_color', '#5ca80a'),
            'radius'  => $this->number('radius', 3, 0, 100) . 'px',
            'shadow'  => self::SHADOWS[$this->choice('shadow', ['normal', 'light', 'none'])],
            'dark'    => (string) ($this->number('darkness', 85, 0, 100) / 100),
        ];
        $css = '';

        foreach ($values as $name => $value) {
            $css .= '--qg-' . $name . ':' . $value . ';';
        }

        return $css;
    }

    private function number(string $name, int $default, int $min, int $max): int
    {
        $value = $this->params->get($name, $default);

        return is_numeric($value) ? min($max, max($min, (int) $value)) : $default;
    }

    private function color(string $name, string $default): string
    {
        $value = (string) $this->params->get($name, $default);

        return preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $value) === 1 ? $value : $default;
    }

    /**
     * @param  non-empty-list<string>  $choices  The default first
     */
    private function choice(string $name, array $choices): string
    {
        $value = $this->params->get($name, $choices[0]);

        return \in_array($value, $choices, true) ? $value : $choices[0];
    }
}
