<?php

/**
 * Measures the thumbnails: making them, and a gallery of 500 photos that has them.
 *
 *   php -d memory_limit=512M build/benchmark.php
 */

use QrzLite\Plugin\Content\Gallery\Gallery\Folder;
use QrzLite\Plugin\Content\Gallery\Gallery\Size;
use QrzLite\Plugin\Content\Gallery\Gallery\Thumbnails;

const _JEXEC = 1;

require __DIR__ . '/../vendor/autoload.php';

$root = sys_get_temp_dir() . '/qrzlite-gallery-benchmark-' . getmypid();
$dir  = $root . '/images/large';
mkdir($dir . '/thumbs', 0755, true);

register_shutdown_function(static function () use ($root, $dir): void {
    array_map('unlink', array_merge(glob($dir . '/thumbs/*') ?: [], glob($dir . '/*.jpg') ?: []));
    array_map('rmdir', [$dir . '/thumbs', $dir, $root . '/images', $root]);
});

// A photo of 12 megapixels with some detail
$image = imagecreatetruecolor(4000, 3000);
mt_srand(1);

for ($i = 0; $i < 3000; $i++) {
    $size = mt_rand(20, 400);
    imagefilledellipse($image, mt_rand(0, 4000), mt_rand(0, 3000), $size, $size, mt_rand(0, 0xffffff));
}

imagejpeg($image, $dir . '/000.jpg', 85);
unset($image);

for ($i = 1; $i < 500; $i++) {
    copy($dir . '/000.jpg', \sprintf('%s/%03d.jpg', $dir, $i));
}

$size       = new Size(Size::WIDTH, 200);
$thumbnails = new Thumbnails('thumb_', 82, INF);
$start      = hrtime(true);

for ($i = 0; $i < 10; $i++) {
    $thumbnails->get($dir, \sprintf('%03d.jpg', $i), $size);
}

printf("Make one thumbnail: %.0f ms\n", (hrtime(true) - $start) / 1e7);

for ($i = 10; $i < 500; $i++) {
    copy($dir . '/thumbs/thumb_000.jpg', \sprintf('%s/thumbs/thumb_%03d.jpg', $dir, $i));
}

clearstatcache();
$start  = hrtime(true);
$folder = Folder::open($root, 'images/large');

foreach ($folder->files ?? [] as $file) {
    $thumbnails->get($dir, $file, $size);
}

printf("A gallery of %d photos with thumbnails: %.1f ms\n", \count($folder->files ?? []), (hrtime(true) - $start) / 1e6);
