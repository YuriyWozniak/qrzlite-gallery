/**
 * QrzLite Gallery: the preview on the settings screen follows the fields.
 *
 * @copyright  (C) 2026 Yuriy Wozniak
 * @license    GNU General Public License version 2 or later; see LICENSE
 */
(() => {
  'use strict';

  const preview = document.querySelector('.qg-preview');
  if (!preview) return;

  const shadows = JSON.parse(preview.dataset.shadows);
  const field = (name) => document.getElementById(`jform_params_${name}`);

  /** The number of a field, or null while it is empty or out of its range. */
  const number = (name) => {
    const input = field(name);
    return input && input.value !== '' && input.checkValidity() ? Number(input.value) : null;
  };
  const pixels = (name) => {
    const value = number(name);
    return value === null ? null : `${value}px`;
  };
  const color = (name) => {
    const value = field(name)?.value ?? '';
    return /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(value) ? value : null;
  };

  const update = () => {
    const rows = pixels('gap_rows');
    const columns = pixels('gap_columns');
    const look = {
      gap: rows && columns ? `${rows} ${columns}` : null,
      top: pixels('space_above'),
      padding: pixels('padding'),
      border: pixels('border'),
      color: color('border_color'),
      hover: color('hover_color'),
      radius: pixels('radius'),
      shadow: shadows[field('shadow')?.value] ?? null,
    };
    Object.entries(look).forEach(([name, value]) => {
      if (value !== null) preview.style.setProperty(`--qg-${name}`, value);
    });
  };

  document.addEventListener('input', update);
  document.addEventListener('change', update);
  // The colour picker of Joomla reports its changes to jQuery only
  window.jQuery?.(document).on('change', '.minicolors', update);
  update();
})();
