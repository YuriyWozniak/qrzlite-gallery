<?php

namespace QrzLite\Tests\Unit;

use Joomla\Registry\Registry;
use PHPUnit\Framework\TestCase;
use QrzLite\Plugin\Content\Gallery\Gallery\Options;

final class OptionsTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $params
     */
    private static function options(array $params = []): Options
    {
        return new Options(new Registry($params));
    }

    /**
     * The defaults in the code are those of the settings form: a plugin that was never saved works the same.
     */
    public function testTheDefaultsAreThoseOfTheForm(): void
    {
        $xml = simplexml_load_file(SRC_PATH . '/qrzlitegallery.xml');
        $this->assertNotFalse($xml);
        $form = [];

        foreach ($xml->xpath('//field') ?: [] as $field) {
            $form[(string) $field['name']] = (string) $field['default'];
        }

        $saved = self::options($form);
        $new   = self::options();

        $this->assertSame($saved->css(), $new->css());
        $this->assertEquals($saved->size(), $new->size());
        $this->assertEquals($saved->thumbnails(), $new->thumbnails());
        $this->assertSame($saved->titles(), $new->titles());
        $this->assertSame($saved->baseFolder(), $new->baseFolder());
        $this->assertSame($saved->zoomClass(), $new->zoomClass());

        foreach (['tag_yoogallery', 'tag_gallery', 'tag_random', 'random_frame', 'lightbox', 'counter'] as $on) {
            $this->assertSame('1', $form[$on], $on);
        }

        foreach (['lightbox_title', 'zoom'] as $off) {
            $this->assertSame('0', $form[$off], $off);
        }
    }

    public function testWrongValuesCountAsTheDefaults(): void
    {
        $wrong = self::options([
            'base_folder'  => '../tmp', 'size_by' => 'area', 'size' => 'big', 'quality' => '', 'naming' => 'x', 'titles' => 'x',
            'border_color' => 'red;}body{display:none', 'hover_color' => '#12', 'shadow' => 'x', 'radius' => 'x',
        ]);

        $this->assertSame(self::options()->css(), $wrong->css());
        $this->assertEquals(self::options()->size(), $wrong->size());
        $this->assertEquals(self::options()->thumbnails(), $wrong->thumbnails());
        $this->assertSame('images', $wrong->baseFolder());
        $this->assertSame('words', $wrong->titles());
    }

    public function testLook(): void
    {
        $css = self::options(['gap_rows' => 30, 'gap_columns' => 31, 'border_color' => '#DDD', 'radius' => 0, 'shadow' => 'none', 'darkness' => 500])->css();

        foreach (['--qg-gap:30px 31px;', '--qg-color:#DDD;', '--qg-radius:0px;', '--qg-shadow:none;', '--qg-dark:1;'] as $value) {
            $this->assertStringContainsString($value, $css);
        }
    }

    public function testTheSizeOfATagWins(): void
    {
        $options = self::options(['size_by' => 'longest', 'size' => 180]);

        $this->assertSame('l180', $options->size()->name());
        $this->assertSame('w140', $options->size(['width' => '140'])->name());
        $this->assertSame('h90', $options->size(['width' => '140', 'height' => '90'])->name());
        $this->assertSame('l180', $options->size(['width' => 'wide'])->name());
        $this->assertSame('w2000', $options->size(['width' => '999999'])->name());
    }

    public function testClasses(): void
    {
        $this->assertSame('kf-gallery my', self::options(['css_class' => ' kf-gallery my" '])->cssClass());
        $this->assertSame('', self::options(['zoom_class' => 'x'])->zoomClass());
        $this->assertSame('x', self::options(['zoom' => 1, 'zoom_class' => 'x'])->zoomClass());
        $this->assertSame('', self::options(['zoom' => 1, 'zoom_class' => 'x y'])->zoomClass());
    }
}
