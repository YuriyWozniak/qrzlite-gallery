<?php

/**
 * @package     QrzLite Gallery
 * @copyright   (C) 2026 Yuriy Wozniak
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace QrzLite\Plugin\Content\Gallery\Rule;

\defined('_JEXEC') or die;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\Registry\Registry;
use QrzLite\Plugin\Content\Gallery\Gallery\Folder;

/**
 * A folder that exists and is images/ or inside it; empty stands for images.
 */
final class ImagesFolderRule extends FormRule
{
    /**
     * @param  mixed        $value
     * @param  string|null  $group
     *
     * @phpstan-param  Registry<mixed>|null  $input
     */
    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        $folder = Folder::clean((string) $value);

        return $folder !== null && is_dir(JPATH_ROOT . '/' . $folder);
    }
}
