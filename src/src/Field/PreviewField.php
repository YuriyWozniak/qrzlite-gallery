<?php

/**
 * @package     QrzLite Gallery
 * @copyright   (C) 2026 Yuriy Wozniak
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace QrzLite\Plugin\Content\Gallery\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use QrzLite\Plugin\Content\Gallery\Gallery\Options;

/**
 * A small gallery that shows the look while it is set up. It has the markup and the style sheet of a real gallery;
 * js/settings.js puts the values of the other fields on it.
 */
final class PreviewField extends FormField
{
    private const ASSETS = 'plg_content_qrzlitegallery';

    /** Drawings in place of photos: width, height, sky, ground. */
    private const PHOTOS = [
        [120, 80, '#9cc4e4', '#5b8c5a'],
        [60, 80, '#f3c98b', '#8a5a44'],
        [120, 80, '#c3b1e1', '#3f5e78'],
        [106, 80, '#a8d5ba', '#46685b'],
    ];

    protected $type = 'Preview';

    protected $hiddenLabel = true;

    protected function getInput(): string
    {
        $app = Factory::getApplication();

        if (!$app instanceof CMSWebApplicationInterface) {
            return '';
        }

        $assets = $app->getDocument()->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile(self::ASSETS);
        $assets->useStyle(self::ASSETS . '.gallery')
            ->useStyle(self::ASSETS . '.settings')
            ->useScript(self::ASSETS . '.settings');

        $options = new Options(new Registry($this->form->getValue('params')));
        $items   = '';

        foreach (self::PHOTOS as [$width, $height, $sky, $ground]) {
            $items .= '<li><a><img src="' . self::drawing($width, $height, $sky, $ground) . '" alt="" width="' . $width . '" height="' . $height . '"></a></li>';
        }

        return '<div class="qg-preview" id="' . $this->id . '" style="' . self::escape($options->look()) . '"'
            . ' data-shadows="' . self::escape((string) json_encode(Options::SHADOWS)) . '">'
            . '<p class="qg-preview-title">' . Text::_('PLG_CONTENT_QRZLITEGALLERY_PREVIEW') . '</p>'
            . '<div class="qg-preview-page" aria-hidden="true"><ul class="qg-gallery">' . $items . '</ul></div>'
            . '<p class="qg-preview-hint">' . Text::_('PLG_CONTENT_QRZLITEGALLERY_PREVIEW_HINT') . '</p></div>';
    }

    private static function drawing(int $width, int $height, string $sky, string $ground): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $width . ' ' . $height . '">'
            . '<rect width="100%" height="100%" fill="' . $sky . '"/>'
            . '<circle cx="' . $width * 0.75 . '" cy="22" r="9" fill="#fff" opacity=".8"/>'
            . '<path d="M0 80V58L' . $width * 0.35 . ' 34 ' . $width * 0.6 . ' 56 ' . $width * 0.8 . ' 44 ' . $width . ' 60V80Z" fill="' . $ground . '"/></svg>';

        return 'data:image/svg+xml,' . rawurlencode($svg);
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
