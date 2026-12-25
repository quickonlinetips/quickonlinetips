#!/usr/bin/env bash
# Sends one plugin's readme.txt, page images (banner, icon, screenshots) and
# Live Preview file to WordPress.org without a new version. Never deletes an image there.
# Run by .github/workflows/update-wordpress-org-page.yml.
set -euo pipefail

DIR="$PWD/plugins/$SLUG"
README="$DIR/readme.txt"
URL="${SVN_BASE:-https://plugins.svn.wordpress.org}/$SLUG"
WORK="$(mktemp -d)"

stable() { grep -m1 -i '^Stable tag:' "$1" | cut -d: -f2 | tr -d '[:space:]'; }

svn checkout -q --depth immediates "$URL" "$WORK"
svn update -q --set-depth files "$WORK/trunk"

LIVE="$(stable "$WORK/trunk/readme.txt")"
OURS="$(stable "$README")"
echo "Live version: $LIVE   Stable tag in our readme: $OURS"
if [ -z "$OURS" ] || [ "$LIVE" != "$OURS" ]; then
  echo "::error::Our readme says $OURS but the live version is $LIVE. Nothing was sent."
  exit 1
fi

svn update -q --depth empty "$WORK/tags/$LIVE"
svn update -q "$WORK/tags/$LIVE/readme.txt"
if [ ! -f "$WORK/tags/$LIVE/readme.txt" ]; then
  echo "::error::No tags/$LIVE/readme.txt on WordPress.org. Nothing was sent."
  exit 1
fi

cp "$README" "$WORK/trunk/readme.txt"
cp "$README" "$WORK/tags/$LIVE/readme.txt"

svn update -q --set-depth files "$WORK/assets"
shopt -s nullglob
for img in "$DIR"/assets/*.png "$DIR"/screenshot-*.png; do
  to="$WORK/assets/$(basename "$img")"
  cmp -s "$img" "$to" && continue
  cp "$img" "$to"
  svn add -q --force "$to"
  svn propset -q svn:mime-type image/png "$to"
done

# The Live Preview button's file (assets/blueprints/blueprint.json), if there is one.
BLUEPRINT="$DIR/assets/blueprints/blueprint.json"
if [ -f "$BLUEPRINT" ]; then
  python3 -m json.tool "$BLUEPRINT" > /dev/null
  svn update -q --set-depth infinity "$WORK/assets/blueprints"
  mkdir -p "$WORK/assets/blueprints"
  to="$WORK/assets/blueprints/blueprint.json"
  if ! cmp -s "$BLUEPRINT" "$to"; then
    cp "$BLUEPRINT" "$to"
    svn add -q --force "$WORK/assets/blueprints"
  fi
fi

cd "$WORK"
echo "Files to send:"
svn status -q
svn diff trunk
if [ -z "$(svn status -q)" ]; then
  echo "The page is already up to date."
  exit 0
fi
if [ "$DRY_RUN" = "true" ]; then
  echo "Test only: nothing was sent."
  exit 0
fi
printf '%s' "$SVN_PASSWORD" | svn commit -m "Update the plugin page for $SLUG $LIVE" \
  --username "$SVN_USERNAME" --password-from-stdin --no-auth-cache --non-interactive
echo "Sent. The page updates within a few minutes."
