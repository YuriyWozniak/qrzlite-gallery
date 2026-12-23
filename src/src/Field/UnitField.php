<?php

/**
 * @package     QrzLite Gallery
 * @copyright   (C) 2026 Yuriy Wozniak
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace QrzLite\Plugin\Content\Gallery\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\NumberField;

/**
 * A number with its unit and its range behind it: <field type="unit" unit="px" min="0" max="200" />.
 */
final class UnitField extends NumberField
{
    protected $type = 'Unit';

    protected function getInput(): string
    {
        $unit = htmlspecialchars((string) $this->element['unit'], ENT_QUOTES, 'UTF-8');

        return '<div class="qg-unit"><div class="input-group">' . parent::getInput() . '<span class="input-group-text">' . $unit . '</span></div>'
            . '<small class="form-text">' . (int) $this->min . '&ndash;' . (int) $this->max . '</small></div>';
    }
}
