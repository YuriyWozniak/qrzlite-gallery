# QrzLite Gallery

A Joomla 5 and 6 content plugin that shows folders of photos as galleries, with a lightbox. It understands the tags of
YOOgallery and SIGE and uses the thumbnails they left, so the articles of an old site need no change.

- **From folders.** Put photos in a folder below `images/` and name it in a tag. No albums to manage, no database.
- **Thumbnails** are made on the first view, next to the photos, and again when a photo is replaced.
- **Lightbox** without jQuery: arrow keys, swipe, Esc, photo counter, titles. Without JavaScript the links open the
  photos.
- **Settings** for sizes, look, titles and the lightbox, in English and Ukrainian.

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

## Tags

| Tag | Shows |
|---|---|
| `{yoogallery src=[/images/trip]}` | all photos of the folder; the path starts at the site root |
| `{yoogallery src=[/images/trip] width=[140]}` | the same with thumbnails 140 px wide; `height=[…]` works too |
| `{gallery}trip{/gallery}` | all photos of a folder below the **Base Folder** (`images` by default) |
| `{galleryrandom src=[/images/trip] width=[140]}` | one random photo; `{kfrandom …}` is the same tag |

Photos are sorted by file name. JPEG, PNG, GIF, WebP and AVIF files are shown; subfolders are not. Only folders inside
`images/` work; a tag with any other folder, or with an empty one, shows nothing.

Tags work in articles and wherever Joomla prepares content, such as *Custom* modules with **Prepare Content** on.
On a cached page the random photo changes when the cache is renewed. Each tag can be turned off, for example when
another extension uses `{gallery}`.

The tags are left out of the Smart Search index. Joomla's own category feeds do not run content plugins, so a tag in
an intro text shows there as it is.

### Single photos

With **Enlarge Single Photos** on, images with a CSS class of your choice (`smartresize` by default) open full size in
the lightbox. For an image from a `thumbs` folder, that is the photo next to the folder:
`images/trip/thumbs/thumb_a.jpg` opens `images/trip/a.jpg`. Images that already are links stay as they are.

## Thumbnails

A thumbnail is `<folder>/thumbs/thumb_<photo>` (as YOOgallery named them) or `<folder>/thumbs/<photo>` (as SIGE did);
choose in **File Names**. An existing file of the right size is used as it is.

When that file has another size, because a tag asks for one or the setting changed, the thumbnail goes to a folder of
its own: `thumbs/w140/` (width), `thumbs/h200/` (height) or `thumbs/l200/` (longest side). So the plugin never
replaces a thumbnail with one of another size. The `thumbs` folders can be deleted at any time and need no backup.

A photo smaller than the thumbnail is not enlarged. A photo too large for PHP's `memory_limit` gets no thumbnail and is
shown itself, smaller.

## Look

The settings cover spacing, border, colours, corners and shadow. For more, style `.qg-gallery` in your template, or give
the galleries a class of your own in **CSS Class**.

## Development

```sh
composer install
composer joomla      # fetch the Joomla libraries the tests load (.cache/joomla)
composer lint        # PHP syntax, code style, PHPStan against Joomla 5.4 and 6.2
composer test        # unit tests
composer build       # dist/plg_content_qrzlitegallery-<version>.zip
```

`JOOMLA_VERSION=6.2.1 composer test` picks the Joomla version. `tests/Integration/smoke.sh` installs the plugin in a real
Joomla site and checks its pages; the CI runs it against Joomla 5.4 and 6.2.

### Releases

1. Raise the version in `src/qrzlitegallery.xml` and `src/media/joomla.asset.json`, and add it to `CHANGELOG.md`.
2. Tag `main` as `vX.Y.Z` and push the tag: the CI builds the zip and publishes the release.
3. Download the release's zip, run `php build/updates.php plg_content_qrzlitegallery-X.Y.Z.zip` and commit
   `updates.xml`. Sites see the new version from then on.

## License

GNU General Public License version 2 or later; see [LICENSE](LICENSE).
