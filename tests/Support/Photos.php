<?php

namespace QrzLite\Tests\Support;

/**
 * Photos in the temporary site root, removed after each test.
 */
trait Photos
{
    protected function photo(string $path, int $width = 400, int $height = 300, int $gray = 120): string
    {
        $file = JPATH_ROOT . '/' . $path;

        if (!is_dir(\dirname($file))) {
            mkdir(\dirname($file), 0777, true);
        }

        $image = imagecreatetruecolor(max(1, $width), max(1, $height));
        self::assertNotFalse($image);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, $gray, $gray, $gray));

        match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'png'   => imagepng($image, $file),
            'gif'   => imagegif($image, $file),
            'webp'  => imagewebp($image, $file),
            default => imagejpeg($image, $file),
        };
        touch($file, time() - 100);

        return $file;
    }

    /**
     * @return array{int, int}
     */
    protected function sizeOf(string $path): array
    {
        $size = getimagesize(JPATH_ROOT . '/' . $path);
        self::assertIsArray($size, $path);

        return [$size[0], $size[1]];
    }

    protected function tearDown(): void
    {
        if (is_dir(JPATH_ROOT . '/images')) {
            $items = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator(JPATH_ROOT . '/images', \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($items as $item) {
                $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
            }

            rmdir(JPATH_ROOT . '/images');
        }

        parent::tearDown();
    }
}
