#!/bin/bash
# Installs the plugin into a fresh Joomla site and checks the pages that Joomla makes of articles with its tags.
#
#   tests/Integration/smoke.sh /path/to/joomla dist/plg_content_qrzlitegallery-x.y.z.zip
#
# The site's database is the MariaDB of the CI job (root/root, database joomla, prefix jt_).
set -euo pipefail
site=$(realpath "$1"); zip=$(realpath "$2")
here=$(cd "$(dirname "$0")" && pwd)
work=$(mktemp -d)
port=8099
joomla() { php "$site/cli/joomla.php" "$@"; }
db() { mysql -h127.0.0.1 -uroot -proot joomla -N -e "$1"; }
fail() { echo "FAIL: $*" >&2; exit 1; }
# has|hasnot <name> <text>: looks for the text in the last page
has() { grep -qF -- "$2" "$work/page.html" || { cat "$work/page.html"; fail "$1: no $2"; }; echo "ok: $1"; }
hasnot() { if grep -qF -- "$2" "$work/page.html"; then fail "$1: found $2"; fi; echo "ok: $1"; }
get() { curl -sSf -o "$work/page.html" "http://127.0.0.1:$port/$1" || fail "GET $1"; }
params() { php "$here/params.php" "$site" "$1" > /dev/null; }
serve() { php "$@" -S "127.0.0.1:$port" -t "$site" >> "$work/server.log" 2>&1 & server=$!
  for _ in $(seq 30); do curl -s -o /dev/null "http://127.0.0.1:$port/" && break; sleep 0.5; done; }

joomla extension:install --path="$zip" -n | tail -1
joomla extension:list --type=plugin -n | grep -q qrzlitegallery || fail "plugin not installed"
for file in joomla.asset.json css/gallery.css js/lightbox.js; do
  [ -f "$site/media/plg_content_qrzlitegallery/$file" ] || fail "media file $file not installed"
done
params '{}'

mkdir -p "$site/images/trip"
# shellcheck disable=SC2016
php -r 'foreach (["old_church", "river"] as $n) { imagejpeg(imagecreatetruecolor(800, 600), "$argv[1]/$n.jpg"); }' "$site/images/trip"
article=$(php "$here/article.php" "$site" "Trip" '<p>Words</p><p>{qrzlitegallery folder="images/trip" width="200"}</p><p>{qrzlitegallery folder="images/trip"}</p><p><img class="smartresize" src="images/trip/river.jpg" alt="River" width="300"></p>')

serve
trap 'kill $server' EXIT

# Without index.php: the server of PHP reports a wrong base path with it
page="?option=com_content&view=article&id=$article&catid=2"
get "$page"
has "the thumbnail" 'src="/images/trip/thumbs/thumb_old_church.jpg" alt="Old Church" width="200" height="150"'
has "the photo" 'href="/images/trip/old_church.jpg" title="Old Church" data-qg-group="'
has "the style sheet" 'media/plg_content_qrzlitegallery/css/gallery.css'
has "the look" '--qg-gap:14px 18px;'
has "the script" 'media/plg_content_qrzlitegallery/js/lightbox.js'
has "the translated labels" '"next":"Next photo"'
hasnot "no tag is left" '{qrzlitegallery'
hasnot "no gallery inside a paragraph" '<p><ul'
hasnot "single photos stay by default" 'qg-zoom'
[ "$(find "$site/images/trip/thumbs" -type f | wc -l)" = 2 ] || fail "two thumbnails expected"

params '{"zoom":"1","size_by":"longest","size":"120","lightbox_title":"1"}'
get "$page"
has "a single photo opens" '<a href="/images/trip/river.jpg" class="qg-zoom" title="River"'
has "the size of the settings" 'src="/images/trip/thumbs/l120/thumb_river.jpg" alt="River" width="120" height="90"'
has "the size of the tag" 'src="/images/trip/thumbs/thumb_river.jpg" alt="River" width="200" height="150"'

params '{}'
text=$(php "$here/article.php" "$site" "In text" '<p>{qrzlitegallery}A <img class="caption" src="images/trip/river.jpg" title="The river" /> B{/qrzlitegallery}</p><hr id="system-readmore" /><p>{qrzlitegallery}</p><p><img src="images/trip/old_church.jpg" alt="Church" /></p><p>{/qrzlitegallery}</p>')
get "?option=com_content&view=article&id=$text&catid=2"
has "a photo in the text" 'A <span class="qg-photo" style="--qg-width:200px;"><a href="/images/trip/river.jpg" class="qg-zoom" title="The river"'
has "its caption" '<span class="qg-photo-caption">The river</span></span> B</p>'
has "a photo after Read More" '<p><span class="qg-photo" style="--qg-width:200px;"><a href="/images/trip/old_church.jpg"'
hasnot "no end tag is left" 'qrzlitegallery}'
get "?option=com_content&view=category&layout=blog&id=2"
has "cut in a list" 'src="/images/trip/thumbs/c160x100/thumb_river.jpg" alt="The river" width="160" height="100"'
grep -qE '<a href="[^"]*in-text[^"]*"><img src="/images/trip/thumbs/c160x100/' "$work/page.html" || { grep -n c160x100 "$work/page.html"; fail "the photo in a list does not lead to the article"; }

params '{"lightbox":"0"}'
get "$page"
hasnot "no script without the lightbox" 'lightbox.js'

joomla finder:index -n > "$work/finder.txt" 2>&1 || { cat "$work/finder.txt"; fail "finder:index"; }
[ "$(db "SELECT COUNT(*) FROM jt_finder_terms WHERE term = 'words'")" -ge 1 ] || fail "the article is not in the search index"
[ "$(db "SELECT COUNT(*) FROM jt_finder_terms WHERE term LIKE '%qrzlitegallery%'")" = 0 ] || fail "the tag is in the search index"
echo "ok: the search index has the text and no tag"

# A gallery with more new photos than one view has time for, with Joomla's page cache and view cache on
params '{}'
mkdir -p "$site/images/large"
# shellcheck disable=SC2016
php -d memory_limit=512M -r '$i = imagecreatetruecolor(5000, 4000); imagejpeg($i, "$argv[1]/01.jpg"); for ($n = 2; $n <= 12; $n++) { copy("$argv[1]/01.jpg", sprintf("%s/%02d.jpg", $argv[1], $n)); }' "$site/images/large"
large=$(php "$here/article.php" "$site" "Large" '<p>{qrzlitegallery folder="images/large"}</p>')
joomla config:set caching=1 -n > /dev/null
db "UPDATE jt_extensions SET enabled = 1 WHERE type = 'plugin' AND folder = 'system' AND element = 'cache'"
kill "$server"; wait "$server" 2> /dev/null || true
serve -d max_execution_time=1 -d memory_limit=256M
page="?option=com_content&view=article&id=$large&catid=2"
get "$page"
has "the first photo has its thumbnail" 'src="/images/large/thumbs/thumb_01.jpg"'
has "the last photo is shown itself" 'src="/images/large/12.jpg" alt="12" width="200" height="160"'
views=1
until ! grep -qF 'src="/images/large/12.jpg"' "$work/page.html"; do
  [ "$views" -lt 13 ] || fail "the thumbnails do not get finished: an unfinished page stays in a cache"
  views=$((views + 1))
  curl -sSf -D "$work/headers.txt" -o "$work/page.html" "http://127.0.0.1:$port/$page"
  if grep -qF 'src="/images/large/12.jpg"' "$work/page.html"; then
    grep -qi '^x-accel-expires: 0' "$work/headers.txt" || fail "nginx may cache an unfinished page"
  fi
done
echo "ok: all thumbnails after $views views"
if grep -qi '^x-accel-expires' "$work/headers.txt"; then fail "a finished page must stay cacheable"; fi
get "$page"
has "the finished page" 'src="/images/large/thumbs/thumb_12.jpg"'
[ -n "$(find "$site"/cache/page "$site"/administrator/cache/page -name '*.php' 2> /dev/null)" ] || fail "the finished page is not in the page cache"
echo "ok: the finished page is cached"
joomla config:set caching=0 -n > /dev/null
db "UPDATE jt_extensions SET enabled = 0 WHERE type = 'plugin' AND folder = 'system' AND element = 'cache'"

# The settings stay when a new version is installed over this one, and removing the plugin leaves the photos
params '{"size":"150"}'
joomla extension:install --path="$zip" -n > /dev/null
[ "$(db "SELECT params FROM jt_extensions WHERE element = 'qrzlitegallery'")" = '{"size":"150"}' ] || fail "an update changed the settings"
echo "ok: an update keeps the settings"
id=$(db "SELECT extension_id FROM jt_extensions WHERE element = 'qrzlitegallery'")
joomla extension:remove "$id" -n > /dev/null
for folder in plugins/content/qrzlitegallery media/plg_content_qrzlitegallery; do
  [ ! -e "$site/$folder" ] || fail "$folder is left after removing"
done
[ -f "$site/images/trip/thumbs/thumb_river.jpg" ] || fail "removing the plugin removed thumbnails"
echo "ok: removing leaves no plugin files and keeps the photos"
joomla extension:install --path="$zip" -n > /dev/null
params '{}'

if grep -E 'PHP (Warning|Deprecated|Notice|Fatal)' "$work/server.log" | grep -i qrzlite; then fail "PHP messages"; fi
echo "All checks passed"
