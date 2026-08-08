#!/usr/bin/env sh
set -eu

repository_root=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
release_directory="$repository_root/release"
archive_path="$release_directory/universalfeeds-1.0.0.zip"

test -f "$repository_root/universalfeeds/universalfeeds.php"
mkdir -p "$release_directory"
rm -f -- "$archive_path"

cd "$repository_root"
zip -qr "$archive_path" universalfeeds
unzip -Z1 "$archive_path" | grep -qx 'universalfeeds/universalfeeds.php'
printf 'Created %s\n' "$archive_path"
sha256sum "$archive_path"
