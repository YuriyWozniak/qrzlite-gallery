<?php

namespace QrzLite\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use QrzLite\Plugin\Content\Gallery\Gallery\Folder;
use QrzLite\Tests\Support\Photos;

final class FolderTest extends TestCase
{
    use Photos;

    /**
     * @return array<string, array{string, ?string}>
     */
    public static function paths(): array
    {
        return [
            'slashes around'     => ['/images/trip/', 'images/trip'],
            'backslashes'        => ['images\\trip', 'images/trip'],
            'double slash'       => ['images//trip', 'images/trip'],
            'Cyrillic and space' => ['images/stories/MіsNezalezhnіst 2005/1', 'images/stories/MіsNezalezhnіst 2005/1'],
            'a dot in a name'    => ['images/v1.2', 'images/v1.2'],
            'images itself'      => ['images', 'images'],
            'empty'              => ['', null],
            'outside images'     => ['administrator/logs', null],
            'a similar name'     => ['images2/trip', null],
            'up'                 => ['images/../configuration', null],
            'up, backslashes'    => ['images\\..\\tmp', null],
            'hidden folder'      => ['images/.git', null],
            'a null byte'        => ["images/a\0b", null],
            'a stream'           => ['phar://images/a', null],
            'a stream inside'    => ['images/phar://a', null],
        ];
    }

    #[DataProvider('paths')]
    public function testClean(string $path, ?string $clean): void
    {
        $this->assertSame($clean, Folder::clean($path));
    }

    public function testPhotosAreSortedByNameAndNothingElseIsListed(): void
    {
        foreach (['b.jpg', 'a.PNG', 'c.webp', '10.jpg', '2.jpg', 'thumbs/thumb_b.jpg'] as $file) {
            $this->photo('images/trip/' . $file);
        }

        file_put_contents(JPATH_ROOT . '/images/trip/index.html', '');
        file_put_contents(JPATH_ROOT . '/images/trip/.hidden.jpg', '');
        mkdir(JPATH_ROOT . '/images/trip/folder.jpg');

        $folder = Folder::open(JPATH_ROOT, '/images/trip');

        $this->assertNotNull($folder);
        $this->assertSame(['10.jpg', '2.jpg', 'a.PNG', 'b.jpg', 'c.webp'], $folder->files);
    }

    public function testNoFolderAndNoPhotos(): void
    {
        $this->assertNull(Folder::open(JPATH_ROOT, 'images/nothing'));
        mkdir(JPATH_ROOT . '/images/empty', 0777, true);
        $this->assertNull(Folder::open(JPATH_ROOT, 'images/empty'));
    }
}
