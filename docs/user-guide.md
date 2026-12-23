# User guide

[Українською](user-guide.uk.md)

- [The tag](#the-tag)
- [Settings](#settings)
- [Thumbnails](#thumbnails)
- [Styles of your own](#styles-of-your-own)
- [Caches](#caches)
- [Moving from another gallery extension](#moving-from-another-gallery-extension)
- [Solving problems](#solving-problems)

## The tag

```
{qrzlitegallery folder="images/trip"}
```

| Attribute | What it does |
|---|---|
| `folder="images/trip"` | The folder of the photos, from the site root. It must be `images` or inside it |
| `width="140"` | Thumbnails 140 px wide instead of the size in the settings |
| `height="100"` | Thumbnails 100 px high; with both, the height counts |
| `random="1"` | One random photo of the folder instead of all |

Write the tag on a line of its own. It works in articles and wherever Joomla prepares content, such as *Custom* modules
with **Prepare Content** on.

- Photos are sorted by file name: name them `01.jpg`, `02.jpg`, … to choose the order.
- JPEG, PNG, GIF, WebP and AVIF files are shown. Subfolders are not.
- Only folders inside `images/` work. A tag with any other folder, or with an empty one, shows nothing.
- The tag is left out of the Smart Search index. Joomla's own category feeds do not run content plugins, so a tag in
  an intro text shows there as it is.

### Photos in the text

Images that belong to a place in the text stay there. Put the tag around them, with an end tag:

```
{qrzlitegallery}
<p>The castle <img src="images/trip/castle.jpg" class="caption" title="The castle in 1930"> stands on a hill.</p>
{/qrzlitegallery}
```

In the editor you see the images themselves between the two tags. On the site each becomes a thumbnail that opens full size.

- `width` or `height` in the first tag sets the size of these thumbnails, like for a folder.
- All photos between such tags in one article are one series in the lightbox.
- An image with the CSS class `caption` shows its **title** below it.
- The thumbnail keeps the image's other CSS classes, and `float`, `margin` and `vertical-align` of its style.
- A photo that is no larger than its thumbnail is shown as it is, without a link.
- Images of other sites, and images that already are links, stay as they are.
- Where articles are listed, such as a category blog, the photos are cut to the size in the settings and lead to the
  article. An intro text and the text after *Read More* each need tags of their own.

### Single photos

With **Enlarge Single Photos** on, a click on an image with a CSS class of your choice (`smartresize` by default) opens
it full size. For an image from a `thumbs` folder, that is the photo next to the folder:
`images/trip/thumbs/thumb_a.jpg` opens `images/trip/a.jpg`. Images that already are links stay as they are.

## Settings

*System → Plugins → Content - QrzLite Gallery*. **Toggle Inline Help** in the toolbar shows an explanation below the
fields.

### Plugin

| Setting | Default | What it does |
|---|---|---|
| Random Photo Frame | Yes | Shows the random photo like an instant photo, slightly turned |

### Thumbnails

| Setting | Default | What it does |
|---|---|---|
| Size By | Width | The side that **Size** sets: width, height or the longest side. The photo keeps its proportions |
| Size | 200 px | 20 to 2000. `width` or `height` in a tag replaces it for that tag |
| Quality | 82 % | Of new JPEG, WebP and AVIF thumbnails, 30 to 100. Existing thumbnails stay as they are |
| File Names | `thumb_photo.jpg` | How thumbnails are named: `thumb_photo.jpg`, as YOOgallery did, or `photo.jpg`, as SIGE did |

### Look

The preview beside the fields changes as you type; nothing is on the site until you save.

| Setting | Default | What it does |
|---|---|---|
| Space Between Columns, Space Between Rows, Space Above | 18, 14, 15 px | 0 to 200 |
| White Edge | 1 px | White space between the photo and its border, 0 to 50 |
| Border, Border Colour, Border Colour on Hover | 1 px, `#c8c8c8`, `#5ca80a` | The border, 0 to 20 px |
| Rounded Corners | 3 px | 0 to 100 |
| Shadow | Normal | Normal, light or none |
| Photo Titles | Every word capitalised | The title made of the file name: `old_church.jpg` is "Old Church", or "Old church", or `old_church`, or no title |
| CSS Class | | Added to every gallery, for the styles of your template |

### Lightbox

| Setting | Default | What it does |
|---|---|---|
| Lightbox | Yes | Opens photos over the page. When off, a click opens the photo file |
| Photo Counter | Yes | "2 / 15" below the photo |
| Show Title | No | The photo's title below it |
| Background Darkness | 85 % | 100 hides the page behind the photo |

Visitors move with the arrow keys, the buttons, a click on the photo or a swipe, and close with Esc, the button or a
click beside the photo.

### Photos in Text

| Setting | Default | What it does |
|---|---|---|
| Width in Lists, Height in Lists | 160, 100 px | The size of [photos in the text](#photos-in-the-text) where articles are listed, 20 to 2000. What does not fit is cut off |

### Single Photos

| Setting | Default | What it does |
|---|---|---|
| Enlarge Single Photos | No | See [Single photos](#single-photos) |
| CSS Class of Single Photos | `smartresize` | The class that such images have in the editor |

## Thumbnails

A thumbnail is `<folder>/thumbs/thumb_<photo>` or `<folder>/thumbs/<photo>`, see **File Names**. An existing file of the
right size is used as it is.

When that file has another size, because a tag asks for one or the setting changed, the thumbnail goes to a folder of
its own: `thumbs/w140/` (width), `thumbs/h200/` (height), `thumbs/l200/` (longest side) or
`thumbs/c160x100/` (cut, for lists). So the plugin never replaces
a thumbnail with one of another size.

- A photo replaced by a newer file gets a new thumbnail.
- A photo smaller than the thumbnail is not enlarged.
- Photos that a phone or camera saved on their side get upright thumbnails.
- The `thumbs` folders can be deleted at any time and need no backup. The plugin never deletes a photo.

**Large new galleries.** One page view makes thumbnails for ten seconds at most (or half of PHP's `max_execution_time`,
when that is less). The other photos are shown themselves, smaller, and get their thumbnails on the next views. Open a
new gallery yourself a few times before you announce it: when every photo has its thumbnail, the page is fast.

## Styles of your own

Every gallery is `<ul class="qg-gallery">`, every random photo `<div class="qg-random">` and every photo in the text
`<span class="qg-photo">` (with `qg-small` when it is too small to enlarge). The settings are CSS custom
properties, so a template can change one of them for a part of the site:

```css
.my-template .sidebar {
    --qg-gap: 6px;
    --qg-border: 0px;
}
```

| Property | Setting |
|---|---|
| `--qg-gap` | space between rows and columns |
| `--qg-top` | space above |
| `--qg-padding`, `--qg-border`, `--qg-color`, `--qg-hover`, `--qg-radius`, `--qg-shadow` | white edge, border, its two colours, corners, shadow |
| `--qg-dark` | darkness behind the photo, 0 to 1 (only on `:root`) |

## Caches

Pages with galleries can be cached: by Joomla's page cache and view cache, and by nginx or another proxy. While a
gallery still misses thumbnails, the plugin keeps the page out of Joomla's page cache, cleans the cached view and sends
`X-Accel-Expires: 0`, so nginx does not store it either.

- After adding photos to a folder by FTP, clear the cache: Joomla does not know that the folder changed.
- On a cached page the random photo changes when the cache is renewed.

## Moving from another gallery extension

The plugin reads only its own tag, so the tags in your articles and modules have to change:

| Old tag | New tag |
|---|---|
| YOOgallery: `{yoogallery src=[/images/trip] width=[200]}` | `{qrzlitegallery folder="images/trip" width="200"}` |
| SIGE: `{gallery}trip{/gallery}` | `{qrzlitegallery folder="images/trip"}` |
| QrzLite Gallery before 1.2: `{galleryrandom src=[/images/trip]}` or `{kfrandom …}` | `{qrzlitegallery folder="images/trip" random="1"}` |

1. Back up the site. Install and enable this plugin.
2. Set **Size By**, **Size** and **File Names** as the old extension had them; its thumbnails are then used again.
3. Change the tags, then turn off the old extension.
4. Clear the caches and compare a few pages.

An older version of an article in Joomla's *Versions* still has the old tag: change it again after you restore one.

If your template has styles for the old gallery's CSS class, put that class in **CSS Class**.

## Solving problems

| What you see | Why, and what to do |
|---|---|
| The tag itself is on the page | The plugin or that tag is off, or the text comes from a place where Joomla does not prepare content (in a module: **Prepare Content**) |
| Nothing in place of the tag | The folder does not exist, has no photos or is not inside `images/`. Upper and lower case matter on most servers |
| Photos load slowly and `thumbs` stays empty | PHP may not write to the folder, or the `gd` extension is missing (*System → System Information*) |
| One photo has no thumbnail | It is too large for PHP's `memory_limit`: about 5 bytes per pixel are needed, 250 MB for 50 megapixels. Upload it smaller |
| A new photo is missing | The page comes from a cache: clear it |
| A click opens the file, no lightbox | The lightbox is off, or another script on the page has an error (see the browser's console) |
