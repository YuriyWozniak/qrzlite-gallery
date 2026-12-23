<?php

namespace QrzLite\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use QrzLite\Plugin\Content\Gallery\Gallery\Size;
use QrzLite\Plugin\Content\Gallery\Gallery\Thumbnails;
use QrzLite\Tests\Support\Photos;

final class ThumbnailsTest extends TestCase
{
    use Photos;

    private const DIR = JPATH_ROOT . '/images/trip';

    /**
     * @return array<string, array{Size, int, int, int, int}>
     */
    public static function sizes(): array
    {
        return [
            'width'                    => [new Size(Size::WIDTH, 200), 400, 300, 200, 150],
            'height'                   => [new Size(Size::HEIGHT, 150), 300, 400, 113, 150],
            'longest side of a tall'   => [new Size(Size::LONGEST, 200), 300, 400, 150, 200],
            'a small photo stays'      => [new Size(Size::WIDTH, 200), 100, 80, 100, 80],
            'very wide: at least 1 px' => [new Size(Size::WIDTH, 20), 2000, 3, 20, 1],
        ];
    }

    #[DataProvider('sizes')]
    public function testSizes(Size $size, int $width, int $height, int $thumbWidth, int $thumbHeight): void
    {
        $this->photo('images/trip/a.jpg', $width, $height);

        $this->assertSame(['thumbs/thumb_a.jpg', $thumbWidth, $thumbHeight], (new Thumbnails('thumb_', 82))->get(self::DIR, 'a.jpg', $size));
        $this->assertSame([$thumbWidth, $thumbHeight], $this->sizeOf('images/trip/thumbs/thumb_a.jpg'));
    }

    public function testEveryFormat(): void
    {
        foreach (['jpg', 'png', 'gif', 'webp'] as $type) {
            $this->photo('images/trip/a.' . $type);
            $this->assertSame(['thumbs/a.' . $type, 200, 150], (new Thumbnails('', 82))->get(self::DIR, 'a.' . $type, new Size(Size::WIDTH, 200)));
            $this->assertSame(
                mime_content_type(self::DIR . '/a.' . $type),
                mime_content_type(self::DIR . '/thumbs/a.' . $type)
            );
        }

        $this->assertSame([], glob(self::DIR . '/thumbs/.*.part'));
    }

    public function testAnOldThumbnailIsUsedAsItIs(): void
    {
        $this->photo('images/trip/a.jpg', 400, 301);
        $old = $this->photo('images/trip/thumbs/thumb_a.jpg', 200, 150);
        touch($old);
        $hash = md5_file($old);

        $this->assertSame(['thumbs/thumb_a.jpg', 200, 150], (new Thumbnails('thumb_', 82))->get(self::DIR, 'a.jpg', new Size(Size::WIDTH, 200)));
        $this->assertSame($hash, md5_file($old));
    }

    public function testAnEnlargedOldThumbnailIsUsed(): void
    {
        $this->photo('images/trip/a.jpg', 100, 75);
        touch($this->photo('images/trip/thumbs/thumb_a.jpg', 200, 150));

        $this->assertSame(['thumbs/thumb_a.jpg', 200, 150], (new Thumbnails('thumb_', 82))->get(self::DIR, 'a.jpg', new Size(Size::WIDTH, 200)));
    }

    public function testTwoSizesDoNotOverwriteEachOther(): void
    {
        $this->photo('images/trip/a.jpg');
        $thumbnails = new Thumbnails('thumb_', 82);

        for ($i = 0; $i < 2; $i++) {
            $this->assertSame(['thumbs/thumb_a.jpg', 200, 150], $thumbnails->get(self::DIR, 'a.jpg', new Size(Size::WIDTH, 200)));
            $this->assertSame(['thumbs/h60/thumb_a.jpg', 80, 60], $thumbnails->get(self::DIR, 'a.jpg', new Size(Size::HEIGHT, 60)));
        }
    }

    public function testACroppedThumbnailIsTheMiddleOfThePhoto(): void
    {
        $photo = $this->photo('images/trip/a.jpg', 400, 400, 250);
        $image = imagecreatefromjpeg($photo);
        $this->assertNotFalse($image);
        imagefilledrectangle($image, 0, 0, 399, 60, 0);
        imagejpeg($image, $photo);
        $size       = new Size(Size::CROP, 160, 100);
        $thumbnails = new Thumbnails('thumb_', 82);

        $this->assertSame(['thumbs/thumb_a.jpg', 160, 100], $thumbnails->get(self::DIR, 'a.jpg', $size));
        $this->assertSame([160, 100], $this->sizeOf('images/trip/thumbs/thumb_a.jpg'));
        $thumb = imagecreatefromjpeg(self::DIR . '/thumbs/thumb_a.jpg');
        $this->assertNotFalse($thumb);
        $this->assertGreaterThan(200, (int) imagecolorat($thumb, 80, 3) & 0xff, 'The dark top is cut off');
        $this->assertSame('c160x100', $size->name());
        $this->assertSame([160, 60], $size->of(400, 60), 'Not high enough: only the sides are cut');
        $this->assertSame([90, 60], $size->of(90, 60), 'Not enlarged');
    }

    public function testAReplacedPhotoGetsANewThumbnail(): void
    {
        $photo = $this->photo('images/trip/a.jpg', 400, 300, 0);
        $size  = new Size(Size::WIDTH, 200);
        (new Thumbnails('thumb_', 82))->get(self::DIR, 'a.jpg', $size);
        $hash = md5_file(self::DIR . '/thumbs/thumb_a.jpg');

        $this->photo('images/trip/a.jpg', 400, 300, 250);
        touch($photo, time() + 10);
        clearstatcache();

        $this->assertSame(['thumbs/thumb_a.jpg', 200, 150], (new Thumbnails('thumb_', 82))->get(self::DIR, 'a.jpg', $size));
        $this->assertNotSame($hash, md5_file(self::DIR . '/thumbs/thumb_a.jpg'));
    }

    public function testAWrongFileUnderTheSizesNameIsReplaced(): void
    {
        $this->photo('images/trip/a.jpg');
        touch($this->photo('images/trip/thumbs/thumb_a.jpg', 50, 50));
        touch($this->photo('images/trip/thumbs/w200/thumb_a.jpg', 60, 60));

        $this->assertSame(['thumbs/w200/thumb_a.jpg', 200, 150], (new Thumbnails('thumb_', 82))->get(self::DIR, 'a.jpg', new Size(Size::WIDTH, 200)));
        $this->assertSame([50, 50], $this->sizeOf('images/trip/thumbs/thumb_a.jpg'));
    }

    /**
     * Where the dark corner of the stored photo is for people: left or right, top or bottom.
     *
     * @return array<string, array{int, int, int, string}>
     */
    public static function orientations(): array
    {
        return [
            'upright'              => [1, 200, 150, 'top left'],
            'mirrored'             => [2, 200, 150, 'top right'],
            'upside down'          => [3, 200, 150, 'bottom right'],
            'mirrored upside down' => [4, 200, 150, 'bottom left'],
            'mirrored on its side' => [5, 200, 267, 'top left'],
            'on its left side'     => [6, 200, 267, 'top right'],
            'mirrored, other side' => [7, 200, 267, 'bottom right'],
            'on its right side'    => [8, 200, 267, 'bottom left'],
        ];
    }

    #[DataProvider('orientations')]
    public function testATurnedPhoto(int $orientation, int $width, int $height, string $corner): void
    {
        if (!\function_exists('exif_read_data')) {
            $this->markTestSkipped('No exif extension');
        }

        $photo = $this->photo('images/trip/a.jpg', 400, 300, 250);
        $image = imagecreatefromjpeg($photo);
        $this->assertNotFalse($image);
        imagefilledrectangle($image, 0, 0, 150, 100, 0);
        imagejpeg($image, $photo);
        // An EXIF block with the orientation after the start of the JPEG
        $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0" . \chr($orientation) . "\0\0\0\0\0\0";
        $jpeg = (string) file_get_contents($photo);
        file_put_contents($photo, substr($jpeg, 0, 2) . "\xff\xe1" . pack('n', \strlen($exif) + 2) . $exif . substr($jpeg, 2));

        $thumbnails = new Thumbnails('thumb_', 82);
        $expected   = ['thumbs/thumb_a.jpg', $width, $height];
        $this->assertSame($expected, $thumbnails->get(self::DIR, 'a.jpg', new Size(Size::WIDTH, 200)));
        $this->assertSame([$width, $height], $this->sizeOf('images/trip/thumbs/thumb_a.jpg'));

        $thumb = imagecreatefromjpeg(self::DIR . '/thumbs/thumb_a.jpg');
        $this->assertNotFalse($thumb);

        foreach (['top left' => [10, 10], 'top right' => [$width - 10, 10], 'bottom left' => [10, $height - 10], 'bottom right' => [$width - 10, $height - 10]] as $name => [$x, $y]) {
            $this->assertSame($name === $corner, ((int) imagecolorat($thumb, $x, $y) & 0xff) < 128, $name);
        }

        $time = filemtime(self::DIR . '/thumbs/thumb_a.jpg');
        $this->assertSame($expected, $thumbnails->get(self::DIR, 'a.jpg', new Size(Size::WIDTH, 200)), 'It is used again');
        $this->assertSame($time, filemtime(self::DIR . '/thumbs/thumb_a.jpg'));
    }

    public function testNoTimeLeft(): void
    {
        $this->photo('images/trip/a.jpg');
        $this->photo('images/trip/b.jpg');
        $size  = new Size(Size::WIDTH, 200);
        $first = new Thumbnails('thumb_', 82, 0.000001);

        $this->assertSame(['thumbs/thumb_a.jpg', 200, 150], $first->get(self::DIR, 'a.jpg', $size), 'One is always made');
        $this->assertTrue($first->isComplete());
        $this->assertSame(['b.jpg', 200, 150], $first->get(self::DIR, 'b.jpg', $size), 'The photo itself, smaller');
        $this->assertFalse($first->isComplete());

        $second = new Thumbnails('thumb_', 82, 0.000001);
        $this->assertSame(['thumbs/thumb_a.jpg', 200, 150], $second->get(self::DIR, 'a.jpg', $size));
        $this->assertSame(['thumbs/thumb_b.jpg', 200, 150], $second->get(self::DIR, 'b.jpg', $size), 'The next view gets further');
        $this->assertTrue($second->isComplete());
    }

    public function testTheTimeLimitFollowsPhp(): void
    {
        $this->assertSame(10.0, Thumbnails::timeLimit(0));
        $this->assertSame(10.0, Thumbnails::timeLimit(30));
        $this->assertSame(5.0, Thumbnails::timeLimit(10));
    }

    public function testWithoutAThumbnailThePhotoIsShownSmaller(): void
    {
        $this->photo('images/trip/a.jpg');
        // A file where the folder should be: it cannot be created, whoever runs the test
        file_put_contents(self::DIR . '/thumbs', '');

        $this->assertSame(['a.jpg', 200, 150], (new Thumbnails('thumb_', 82))->get(self::DIR, 'a.jpg', new Size(Size::WIDTH, 200)));
    }

    public function testAPhotoTooLargeForTheMemoryIsNotOpened(): void
    {
        $this->photo('images/trip/a.jpg', 3000, 3000);
        $limit = (string) \ini_get('memory_limit');
        ini_set('memory_limit', (string) (memory_get_usage(true) + (20 << 20)));

        try {
            $thumb = (new Thumbnails('thumb_', 82))->get(self::DIR, 'a.jpg', new Size(Size::WIDTH, 200));
        } finally {
            ini_set('memory_limit', $limit);
        }

        $this->assertSame(['a.jpg', 200, 200], $thumb);
    }

    public function testBrokenFiles(): void
    {
        mkdir(self::DIR, 0777, true);
        file_put_contents(self::DIR . '/text.jpg', 'not an image');
        $this->assertNull((new Thumbnails('thumb_', 82))->get(self::DIR, 'text.jpg', new Size(Size::WIDTH, 200)));

        // The header is fine, the rest is missing
        $photo = $this->photo('images/trip/cut.png');
        file_put_contents($photo, substr((string) file_get_contents($photo), 0, 40));
        $this->assertSame(['cut.png', 200, 150], (new Thumbnails('thumb_', 82))->get(self::DIR, 'cut.png', new Size(Size::WIDTH, 200)));
    }
}
