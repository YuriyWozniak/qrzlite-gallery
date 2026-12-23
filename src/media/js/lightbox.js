/**
 * QrzLite Gallery: the lightbox.
 *
 * Opens the links with data-qg-group; links with the same group are one series. Arrow keys, swipe or a click on the
 * photo for the next one; Esc or a click beside the photo closes it. Without JavaScript the links open the photos.
 *
 * (C) 2026 Yuriy Wozniak. License GNU General Public License version 2 or later; see LICENSE
 */
(() => {
  'use strict';

  const KEY = 'plg_content_qrzlitegallery';

  /** The options that the plugin puts on the page (read here, so Joomla's core.js is not needed). */
  const readOptions = () => {
    const found = {
      counter: true, title: false, previous: 'Previous photo', next: 'Next photo', close: 'Close', photo: 'Photo',
    };
    document.querySelectorAll('script.joomla-script-options').forEach((element) => {
      try {
        Object.assign(found, JSON.parse(element.textContent)[KEY]);
      } catch (e) {
        // Another extension's broken options
      }
    });
    return found;
  };

  let options;
  let dialog;
  let image;
  let caption;
  let arrows;
  let links = [];
  let index = 0;
  let overflow = '';

  const show = (i) => {
    index = (i + links.length) % links.length;
    const link = links[index];
    const several = links.length > 1;
    image.src = link.href;
    image.alt = link.querySelector('img')?.alt || '';
    caption.textContent = [
      options.counter && several ? `${index + 1} / ${links.length}` : '',
      options.title ? link.title : '',
    ].filter(Boolean).join(' — ');
    arrows.forEach((arrow) => { arrow.hidden = !several; });

    if (several) {
      new Image().src = links[(index + 1) % links.length].href;
    }
  };

  const button = (name, label, sign, action) => {
    const element = document.createElement('button');
    element.type = 'button';
    element.className = `qg-${name}`;
    element.setAttribute('aria-label', label);
    element.textContent = sign;
    element.addEventListener('click', action);
    return element;
  };

  const build = () => {
    options = readOptions();
    dialog = document.createElement('dialog');
    dialog.className = 'qg-lightbox';
    dialog.setAttribute('aria-label', options.photo);
    image = document.createElement('img');
    image.alt = '';
    caption = document.createElement('div');
    caption.className = 'qg-caption';
    caption.setAttribute('aria-live', 'polite');
    arrows = [
      button('previous', options.previous, '\u2039', () => show(index - 1)),
      button('next', options.next, '\u203a', () => show(index + 1)),
    ];
    const close = button('close', options.close, '\u00d7', () => dialog.close());
    dialog.append(close, image, ...arrows, caption);
    document.body.append(dialog);

    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) {
        dialog.close();
      } else if (event.target === image && links.length > 1) {
        show(index + 1);
      }
    });
    dialog.addEventListener('close', () => {
      image.removeAttribute('src');
      document.documentElement.style.overflow = overflow;
    });
    dialog.addEventListener('keydown', (event) => {
      if (links.length < 2 || (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight')) return;
      event.preventDefault();
      show(index + (event.key === 'ArrowLeft' ? -1 : 1));
    });

    // One finger moves to another photo; two fingers zoom the page
    let start = null;
    dialog.addEventListener('touchstart', (event) => {
      start = event.touches.length === 1 ? event.touches[0].clientX : null;
    }, { passive: true });
    dialog.addEventListener('touchend', (event) => {
      if (start === null || links.length < 2) return;
      const moved = event.changedTouches[0].clientX - start;
      start = null;
      if (Math.abs(moved) > 40) show(index + (moved < 0 ? 1 : -1));
    });
  };

  document.addEventListener('click', (event) => {
    const link = event.target.closest?.('a[data-qg-group]');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    if (!dialog) build();
    links = Array.from(document.querySelectorAll('a[data-qg-group]'))
      .filter((other) => other.dataset.qgGroup === link.dataset.qgGroup);
    overflow = document.documentElement.style.overflow;
    document.documentElement.style.overflow = 'hidden';
    show(links.indexOf(link));
    dialog.showModal();
  });
})();
