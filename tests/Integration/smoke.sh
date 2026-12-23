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
params() {
  db "UPDATE jt_extensions SET enabled = 1, params = '$1'
      WHERE type = 'plugin' AND folder = 'content' AND element = 'qrzlitegallery'"
}

joomla extension:install --path="$zip" -n | tail -1
joomla extension:list --type=plugin -n | grep -q qrzlitegallery || fail "plugin not installed"
for file in joomla.asset.json css/gallery.css js/lightbox.js; do
  [ -f "$site/media/plg_content_qrzlitegallery/$file" ] || fail "media file $file not installed"
done
params '{}'

mkdir -p "$site/images/trip"
# shellcheck disable=SC2016
php -r 'foreach (["old_church", "river"] as $n) { imagejpeg(imagecreatetruecolor(800, 600), "$argv[1]/$n.jpg"); }' "$site/images/trip"
article=$(php "$here/article.php" "$site" "Trip" '<p>Words</p><p>{yoogallery src=[/images/trip] width=[200]}</p><p>{gallery}trip{/gallery}</p><p><img class="smartresize" src="images/trip/river.jpg" alt="River" width="300"></p>')

php -S "127.0.0.1:$port" -t "$site" > "$work/server.log" 2>&1 &
server=$!
trap 'kill $server' EXIT
for _ in $(seq 30); do curl -s -o /dev/null "http://127.0.0.1:$port/" && break; sleep 0.5; done

# Without index.php: the server of PHP reports a wrong base path with it
page="?option=com_content&view=article&id=$article&catid=2"
get "$page"
has "the thumbnail" 'src="/images/trip/thumbs/thumb_old_church.jpg" alt="Old Church" width="200" height="150"'
has "the photo" 'href="/images/trip/old_church.jpg" title="Old Church" data-qg-group="'
has "the style sheet" 'media/plg_content_qrzlitegallery/css/gallery.css'
has "the look" '--qg-gap:14px 18px;'
has "the script" 'media/plg_content_qrzlitegallery/js/lightbox.js'
has "the translated labels" '"next":"Next photo"'
hasnot "no tag is left" '{yoogallery'
hasnot "no gallery inside a paragraph" '<p><ul'
hasnot "single photos stay by default" 'qg-zoom'
[ "$(find "$site/images/trip/thumbs" -type f | wc -l)" = 2 ] || fail "two thumbnails expected"

params '{"zoom":"1","size_by":"longest","size":"120","lightbox_title":"1"}'
get "$page"
has "a single photo opens" '<a href="/images/trip/river.jpg" class="qg-zoom" title="River"'
has "the size of the settings" 'src="/images/trip/thumbs/l120/thumb_river.jpg" alt="River" width="120" height="90"'
has "the size of the tag" 'src="/images/trip/thumbs/thumb_river.jpg" alt="River" width="200" height="150"'

params '{"lightbox":"0"}'
get "$page"
hasnot "no script without the lightbox" 'lightbox.js'

joomla finder:index -n > "$work/finder.txt" 2>&1 || { cat "$work/finder.txt"; fail "finder:index"; }
[ "$(db "SELECT COUNT(*) FROM jt_finder_terms WHERE term = 'words'")" -ge 1 ] || fail "the article is not in the search index"
[ "$(db "SELECT COUNT(*) FROM jt_finder_terms WHERE term LIKE '%yoogallery%'")" = 0 ] || fail "the tag is in the search index"
echo "ok: the search index has the text and no tag"

if grep -E 'PHP (Warning|Deprecated|Notice|Fatal)' "$work/server.log" | grep -i qrzlite; then fail "PHP messages"; fi
echo "All checks passed"
