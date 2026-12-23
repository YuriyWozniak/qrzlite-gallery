# Development

## Commands

```sh
composer install
composer joomla      # fetch the Joomla libraries the tests load (.cache/joomla)
composer lint        # PHP syntax, code style, PHPStan against Joomla
composer test        # unit tests
npm run lint:css     # the style sheets (needs npm install)
composer coverage    # unit tests with a coverage report
composer benchmark   # the time that thumbnails take
composer build       # dist/plg_content_qrzlitegallery-<version>.zip
```

`JOOMLA_VERSION=5.4.11 composer test` picks the Joomla version.

## Architecture

Joomla calls the plugin for every text that it prepares. The plugin replaces its tag in it with HTML and adds the style
sheet and the script to the page, if there was one. There are no tables and no routes; the file system is the only
storage.

| Class | Does | Knows Joomla |
|---|---|---|
| `Extension\Gallery` | listens to Joomla's events, finds the tag, adds the assets, keeps unfinished pages out of caches | yes |
| `Gallery\Options` | the settings, checked: a wrong value counts as the default | only `Registry` |
| `Gallery\Renderer` | the HTML of galleries, random photos, photos in a text and single photos | only `Text` |
| `Gallery\Folder` | a folder inside `images/` and its photos; refuses every other path | no |
| `Gallery\Size` | a thumbnail size, and whether a file has it | no |
| `Gallery\Thumbnails` | finds and makes thumbnails | no |
| `Field\UnitField`, `Field\PreviewField` | the settings screen | yes |

`js/lightbox.js` and `js/settings.js` are plain scripts without a build step or a library.

Decisions worth knowing before a change:

- **One tag, and only its own.** Tags of other extensions are left alone, so the plugin can be next to them.
- **A content plugin, not a system plugin.** It is loaded only where content is prepared.
- **Settings reach the CSS as custom properties** (`--qg-…`), written by `Options::look()`. The settings screen uses the
  same function and the same style sheet for its preview, so the two cannot differ.
- **Defaults are in two places**, the form (`qrzlitegallery.xml`) and `Options`: the form's are not in the database before
  the first save. `PackageTest` compares them, and the limits of the numbers.
- **A thumbnail is written to a temporary name and renamed**, so a request never reads half a file.
- **A path from a tag goes through `Folder::clean()`**: inside `images/`, no `..`, nothing hidden.
- **Turned photos are scaled first and turned afterwards**: turning the photo itself needs twice the memory.

## Performance

`composer benchmark` makes a folder of 12-megapixel photos in the temporary folder and measures it. On one core of a
cloud server (PHP 8.3, local disk):

| Work | Time |
|---|---|
| Make one thumbnail of a 12-megapixel photo | about 135 ms |
| A gallery of 500 photos with thumbnails | about 11 ms |

So a finished gallery needs no cache of its own. The first view of a large new one does need a limit, or PHP stops the
page: `Thumbnails` makes files for ten seconds at most, or half of `max_execution_time`. While thumbnails are missing,
`Extension\Gallery` keeps the page out of Joomla's page cache (`onPageCacheIsExcluded`), cleans the cached view or
module, and sends `X-Accel-Expires: 0` for nginx. Otherwise a cache could serve the full-size photos for weeks.

In the browser the thumbnails have their width and height (nothing jumps) and load lazily; the lightbox loads a photo
when it is opened, and the next one after it.

## Tests

| Tests | Where | What they cover |
|---|---|---|
| Unit | `tests/Unit` | the tag, paths that must be refused, sizes, all eight EXIF orientations, the time limit, settings, languages, manifest. At least 95% of the statements |
| Installation | `tests/Integration/smoke.sh` | a fresh Joomla: install, pages, search index, page cache with an unfinished gallery, update, removal |
| Browser | `tests/Browser` | lightbox by mouse, keyboard and touch, without JavaScript, accessibility (axe); the settings screen, its preview, saving and refused values |

The CI runs the unit tests on PHP 8.1 to 8.5, and all others on Joomla 5.4 and 6.2.

To run the last two on your computer you need MariaDB with the user `root`, password `root`, and an empty database
`joomla`. **They change the site: use a new one.**

```sh
composer build
php site/installation/joomla.php install -n --site-name=Test --admin-user=Admin --admin-username=admin \
  --admin-password=AdminPass1234 --admin-email=admin@example.com --db-type=mysqli --db-host=127.0.0.1 \
  --db-user=root --db-pass=root --db-name=joomla --db-prefix=jt_ --db-encryption=0
bash tests/Integration/smoke.sh site dist/plg_content_qrzlitegallery-<version>.zip

npm ci
npx playwright install chromium
JOOMLA_SITE=$PWD/site npm run test:browser
```

## Languages

Copy `src/language/en-GB` to the new language, translate both files, and add the language to `LANGUAGES` in
`tests/Unit/PackageTest.php`. The test then finds missing strings.

## Releases

1. Raise the version in `src/qrzlitegallery.xml` and `src/media/joomla.asset.json` (browsers keep the old style sheet
   and script otherwise), and add it to `CHANGELOG.md`.
2. Tag `main` as `vX.Y.Z` and push the tag: the CI builds the zip and publishes the release.
3. Download the release's zip, run `php build/updates.php plg_content_qrzlitegallery-X.Y.Z.zip` and commit
   `updates.xml`. Sites see the new version from then on.
