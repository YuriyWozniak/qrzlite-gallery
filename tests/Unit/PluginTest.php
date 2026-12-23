<?php

namespace QrzLite\Tests\Unit;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Cache\CacheController;
use Joomla\CMS\Cache\CacheControllerFactoryInterface;
use Joomla\CMS\Document\FeedDocument;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Event\PageCache\IsExcludedEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Router\SiteRouter;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\WebAsset\WebAssetManager;
use Joomla\CMS\WebAsset\WebAssetRegistry;
use Joomla\Input\Input;
use Joomla\Registry\Registry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use QrzLite\Plugin\Content\Gallery\Extension\Gallery;
use QrzLite\Plugin\Content\Gallery\Gallery\Options;
use QrzLite\Plugin\Content\Gallery\Gallery\Renderer;
use QrzLite\Plugin\Content\Gallery\Gallery\Thumbnails;
use QrzLite\Tests\Support\Photos;

final class PluginTest extends TestCase
{
    use Photos;

    /** @var list<string> */
    private array $styles = [];

    /** @var array<string, mixed> */
    private array $scriptOptions = [];

    protected function setUp(): void
    {
        parent::setUp();
        $language = $this->createStub(Language::class);
        $language->method('_')->willReturnCallback(static fn (string $key): string => $key === 'PLG_CONTENT_QRZLITEGALLERY_PHOTO' ? 'Photo %d' : $key);
        Factory::$language = $language;
        $this->siteAt('');
    }

    private function siteAt(string $base): void
    {
        $root = new \ReflectionProperty(Uri::class, 'root');
        $root->setValue(null, ['prefix' => 'https://example.com', 'path' => $base]);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function prepare(string $text, array $params = [], string $context = 'com_content.article', ?CMSApplicationInterface $app = null): string
    {
        return $this->prepareWith($this->plugin($params, $app), $text, $context);
    }

    private function prepareWith(Gallery $plugin, string $text, string $context = 'com_content.article'): string
    {
        $item = (object) ['id' => 7, 'text' => $text];
        $plugin->onContentPrepare(new ContentPrepareEvent('onContentPrepare', [
            'context' => $context, 'subject' => $item, 'params' => new \stdClass(), 'page' => 0,
        ]));

        return $item->text;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function plugin(array $params = [], ?CMSApplicationInterface $app = null): Gallery
    {
        $plugin = new Gallery(['name' => 'qrzlitegallery', 'type' => 'content', 'params' => $params]);
        $plugin->setApplication($app ?? $this->app($this->page()));

        return $plugin;
    }

    private function app(HtmlDocument|FeedDocument $document, string $client = 'site'): CMSWebApplicationInterface
    {
        $app = $this->createStub(CMSWebApplicationInterface::class);
        $app->method('isClient')->willReturnCallback(static fn (string $name): bool => $name === $client);
        $app->method('getDocument')->willReturn($document);
        $app->method('getLanguage')->willReturn(Factory::$language);

        return $app;
    }

    private function page(): HtmlDocument
    {
        $assets = $this->createStub(WebAssetManager::class);
        $assets->method('getRegistry')->willReturn($this->createStub(WebAssetRegistry::class));
        $assets->method('__call')->willReturnCallback(function (string $method, array $arguments) use ($assets): WebAssetManager {
            $this->styles[] = $method . ' ' . $arguments[0];

            return $assets;
        });
        $page = $this->createStub(HtmlDocument::class);
        $page->method('getWebAssetManager')->willReturn($assets);
        $page->method('addScriptOptions')->willReturnCallback(function (string $key, mixed $options) use ($page): HtmlDocument {
            $this->scriptOptions[$key] = $options;

            return $page;
        });

        return $page;
    }

    public function testGallery(): void
    {
        $this->photo('images/trip/old_church.jpg');
        $this->photo('images/trip/a&b.png', 100, 50);

        $html = $this->prepare('<p>Before</p><p>{qrzlitegallery folder="images/trip" height="150"}</p><p>After</p>');

        $this->assertMatchesRegularExpression('#^<p>Before</p><ul class="qg-gallery" role="list">.*</ul><p>After</p>$#', $html);
        $this->assertStringContainsString('<a href="/images/trip/old_church.jpg" title="Old Church" data-qg-group="qg', $html);
        $this->assertStringContainsString('<img src="/images/trip/thumbs/thumb_old_church.jpg" alt="Old Church" width="200" height="150" loading="lazy"', $html);
        $this->assertStringContainsString('<a href="/images/trip/a%26b.png" title="A&amp;B"', $html);
        $this->assertStringContainsString('width="100" height="50"', $html);
        $this->assertContains('useStyle plg_content_qrzlitegallery.gallery', $this->styles);
        $this->assertContains('useScript plg_content_qrzlitegallery.lightbox', $this->styles);
        $this->assertTrue($this->scriptOptions['plg_content_qrzlitegallery']['counter']);
    }

    public function testTheAssetsAreAddedOnce(): void
    {
        $this->photo('images/trip/a.jpg');
        $plugin = $this->plugin();
        $first  = $this->prepareWith($plugin, '{qrzlitegallery folder="images/trip"}');
        $second = $this->prepareWith($plugin, '{qrzlitegallery folder="images/trip"}');

        $this->assertCount(3, $this->styles);
        $this->assertNotSame($first, $second, 'Two galleries of one folder are two series');
    }

    public function testWhatEditorsMakeOfTheTag(): void
    {
        $this->photo('images/stories/trip/a.jpg');

        foreach ([
            '{qrzlitegallery folder="/images/stories/trip/"}',
            '{qrzlitegallery folder=&quot;images/stories/trip&quot;}',
            '{qrzlitegallery&nbsp;width="140"&nbsp; folder = "<span>images/stories/trip</span>"}',
        ] as $tag) {
            $this->assertStringContainsString('<a href="/images/stories/trip/a.jpg"', $this->prepare($tag), $tag);
        }
    }

    public function testASiteInAFolder(): void
    {
        $this->siteAt('/joomla');
        $this->photo('images/trip/a.jpg');
        $html = $this->prepare('{qrzlitegallery folder="images/trip"}<img class="big" src="/joomla/images/trip/a.jpg">', ['zoom' => 1, 'zoom_class' => 'big']);

        $this->assertStringContainsString('<a href="/joomla/images/trip/a.jpg" title="A"', $html);
        $this->assertStringContainsString('src="/joomla/images/trip/thumbs/thumb_a.jpg"', $html);
        $this->assertStringContainsString('<a href="/joomla/images/trip/a.jpg" class="qg-zoom"', $html);
    }

    public function testRandomPhoto(): void
    {
        $this->photo('images/trip/a.jpg');

        $tag = '{qrzlitegallery folder="images/trip" width="140" random="1"}';

        $this->assertMatchesRegularExpression('#^<div class="qg-random qg-frame"><a href="/images/trip/a.jpg".* width="140" height="105"#', $this->prepare($tag));
        $this->assertStringStartsWith('<div class="qg-random">', $this->prepare($tag, ['random_frame' => 0]));
        $this->assertStringStartsWith('<ul class="qg-gallery"', $this->prepare('{qrzlitegallery folder="images/trip" random="0"}'));
        $this->assertSame('', $this->prepare('{qrzlitegallery folder="images/none" random="1"}'));
    }

    public function testATagInsideAParagraphWithTextKeepsTheParagraph(): void
    {
        $this->assertSame('<p>See </p>', $this->prepare('<p>See {qrzlitegallery folder="images/none"}</p>'));
        $this->assertSame('<p> and more</p>', $this->prepare('<p>{qrzlitegallery folder="images/none"} and more</p>'));
        $this->assertSame('', $this->prepare('<p style="text-align:center">&nbsp;{qrzlitegallery folder="images/none"}&nbsp;</p>'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refused(): array
    {
        return [
            'outside images' => ['{qrzlitegallery folder="administrator"}'],
            'up'             => ['{qrzlitegallery folder="images/../media"}'],
            'no attributes'  => ['{qrzlitegallery}'],
            'encoded up'     => ['{qrzlitegallery folder="images/&#46;&#46;/media"}'],
            'no folder'      => ['{qrzlitegallery width="200"}'],
        ];
    }

    #[DataProvider('refused')]
    public function testRefusedFolders(string $tag): void
    {
        $this->photo('images/a.jpg');
        $this->assertSame('', $this->prepare($tag));
    }

    public function testFilesThatAreNoImagesAreLeftOut(): void
    {
        mkdir(JPATH_ROOT . '/images/trip', 0777, true);
        file_put_contents(JPATH_ROOT . '/images/trip/a.jpg', 'text');

        $this->assertSame('', $this->prepare('{qrzlitegallery folder="images/trip"}'));
        $this->assertSame('', $this->prepare('{qrzlitegallery folder="images/trip" random="1"}'));
    }

    public function testTagsOfOtherExtensionsStay(): void
    {
        $this->photo('images/trip/a.jpg');

        foreach (['{gallery}trip{/gallery}', '{yoogallery src=[/images/trip]}', '{kfrandom src=[/images/trip]}', '{qrzlitegallerys folder="images/trip"}'] as $tag) {
            $this->assertSame($tag, $this->prepare($tag));
        }

        $this->assertSame([], $this->styles);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function titles(): array
    {
        return [
            'words'    => ['words', ' title="Стара Церква-2"', 'alt="Стара Церква-2"'],
            'sentence' => ['sentence', ' title="Стара церква 2"', 'alt="Стара церква 2"'],
            'file'     => ['file', ' title="стара_церква-2"', 'alt="стара_церква-2"'],
            'none'     => ['none', '', 'alt="Photo 1"'],
        ];
    }

    #[DataProvider('titles')]
    public function testTitles(string $titles, string $title, string $alt): void
    {
        $this->photo('images/trip/стара_церква-2.jpg');
        $html = $this->prepare('{qrzlitegallery folder="images/trip"}', ['titles' => $titles, 'css_class' => 'vv']);

        $this->assertStringContainsString('.jpg"' . $title . ' data-qg-group', $html);
        $this->assertStringContainsString($alt, $html);
        $this->assertStringContainsString('<ul class="qg-gallery vv"', $html);
    }

    public function testWithoutTheLightbox(): void
    {
        $this->photo('images/trip/a.jpg');

        $this->assertStringNotContainsString('data-qg-group', $this->prepare('{qrzlitegallery folder="images/trip"}', ['lightbox' => 0]));
        $this->assertCount(2, $this->styles);
        $this->assertSame([], $this->scriptOptions);
    }

    public function testSinglePhotos(): void
    {
        $this->photo('images/trip/a b.jpg');
        $this->photo('images/trip/thumbs/thumb_a b.jpg', 180, 135);
        $this->photo('images/trip/c.jpg');
        $on = ['zoom' => 1];

        $this->assertStringStartsWith(
            '<a href="/images/trip/a%20b.jpg" class="qg-zoom" title="A &quot;B&quot;" data-qg-group="qg',
            $this->prepare('<img class="left smartresize" src="images/trip/thumbs/thumb_a%20b.jpg#joomlaImage://x" alt="A &quot;B&quot;">', $on)
        );
        $this->assertStringContainsString('<a href="/images/trip/c.jpg"', $this->prepare("<img class='smartresize' src='/images/trip/c.jpg'>", $on));
        $this->assertStringContainsString('<a href="https://example.org/x.jpg?a=1&amp;b=2"', $this->prepare('<img src="https://example.org/x.jpg?a=1&amp;b=2" class="smartresize">', $on));

        // Nothing to do: another class, already a link, no address, the setting is off
        foreach (['<img class="nosmartresize" src="images/trip/c.jpg">', '<a href="/x"><img class="smartresize" src="images/trip/c.jpg"></a>', '<img class="smartresize">'] as $html) {
            $this->assertSame($html, $this->prepare($html, $on));
        }

        $html = '<img class="smartresize" src="images/trip/c.jpg">';
        $this->assertSame($html, $this->prepare($html));
    }

    public function testALostThumbnailOfASinglePhotoIsMadeAgain(): void
    {
        $this->photo('images/trip/a.jpg');
        $html = $this->prepare('<img class="smartresize" src="/images/trip/thumbs/thumb_a.jpg" width="180">', ['zoom' => 1]);

        $this->assertStringContainsString('src="/images/trip/thumbs/thumb_a.jpg"', $html);
        $this->assertSame([180, 135], $this->sizeOf('images/trip/thumbs/thumb_a.jpg'));

        // The photo is gone as well
        $lost = '<img class="smartresize" src="/images/trip/thumbs/thumb_x.jpg">';
        $this->assertStringContainsString('<a href="/images/trip/thumbs/thumb_x.jpg"', $this->prepare($lost, ['zoom' => 1]));
    }

    public function testPhotosInTheTextStayInTheirPlaces(): void
    {
        $this->photo('images/trip/castle.jpg');
        $this->photo('images/trip/gate.jpg');

        $html = $this->prepare(
            '<p>{qrzlitegallery width="100"}</p><p>The <img class="caption left" src="/images/trip/castle.jpg" title="Castle &amp; hill" alt=""'
            . ' style="width: 90px; float: right; margin-left: 5px"> stands</p><p>{/qrzlitegallery}</p>'
            . '<p>and {qrzlitegallery}<img src="images/trip/gate.jpg" border="0">{/qrzlitegallery} too <img src="images/trip/gate.jpg"></p>'
        );

        $this->assertMatchesRegularExpression('#^<p>The <span .*</span></span> stands</p><p>and <span .*</span> too <img src="images/trip/gate.jpg"></p>$#', $html);
        $this->assertStringContainsString('<span class="qg-photo left" style="--qg-width:100px;float: right;margin-left: 5px;"><a href="/images/trip/castle.jpg" class="qg-zoom" title="Castle &amp; hill"', $html);
        $this->assertStringContainsString('<img src="/images/trip/thumbs/thumb_castle.jpg" alt="Castle &amp; hill" width="100" height="75" loading="lazy" decoding="async"></a>', $html);
        $this->assertStringContainsString('<span class="qg-photo-caption">Castle &amp; hill</span>', $html);
        $this->assertStringContainsString('alt="Photo 1" width="200" height="150"', $html);
        $this->assertSame(1, substr_count($html, 'qg-photo-caption'));
        preg_match_all('/data-qg-group="(\w+)"/', $html, $groups);
        $this->assertCount(2, $groups[1]);
        $this->assertCount(1, array_unique($groups[1]), 'One series in one text');
        $this->assertContains('useScript plg_content_qrzlitegallery.lightbox', $this->styles);
    }

    public function testWhatIsLeftAloneInTheText(): void
    {
        $this->photo('images/trip/small.jpg', 150, 100);
        $this->photo('images/trip/a.jpg');
        file_put_contents(JPATH_ROOT . '/images/trip/broken.jpg', 'no image');
        $same = '<img src="https://example.org/a.jpg"><a href="/x"><img src="images/trip/a.jpg"></a><img src="images/trip/none.jpg"><img src="images/trip/broken.jpg"><img src="media/a.jpg"><img alt="x">';

        $this->assertSame($same, $this->prepare('{qrzlitegallery}' . $same . '{/qrzlitegallery}'));
        $this->assertSame(
            '<span class="qg-photo qg-small" style="--qg-width:150px;"><img src="/images/trip/small.jpg" alt="" width="150" height="100" loading="lazy" decoding="async"></span>',
            $this->prepare('{qrzlitegallery}<img src="images/trip/small.jpg">{/qrzlitegallery}')
        );
    }

    public function testATagWithAFolderDoesNotReachForAnEndTag(): void
    {
        $this->photo('images/trip/a.jpg');
        $this->photo('images/one/b.jpg');

        $html = $this->prepare('{qrzlitegallery folder="images/trip"}<p><img src="images/one/b.jpg"></p>{qrzlitegallery}<img src="images/one/b.jpg">{/qrzlitegallery}');
        $this->assertMatchesRegularExpression('#^<ul .*</ul><p><img src="images/one/b.jpg"></p><span .*</span>$#', $html);

        $html = $this->prepare('{qrzlitegallery folder="images/trip"}<img src="images/one/b.jpg">{/qrzlitegallery}');
        $this->assertMatchesRegularExpression('#^<ul .*</ul><img src="images/one/b.jpg">$#', $html);
        $this->assertSame('<p>a</p>b', $this->prepare('<p>a</p>{/qrzlitegallery}{qrzlitegallery}b'));
    }

    public function testPhotosInAListLeadToTheArticle(): void
    {
        $this->photo('images/trip/a.jpg');
        $router = $this->createStub(SiteRouter::class);
        $router->method('build')->willReturnCallback(static fn (string $url): Uri => new Uri($url));
        (new \ReflectionProperty(Route::class, '_router'))->setValue(null, ['site' => $router]);
        $item = (object) ['text' => '{qrzlitegallery}<img src="images/trip/a.jpg" title="A">{/qrzlitegallery}', 'slug' => '7:trip', 'catid' => 2, 'language' => '*'];
        $this->plugin()->onContentPrepare(new ContentPrepareEvent('onContentPrepare', [
            'context' => 'com_content.category', 'subject' => $item, 'params' => new \stdClass(), 'page' => 0,
        ]));

        $this->assertMatchesRegularExpression('#<a href="[^"]*view=article&amp;id=7:trip&amp;catid=2"><img src="/images/trip/thumbs/thumb_a.jpg" alt="A" width="160" height="100"#', $item->text);
        $this->assertStringNotContainsString('data-qg-group', $item->text);
    }

    public function testTheSearchIndexAndFeedsGetNoTags(): void
    {
        $this->photo('images/trip/a.jpg');
        $text = '<p>Text</p><p>{qrzlitegallery folder="images/trip"}</p>{qrzlitegallery folder="images/trip" random="1"}';

        $this->assertSame('<p>Text</p>', $this->prepare($text, [], 'com_finder.indexer', $this->app($this->page(), 'administrator')));
        $this->assertSame('<p>Text</p>', $this->prepare($text, [], 'com_content.category', $this->app($this->createStub(FeedDocument::class))));
        $this->assertSame([], $this->styles);
    }

    public function testTheAdministratorAndOtherItemsStayAsTheyAre(): void
    {
        $this->assertSame('{qrzlitegallery folder="images/trip"}', $this->prepare('{qrzlitegallery folder="images/trip"}', [], 'com_content.article', $this->app($this->page(), 'administrator')));
        $this->assertSame('', $this->prepare(''));
    }

    /**
     * A plugin that has no time left for thumbnails.
     */
    private function hurried(CMSWebApplicationInterface $app): Gallery
    {
        $plugin = $this->plugin([], $app);
        $this->photo('images/trip/a.jpg');
        $this->photo('images/trip/b.jpg');
        $renderer = new Renderer(new Options(new Registry()), JPATH_ROOT, '');
        $spent    = new \ReflectionProperty(Thumbnails::class, 'spent');
        $spent->setValue((new \ReflectionProperty(Renderer::class, 'thumbnails'))->getValue($renderer), 100.0);
        (new \ReflectionProperty(Gallery::class, 'renderer'))->setValue($plugin, $renderer);

        return $plugin;
    }

    public function testAPageWithMissingThumbnailsIsNotCached(): void
    {
        $page  = $this->page();
        $input = $this->createStub(Input::class);
        $input->method('__call')->willReturn('com_content');
        $app = $this->createMock(CMSWebApplicationInterface::class);
        $app->method('isClient')->willReturn(true);
        $app->method('getDocument')->willReturn($page);
        $app->method('getInput')->willReturn($input);
        $app->method('getLanguage')->willReturn(Factory::$language);
        $app->expects($this->once())->method('allowCache')->with(false);
        $app->expects($this->once())->method('setHeader')->with('X-Accel-Expires', '0', true);

        $cache = $this->createMock(CacheController::class);
        $cache->expects($this->exactly(2))->method('__call')->with('clean');
        $groups  = [];
        $factory = $this->createStub(CacheControllerFactoryInterface::class);
        $factory->method('createCacheController')->willReturnCallback(static function (string $type, array $options) use ($cache, &$groups): CacheController {
            $groups[] = $options['defaultgroup'];

            return $cache;
        });

        $plugin = $this->hurried($app);
        $plugin->setCacheControllerFactory($factory);
        $html = $this->prepareWith($plugin, '{qrzlitegallery folder="images/trip"}');
        $this->assertStringContainsString('<img src="/images/trip/a.jpg" alt="A" width="200" height="150"', $html);

        $plugin->onAfterRender();
        $this->assertSame(['com_content', 'mod_custom'], $groups);

        $event = new IsExcludedEvent('onPageCacheIsExcluded');
        $plugin->onPageCacheIsExcluded($event);
        $this->assertSame([true], $event->getArgument('result'));
    }

    public function testAFinishedPageMayBeCached(): void
    {
        $this->photo('images/trip/a.jpg');
        $app = $this->createMock(CMSWebApplicationInterface::class);
        $app->method('isClient')->willReturn(true);
        $app->method('getDocument')->willReturn($this->page());
        $app->method('getLanguage')->willReturn(Factory::$language);
        $app->expects($this->never())->method('allowCache');
        $app->expects($this->never())->method('setHeader');
        $plugin = $this->plugin([], $app);

        foreach (['no tag', '{qrzlitegallery folder="images/trip"}'] as $text) {
            $this->prepareWith($plugin, $text);
            $plugin->onAfterRender();
            $event = new IsExcludedEvent('onPageCacheIsExcluded');
            $plugin->onPageCacheIsExcluded($event);
            $this->assertSame([], $event->getArgument('result') ?? []);
        }
    }

    public function testTheEventsHaveTheirMethods(): void
    {
        foreach (Gallery::getSubscribedEvents() as $event => $method) {
            $this->assertSame($event, $method);
            $this->assertTrue(method_exists(Gallery::class, $method));
        }
    }
}
