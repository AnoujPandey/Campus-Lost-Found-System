#!/usr/bin/env bash
# macOS helper: run from any directory in the local repository.
set -euo pipefail
cd "$(dirname "$0")/.."
DEST="public/assets/images"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
fetch_photo() {
    local name="$1" url="$2"
    curl --fail --location --retry 2 --max-time 90 \
        --user-agent "CampusLostFoundClassroomDemo/1.0 (educational Wikimedia image reuse)" \
        "$url" -o "$TMP/source.jpg"
    sips -s format jpeg -Z 900 "$TMP/source.jpg" --out "$TMP/$name" >/dev/null
    if [ "$(file -b --mime-type "$TMP/$name")" != "image/jpeg" ]; then
        echo "Not a valid JPEG: $name" >&2
        exit 1
    fi
    echo "Verified $name"
}
fetch_photo demo-overdue-umbrella.jpeg 'https://upload.wikimedia.org/wikipedia/commons/2/22/Folding_umbrella_01.jpg'
fetch_photo demo-overdue-bottle.jpeg 'https://upload.wikimedia.org/wikipedia/commons/f/f4/Stainless_steel_water_bottle.jpg'
fetch_photo demo-overdue-glasses.jpeg 'https://upload.wikimedia.org/wikipedia/commons/1/13/Black_Framed_Glasses.jpg'
fetch_photo demo-overdue-notebook.jpeg 'https://upload.wikimedia.org/wikipedia/commons/0/06/Notebook_spiral.jpg'
for name in demo-overdue-{umbrella,bottle,glasses,notebook}.jpeg; do
    cp "$TMP/$name" "$DEST/$name"
done
echo "Four demo photos installed. Review them, then commit the JPEGs."
