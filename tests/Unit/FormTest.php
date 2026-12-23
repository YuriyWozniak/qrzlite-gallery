<?php

namespace QrzLite\Tests\Unit;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Language;
use Joomla\CMS\WebAsset\WebAssetManager;
use Joomla\CMS\WebAsset\WebAssetRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use QrzLite\Plugin\Content\Gallery\Field\PreviewField;
use QrzLite\Plugin\Content\Gallery\Rule\ImagesFolderRule;
use QrzLite\Tests\Support\Photos;

/**
 * The plugin's own form fields and rule.
 */
final class FormTest extends TestCase
{
    use Photos;

    /**
     * @return array<string, array{string|null, bool}>
     */
    public static function folders(): array
    {
        return [
            'nothing'           => [null, true],
            'empty'             => ['', true],
            'images'            => ['images', true],
            'a folder in it'    => ['/images/trip/', true],
            'a missing folder'  => ['images/none', false],
            'outside images'    => ['media', false],
            'out of images'     => ['images/../media', false],
            'a file, no folder' => ['images/trip/a.jpg', false],
        ];
    }

    #[DataProvider('folders')]
    public function testTheBaseFolder(?string $value, bool $valid): void
    {
        $this->photo('images/trip/a.jpg');

        $this->assertSame($valid, (new ImagesFolderRule())->test(new \SimpleXMLElement('<field/>'), $value));
    }

    public function testThePreviewHasTheSavedLook(): void
    {
        $language = $this->createStub(Language::class);
        $language->method('_')->willReturnArgument(0);
        Factory::$language = $language;
        $used              = [];
        $assets            = $this->createStub(WebAssetManager::class);
        $assets->method('getRegistry')->willReturn($this->createStub(WebAssetRegistry::class));
        $assets->method('__call')->willReturnCallback(static function (string $method, array $arguments) use ($assets, &$used): WebAssetManager {
            $used[] = $method . ' ' . $arguments[0];

            return $assets;
        });
        $page = $this->createStub(HtmlDocument::class);
        $page->method('getWebAssetManager')->willReturn($assets);
        $app = $this->createStub(CMSWebApplicationInterface::class);
        $app->method('getDocument')->willReturn($page);
        $before               = Factory::$application;
        Factory::$application = $app;

        try {
            $form = $this->createStub(Form::class);
            $form->method('getValue')->willReturn((object) ['border' => '7', 'border_color' => '"><script>', 'shadow' => 'light']);
            $field = new PreviewField($form);
            $field->setup(new \SimpleXMLElement('<field name="preview" type="preview"/>'), null);
            $html = (new \ReflectionMethod($field, 'getInput'))->invoke($field);
        } finally {
            Factory::$application = $before;
        }

        $this->assertStringContainsString('--qg-border:7px;', $html);
        $this->assertStringContainsString('--qg-color:#c8c8c8;', $html);
        $this->assertStringContainsString('--qg-shadow:0 1px 3px rgba(0, 0, 0, .15);', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertSame(4, substr_count($html, '<img '));
        $this->assertContains('useScript plg_content_qrzlitegallery.settings', $used);
        $this->assertContains('useStyle plg_content_qrzlitegallery.gallery', $used, 'The style sheet of the real gallery');
    }
}
