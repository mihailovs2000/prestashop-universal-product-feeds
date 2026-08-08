#!/usr/bin/env sh
set -eu

repository_root=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
release_directory="$repository_root/release"
version=$(sed -n "s/.*\\\$this->version = '\([^']*\)'.*/\1/p" "$repository_root/universalfeeds/universalfeeds.php" | head -n 1)

if [ -z "$version" ]; then
  echo "Could not determine the module version." >&2
  exit 1
fi

archive_path="$release_directory/universalfeeds-$version.zip"

test -f "$repository_root/universalfeeds/universalfeeds.php"
mkdir -p "$release_directory"
rm -f -- "$archive_path"

cd "$repository_root"
zip -qr "$archive_path" universalfeeds
unzip -Z1 "$archive_path" | grep -qx 'universalfeeds/universalfeeds.php'
printf 'Created %s\n' "$archive_path"
sha256sum "$archive_path"
