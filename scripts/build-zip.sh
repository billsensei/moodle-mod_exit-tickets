#!/usr/bin/env bash
# Builds mod_exitticket_<release>.zip from the last commit, checks it and prints its contents and checksum.
# Usage: scripts/build-zip.sh [output folder]     (default: the folder above the repository)
# The zip holds one folder, exitticket/, because Moodle installs a plugin by its folder name.
set -euo pipefail

repo=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
out=$(cd "${1:-$repo/..}" && pwd)
cd "$repo"

[ -z "$(git status --porcelain)" ] || { echo "FAIL: uncommitted changes; the zip is built from the last commit" >&2; exit 1; }

release=$(sed -n "s/^\$plugin->release *= *'\([^']*\)';.*/\1/p" version.php)
[ -n "$release" ] || { echo "FAIL: no release in version.php" >&2; exit 1; }
head -1 CHANGES.md | grep -qF "Changes in $release" || { echo "FAIL: CHANGES.md is not for $release" >&2; exit 1; }
grep -qF "## $release (" changelog.md || { echo "FAIL: changelog.md has no entry for $release" >&2; exit 1; }

zip="$out/mod_exitticket_$release.zip"
rm -f "$zip"
git archive --format=zip --prefix=exitticket/ -o "$zip" HEAD
"$repo/scripts/check-zip.sh" "$zip" exitticket mod_exitticket

echo "--- files"
unzip -Z1 "$zip"
echo "--- $zip"
sha256sum "$zip"
