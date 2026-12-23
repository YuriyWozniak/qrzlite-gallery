# QrzLite Gallery

A Joomla 5 and 6 content plugin that shows folders of photos as galleries, with a lightbox:

```
{qrzlitegallery folder="images/trip"}
```

- **From folders.** Put photos in a folder below `images/` and name it in the tag. No albums to manage, no database.
- **In the text.** Put `{qrzlitegallery}` and `{/qrzlitegallery}` around images in an article, and they become
  thumbnails in their places, with captions.
- **Thumbnails** are made on the first views, next to the photos, and again when a photo is replaced.
- **Lightbox** without jQuery: arrow keys, swipe, Esc, photo counter, titles. Without JavaScript the links open the
  photos.
- **Settings** for sizes, look, titles and the lightbox, with a live preview, in English and Ukrainian.

![The settings of the look, with the preview beside them](docs/images/settings-look.png)

## Requirements

- Joomla 5.x or 6.x, PHP 8.1 or later (Joomla 6: PHP 8.3).
- The PHP extension `gd` for new thumbnails; `exif`, so photos from phones are not turned sideways.
- PHP must be able to write to the `thumbs` folders (or to the photo folders, to create them). Without `gd` or that
  right the gallery still works, with the photos themselves shown smaller.

## Installation

1. Download `plg_content_qrzlitegallery-<version>.zip` from the
   [releases](https://github.com/YuriyWozniak/qrzlite-gallery/releases) and install it in *System → Install →
   Extensions*, or with `php cli/joomla.php extension:install --path=<zip>`.
2. Enable *Content - QrzLite Gallery* in *System → Plugins*.

Updates show in *System → Update → Extensions* and in `update:extensions:check`, like any other extension.

## Quick start

1. Upload photos to a folder, for example `images/trip`, in *Content → Media*.
2. Write `{qrzlitegallery folder="images/trip"}` on a line of its own in an article.
3. Open the article on the site. The first view takes longer, because the thumbnails are made then.

## Documentation

- [User guide](docs/user-guide.md): the tag, every setting, thumbnails, styles, caches, solving problems.
- [Посібник українською](docs/user-guide.uk.md)
- [Development](docs/development.md): architecture, performance, tests, releases.
- [Contributing](CONTRIBUTING.md), [security policy](SECURITY.md), [changelog](CHANGELOG.md).

## License

GNU General Public License version 2 or later; see [LICENSE](LICENSE).
