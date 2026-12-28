#!/usr/bin/env bash
# Build the WordPress.org package the same way the deploy action does (rsync + .distignore)
# and verify that only expected files are in it.
#
# Usage: bash scripts/build-package.sh <empty-or-new-target-dir>
set -euo pipefail

target="${1:?Usage: build-package.sh <target-dir>}"
root="$(cd "$(dirname "$0")/.." && pwd)"

mkdir -p "$target"
if [ -n "$(ls -A "$target")" ]; then
	echo "Target directory is not empty: $target" >&2
	exit 1
fi

rsync -rc --exclude-from="$root/.distignore" "$root/" "$target/"

allowed='^\./(cybokron-consent-manager-translations-yootheme\.php|uninstall\.php|readme\.txt|LICENSE|includes/class-[a-z]+\.php|admin/css/admin-style\.css|admin/js/admin-script\.js|admin/views/settings-page\.php|assets/images/[a-z0-9-]+\.png|languages/[a-z]{2}\.json)$'
unexpected="$(cd "$target" && find . -type f | grep -Ev "$allowed" || true)"
if [ -n "$unexpected" ]; then
	echo "Unexpected files in the package (update .distignore or the allow-list):" >&2
	echo "$unexpected" >&2
	exit 1
fi

for required in cybokron-consent-manager-translations-yootheme.php uninstall.php readme.txt LICENSE languages/en.json; do
	if [ ! -f "$target/$required" ]; then
		echo "Missing from the package: $required" >&2
		exit 1
	fi
done

echo "Package OK: $(cd "$target" && find . -type f | wc -l | tr -d ' ') files"
