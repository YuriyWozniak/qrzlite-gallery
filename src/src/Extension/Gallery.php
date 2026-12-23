<?php

/**
 * @package     QrzLite Gallery
 * @copyright   (C) 2026 Yuriy Wozniak
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace QrzLite\Plugin\Content\Gallery\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Cache\CacheControllerFactoryAwareInterface;
use Joomla\CMS\Cache\CacheControllerFactoryAwareTrait;
use Joomla\CMS\Cache\Exception\CacheExceptionInterface;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Event\PageCache\IsExcludedEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\SubscriberInterface;
use QrzLite\Plugin\Content\Gallery\Gallery\Options;
use QrzLite\Plugin\Content\Gallery\Gallery\Renderer;

/**
 * Photo galleries from folders, with the tags of older gallery extensions, so articles need no change:
 *
 *   {yoogallery src=[/images/trip] width=[200]}   all photos of a folder (YOOgallery)
 *   {gallery}trip{/gallery}                       the same, the folder is below the base folder (SIGE)
 *   {galleryrandom src=[/images/trip]}            one random photo; {kfrandom} is its older name
 *
 * and single photos with a CSS class that open full size.
 */
final class Gallery extends CMSPlugin implements SubscriberInterface, CacheControllerFactoryAwareInterface
{
    use CacheControllerFactoryAwareTrait;

    private const ASSETS = 'plg_content_qrzlitegallery';

    /** Setting => tag. A tag alone in a paragraph takes the paragraph with it: a list cannot be inside one. */
    private const TAGS = [
        'tag_yoogallery' => '\{yoogallery\s+(?<attributes>[^}]*)\}',
        'tag_gallery'    => '\{gallery\}(?<folder>.*?)\{/gallery\}',
        'tag_random'     => '\{(?:galleryrandom|kfrandom)\b(?<attributes>[^}]*)\}',
    ];

    private ?Renderer $renderer = null;

    private bool $assetsAdded = false;

    /**
     * @return array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare'      => 'onContentPrepare',
            'onAfterRender'         => 'onAfterRender',
            'onPageCacheIsExcluded' => 'onPageCacheIsExcluded',
        ];
    }

    public function onContentPrepare(ContentPrepareEvent $event): void
    {
        $item = $event->getItem();

        if (!isset($item->text) || !\is_string($item->text) || $item->text === '') {
            return;
        }

        $options = new Options($this->params);

        // The search index needs the words of the article only. It is also built in the administrator and the console.
        if ($event->getContext() === 'com_finder.indexer') {
            $item->text = $this->replaceTags($item->text, $options, static fn (): string => '');

            return;
        }

        $app = $this->getApplication();

        if (!$app instanceof CMSWebApplicationInterface || !$app->isClient('site')) {
            return;
        }

        $document = $app->getDocument();

        // Feeds and other formats have no styles and no lightbox
        if (!$document instanceof HtmlDocument) {
            $item->text = $this->replaceTags($item->text, $options, static fn (): string => '');

            return;
        }

        $renderer = $this->renderer ??= new Renderer($options, JPATH_ROOT, rtrim(Uri::root(true), '/'));
        $before   = $item->text;
        $text     = $this->replaceTags(
            $before,
            $options,
            function (string $tag, array $match) use ($options, $renderer): string {
                $this->loadLanguage();

                if ($tag === 'tag_gallery') {
                    $folder = trim(self::plain($match['folder']), " \t\n\r/\\");

                    return $folder === '' ? '' : $renderer->gallery($options->baseFolder() . '/' . $folder);
                }

                $attributes = self::attributes($match['attributes']);

                return $tag === 'tag_random'
                    ? $renderer->random($attributes['src'] ?? $options->baseFolder(), $attributes)
                    : $renderer->gallery($attributes['src'] ?? '', $attributes);
            }
        );
        $class = $options->zoomClass();

        if ($class !== '' && str_contains($text, $class)) {
            $text = $renderer->zoom($text, $class);
        }

        if ($text !== $before) {
            $item->text = $text;
            $this->addAssets($document, $options);
        }
    }

    /**
     * A page with thumbnails still to be made must not stay in a cache with the full-size photos in their place: not in
     * a proxy (nginx reads X-Accel-Expires), and not as the cached view or module that a later page is built from.
     * The Joomla page cache asks onPageCacheIsExcluded().
     */
    public function onAfterRender(): void
    {
        $app = $this->getApplication();

        if ($this->isComplete() || !$app instanceof CMSWebApplicationInterface) {
            return;
        }

        $app->allowCache(false);
        $app->setHeader('X-Accel-Expires', '0', true);

        foreach ([$app->getInput()->getCmd('option', 'com_content'), 'mod_custom'] as $group) {
            try {
                $this->getCacheControllerFactory()->createCacheController('callback', [
                    'defaultgroup' => $group,
                    'cachebase'    => $app->get('cache_path') ?: JPATH_CACHE,
                ])->clean();
            } catch (CacheExceptionInterface) {
                // The cache cannot be cleaned: it expires by itself
            }
        }
    }

    public function onPageCacheIsExcluded(IsExcludedEvent $event): void
    {
        if (!$this->isComplete()) {
            $event->addResult(true);
        }
    }

    private function isComplete(): bool
    {
        return $this->renderer === null || $this->renderer->isComplete();
    }

    /**
     * @param  callable(string, array<string>): string  $replace  Gets the setting of the tag and the match
     */
    private function replaceTags(string $text, Options $options, callable $replace): string
    {
        foreach (self::TAGS as $tag => $pattern) {
            if (!$options->on($tag)) {
                continue;
            }

            $text = preg_replace_callback(
                '#(?<open><p\b[^>]*>(?:\s|&nbsp;)*)?' . $pattern . '(?(open)(?:\s|&nbsp;)*</p>)#s',
                static fn (array $match): string => $replace($tag, $match),
                $text
            ) ?? $text;
        }

        return $text;
    }

    /**
     * src=[...] width=[...] height=[...]
     *
     * @return array<string, string>
     */
    private static function attributes(string $text): array
    {
        preg_match_all('#(\w+)\s*=\s*\[([^\]]*)\]#', self::plain($text), $matches, PREG_SET_ORDER);

        return array_column($matches, 2, 1);
    }

    /**
     * What an editor made of a tag's text (spans, entities), as plain text.
     */
    private static function plain(string $html): string
    {
        return str_replace("\u{a0}", ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function addAssets(HtmlDocument $document, Options $options): void
    {
        if ($this->assetsAdded) {
            return;
        }

        $this->assetsAdded = true;
        $this->loadLanguage();

        $assets = $document->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile(self::ASSETS);
        $assets->useStyle(self::ASSETS . '.gallery');
        $assets->addInlineStyle($options->css(), ['name' => self::ASSETS . '.look'], [], [self::ASSETS . '.gallery']);

        if (!$options->on('lightbox')) {
            return;
        }

        $assets->useScript(self::ASSETS . '.lightbox');
        $document->addScriptOptions(self::ASSETS, [
            'counter'  => $options->on('counter'),
            'title'    => $options->on('lightbox_title', false),
            'previous' => Text::_('PLG_CONTENT_QRZLITEGALLERY_PREVIOUS'),
            'next'     => Text::_('PLG_CONTENT_QRZLITEGALLERY_NEXT'),
            'close'    => Text::_('PLG_CONTENT_QRZLITEGALLERY_CLOSE'),
            'photo'    => Text::_('PLG_CONTENT_QRZLITEGALLERY_VIEWER'),
        ]);
    }
}
