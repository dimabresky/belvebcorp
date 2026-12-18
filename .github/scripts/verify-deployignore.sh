#!/usr/bin/env bash
# CI: ensure .deployignore does not drop runtime paths (rsync semantics).
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"

command -v rsync >/dev/null || { echo "rsync is required"; exit 1; }

mapfile -t DEPLOY_SET < <(
  rsync -an --exclude-from=.deployignore --out-format='%n' ./ /tmp/deployignore-verify/ | sed '/^$/d'
)

contains() {
  local want="$1"
  local f
  for f in "${DEPLOY_SET[@]}"; do
    if [[ "$f" == "$want" ]]; then
      return 0
    fi
  done
  return 1
}

require() {
  local path="$1"
  if contains "$path"; then
    echo "ok  $path"
  else
    echo "MISSING from deploy set (excluded or not listed): $path" >&2
    exit 1
  fi
}

echo "Checking runtime paths are included in deploy file list..."
require 'config/access_matrix.json'
require 'templates/belvebcorp/styles.css'
require 'templates/belvebcorp/js/docs/library.js'
require 'templates/belvebcorp/js/media-uploader/uploader.js'
require 'templates/belvebcorp/js/modal/vue-final-modal.js'
require 'tools/.htaccess'
require 'tools/setup_access.php'
require 'tools/up_import.php'

FORBIDDEN=(
  'docs/access/ACCESS_GUIDE.md'
  'templates/belvebcorp/package.json'
  'templates/belvebcorp/js/docs/entry.js'
  'templates/belvebcorp/src/app.css'
  'composer.json'
)

for path in "${FORBIDDEN[@]}"; do
  if contains "$path"; then
    echo "FORBIDDEN in deploy set (should be excluded): $path" >&2
    exit 1
  fi
  echo "ok  excluded $path"
done

echo "deployignore verification passed (${#DEPLOY_SET[@]} paths would sync)."