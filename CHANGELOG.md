# Changelog

## 1.3.0 - 2026-12

- Photos in the text: `{qrzlitegallery}...{/qrzlitegallery}` around a piece of an article makes thumbnails of the images
  in it, each in its place. They open as one series; an image with the class `caption` shows its title below it. Where
  articles are listed, they are cut to one size (new settings) and lead to the article.

## 1.2.0 - 2026-12

- One tag of its own: `{qrzlitegallery folder="images/trip"}`, with `width`, `height` and `random="1"`. The tags of other
  extensions (`{yoogallery}`, `{gallery}`, `{galleryrandom}`, `{kfrandom}`) are no longer read: change them in the articles
  when you update, see *Moving from another gallery extension* in the user guide.
- The settings that turned these tags on and off, and the base folder of `{gallery}`, are gone.

## 1.1.0 - 2026-12

- The settings screen has a live preview of the look, the tags with examples, compact number fields with their units and
  ranges, headings, and a tab of its own for single photos.
- A base folder that does not exist and numbers out of their range are refused when saving.
- A large new gallery no longer runs into PHP's time limit: one page view makes thumbnails for ten seconds at most, the
  next views make the rest, and unfinished pages stay out of caches.
- Turned photos need half the memory, and mirrored ones (EXIF orientations 2, 4, 5 and 7) are shown the right way round.
- Browser tests of the settings screen and the lightbox, a user guide in English and Ukrainian, and documentation for
  developers.

## 1.0.0 - 2026-12

First version.

- Galleries from folders with the tags `{yoogallery src=[...] width=[...] height=[...]}` and
  `{gallery}folder{/gallery}`, a random photo with `{galleryrandom}` or `{kfrandom}`. Each tag can be turned off.
- Thumbnails next to the photos, under the names YOOgallery or SIGE used; existing ones are used again, and another
  size never replaces them. Photos turned by EXIF get upright thumbnails.
- Lightbox without jQuery: arrow keys, swipe, photo counter, titles.
- Single photos with a chosen CSS class open full size.
- Settings for thumbnail size and quality, spacing, border, colours, corners, shadow, titles and the lightbox.
- English and Ukrainian.
- Joomla update server.
