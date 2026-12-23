# QrzLite Gallery

[![CI](https://github.com/YuriyWozniak/qrzlite-gallery/actions/workflows/ci.yml/badge.svg)](https://github.com/YuriyWozniak/qrzlite-gallery/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/YuriyWozniak/qrzlite-gallery)](https://github.com/YuriyWozniak/qrzlite-gallery/releases/latest)

A Joomla 5 and 6 content plugin that shows folders of photos as galleries, with a lightbox. One tag in an article:

```
{qrzlitegallery folder="images/trip"}
```

![A gallery of six photos in an article](docs/images/gallery.png)

- **From folders.** Put photos in a folder below `images/` and name it in the tag. No albums to manage, no database.
- **In the text.** Put `{qrzlitegallery}` and `{/qrzlitegallery}` around images in an article, and they become
  thumbnails in their places, with captions.
- **Thumbnails** are made on the first views, next to the photos, and again when a photo is replaced.
- **Lightbox** without jQuery: arrow keys, swipe, Esc, photo counter, titles. Without JavaScript the links open the
  photos.
- **Settings** for sizes, look, titles and the lightbox, with a live preview, in English and Ukrainian.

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

A click on a photo opens the lightbox:

![A photo in the lightbox, with its number and title](docs/images/lightbox.png)

## The tag

| Tag | What it shows |
|---|---|
| `{qrzlitegallery folder="images/trip"}` | All photos of the folder, sorted by file name |
| `{qrzlitegallery folder="images/trip" height="140"}` | The same with thumbnails 140 px high; `width` works the same way |
| `{qrzlitegallery folder="images/trip" random="1"}` | One random photo of the folder |
| `{qrzlitegallery}` … `{/qrzlitegallery}` | The images of the article between the two tags, as thumbnails in their places |

It works in articles and in *Custom* modules with **Prepare Content** on. The [user guide](docs/user-guide.md#the-tag)
has the details, such as captions.

## Settings

*System → Plugins → Content - QrzLite Gallery*: thumbnail size, quality and file names, the look with a preview, photo
titles, the lightbox. The defaults work without a change.

![The settings of the look, with the preview beside them](docs/images/settings-look.png)

Coming from YOOgallery or SIGE? The user guide says
[how to change the tags and keep the thumbnails](docs/user-guide.md#moving-from-another-gallery-extension).

## Documentation

- [User guide](docs/user-guide.md): the tag, every setting, thumbnails, styles, caches, solving problems.
- [Посібник українською](docs/user-guide.uk.md)
- [Development](docs/development.md): architecture, performance, tests, releases.
- [Contributing](CONTRIBUTING.md), [security policy](SECURITY.md), [changelog](CHANGELOG.md).

## License

GNU General Public License version 2 or later; see [LICENSE](LICENSE).
