<?php

/**
 * @package     QrzLite Gallery
 * @copyright   (C) 2026 Yuriy Wozniak
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace QrzLite\Plugin\Content\Gallery\Gallery;

\defined('_JEXEC') or die;

/**
 * The size of a thumbnail: one side is given, the other follows from the photo.
 */
final class Size
{
    public const WIDTH   = 'width';
    public const HEIGHT  = 'height';
    public const LONGEST = 'longest';
    public const CROP    = 'crop';

    /**
     * @param  int  $cropHeight  Only with CROP: $pixels is the width then, and what does not fit is cut off
     */
    public function __construct(public readonly string $side, public readonly int $pixels, public readonly int $cropHeight = 0)
    {
    }

    /**
     * The width and height of a photo's thumbnail. A photo smaller than the thumbnail keeps its size.
     *
     * @return array{int, int}
     */
    public function of(int $width, int $height): array
    {
        return $this->scale($width, $height, min(1, $this->factor($width, $height)));
    }

    /**
     * Whether a thumbnail of this width and height is one of this size, for the given photo. One pixel of rounding is
     * fine, and so is an enlarged small photo: older gallery plugins made both.
     */
    public function matches(int $width, int $height, int $photoWidth, int $photoHeight): bool
    {
        $enlarged = $this->scale($photoWidth, $photoHeight, $this->factor($photoWidth, $photoHeight));

        foreach ([$this->of($photoWidth, $photoHeight), $enlarged] as [$w, $h]) {
            if (abs($w - $width) <= 1 && abs($h - $height) <= 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * The name of the folder for thumbnails of this size: w200, h150, l200 or c160x100.
     */
    public function name(): string
    {
        return $this->side[0] . $this->pixels . ($this->side === self::CROP ? 'x' . $this->cropHeight : '');
    }

    private function factor(int $width, int $height): float
    {
        return $this->pixels / match ($this->side) {
            self::HEIGHT  => $height,
            self::LONGEST => max($width, $height),
            self::CROP    => min($width, $height * $this->pixels / $this->cropHeight),
            default       => $width,
        };
    }

    /**
     * @return array{int, int}
     */
    private function scale(int $width, int $height, float $factor): array
    {
        $size = [max(1, (int) round($width * $factor)), max(1, (int) round($height * $factor))];

        return $this->side === self::CROP ? [min($this->pixels, $size[0]), min($this->cropHeight, $size[1])] : $size;
    }
}
