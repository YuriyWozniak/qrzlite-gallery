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
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Event\SubscriberInterface;
use QrzLite\Plugin\Content\Gallery\Gallery\Options;
use QrzLite\Plugin\Content\Gallery\Gallery\Renderer;

/**
 * Photo galleries from folders, named in a tag:
 *
 *   {qrzlitegallery folder="images/trip"}               all photos of a folder
 *   {qrzlitegallery folder="images/trip" width="140"}   the same with another thumbnail size (or height="...")
 *   {qrzlitegallery folder="images/trip" random="1"}    one random photo
 *
 * photos that stay where they are in the text:
 *
 *   {qrzlitegallery}<p>Words <img src="images/trip/a.jpg"> words</p>{/qrzlitegallery}
 *
 * and single photos with a CSS class that open full size.
 */
final class Gallery extends CMSPlugin implements SubscriberInterface, CacheControllerFactoryAwareInterface
{
    use CacheControllerFactoryAwareTrait;

    private const ASSETS = 'plg_content_qrzlitegallery';

    private const TAG = 'qrzlitegallery';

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
            $item->text = $this->withoutTags($item->text);

            return;
        }

        $app = $this->getApplication();

        if (!$app instanceof CMSWebApplicationInterface || !$app->isClient('site')) {
            return;
        }

        $document = $app->getDocument();

        // Feeds and other formats have no styles and no lightbox
        if (!$document instanceof HtmlDocument) {
            $item->text = $this->withoutTags($item->text);

            return;
        }

        $renderer = $this->renderer ??= new Renderer($options, JPATH_ROOT, rtrim(Uri::root(true), '/'));
        $before   = $item->text;
        $text     = $before;

        if (str_contains($text, '{/' . self::TAG . '}')) {
            $this->loadLanguage();
            $article = $this->listedArticle($event->getContext(), $item);
            $series  = $renderer->series();
            $text    = $this->replacePairs(
                $text,
                static fn (array $tag, string $html): string => $renderer->photosInText($html, $tag, $series, $article)
            );
        }

        $text = $this->replaceTags(
            $text,
            function (array $tag) use ($renderer): string {
                $this->loadLanguage();
                $folder = $tag['folder'] ?? '';

                return (int) ($tag['random'] ?? 0) === 1 ? $renderer->random($folder, $tag) : $renderer->gallery($folder, $tag);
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
     * The address of an article that is shown in a list of articles, or null on the article's own page.
     */
    private function listedArticle(string $context, object $item): ?string
    {
        if (!\in_array($context, ['com_content.category', 'com_content.featured'], true) || empty($item->slug) || empty($item->catid)) {
            return null;
        }

        // @phpstan-ignore argument.type (Joomla itself passes "id:alias" here, which saves the router a query)
        return Route::link('site', RouteHelper::getArticleRoute((string) $item->slug, (int) $item->catid, (string) ($item->language ?? '')), false);
    }

    private function withoutTags(string $text): string
    {
        $text = $this->replacePairs($text, static fn (array $tag, string $html): string => $html);

        return $this->replaceTags($text, static fn (): string => '');
    }

    /**
     * Replaces {qrzlitegallery}...{/qrzlitegallery}. Either tag alone in a paragraph takes the paragraph with it.
     *
     * @param  callable(array<string, string>, string): string  $replace  Gets what the first tag says and the HTML between
     */
    private function replacePairs(string $text, callable $replace): string
    {
        $space = '(?:\s|&nbsp;)*';
        $close = '\{/' . self::TAG . '\}';
        $text  = preg_replace_callback(
            '#(?<open><p\b[^>]*>' . $space . ')?\{' . self::TAG . '\b(?<attributes>[^}]*)\}(?(open)' . $space . '</p>)'
            . '(?<html>(?:(?!\{' . self::TAG . '\b|(?:<p\b[^>]*>' . $space . ')?' . $close . ').)*+)'
            . '(?<last><p\b[^>]*>' . $space . ')?' . $close . '(?(last)' . $space . '</p>)#s',
            static function (array $match) use ($replace): string {
                $tag = self::attributes($match['attributes']);

                // A gallery of a folder with an end tag too many
                return isset($tag['folder']) ? '{' . self::TAG . $match['attributes'] . '}' . $match['html'] : $replace($tag, $match['html']);
            },
            $text
        ) ?? $text;

        return str_replace('{/' . self::TAG . '}', '', $text);
    }

    /**
     * A tag alone in a paragraph takes the paragraph with it: a list cannot be inside one.
     *
     * @param  callable(array<string, string>): string  $replace  Gets what the tag says: folder, width, height, random
     */
    private function replaceTags(string $text, callable $replace): string
    {
        return preg_replace_callback(
            '#(?<open><p\b[^>]*>(?:\s|&nbsp;)*)?\{' . self::TAG . '\b(?<attributes>[^}]*)\}(?(open)(?:\s|&nbsp;)*</p>)#',
            static fn (array $match): string => $replace(self::attributes($match['attributes'])),
            $text
        ) ?? $text;
    }

    /**
     * folder="..." width="..." height="..." random="..."
     *
     * @return array<string, string>
     */
    private static function attributes(string $text): array
    {
        preg_match_all('#(\w+)\s*=\s*"([^"]*)"#', self::plain($text), $matches, PREG_SET_ORDER);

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
