#!/usr/bin/env bash
# Refresh the third-party CSS/JS in public/vendor/ (committed, so the app needs no Node build).
# Usage: tools/update-vendor.sh        (needs npm; run from the project root)
# Every library here is MIT, BSD, Apache-2.0, OFL or CC BY; each folder keeps its LICENSE file.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$ROOT/public/vendor"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

cd "$TMP"
echo '{"name":"vendor-build","private":true}' > package.json
npm install --no-audit --no-fund --ignore-scripts \
  @tabler/core@1.7.5 jquery@3.7.1 select2@4.1.0-rc.0 select2-bootstrap-5-theme@1.3.0 \
  sweetalert2@11.26.25 apexcharts@3.54.1 datatables.net@1.13.11 datatables.net-bs5@1.13.11 \
  boxicons@2.1.4 @fortawesome/fontawesome-free@5.15.4 @mdi/font@7.4.47 \
  leaflet@1.9.4 sortablejs@1.15.2 chart.js@4.4.1 >/dev/null

NM="$TMP/node_modules"
rm -rf "$OUT"
mkdir -p "$OUT"

copy() { # copy <package> <dest-folder> <files...> (paths relative to the package)
  local pkg="$1" dest="$OUT/$2"; shift 2
  mkdir -p "$dest"
  for f in "$@"; do
    mkdir -p "$dest/$(dirname "$f")"
    cp -R "$NM/$pkg/$f" "$dest/$f"
  done
  for l in LICENSE LICENSE.md LICENSE.txt License.txt license; do
    [ -f "$NM/$pkg/$l" ] && cp "$NM/$pkg/$l" "$dest/LICENSE" && break
  done
  if [ ! -f "$dest/LICENSE" ]; then # some packages ship no licence file: record what package.json declares
    node -p "const p=require('$NM/$pkg/package.json'); p.name+' '+p.version+'\nLicense: '+p.license+' (declared in package.json)\nSource: '+(p.repository&&p.repository.url||p.homepage||'')" > "$dest/LICENSE"
  fi
  echo "$pkg $(node -p "require('$NM/$pkg/package.json').version")" >> "$OUT/VERSIONS.txt"
}

copy @tabler/core tabler dist/css/tabler.min.css dist/js/tabler.min.js
copy jquery jquery dist/jquery.min.js
copy select2 select2 dist/css/select2.min.css dist/js/select2.min.js
copy select2-bootstrap-5-theme select2-bootstrap-5-theme dist/select2-bootstrap-5-theme.min.css
copy sweetalert2 sweetalert2 dist/sweetalert2.all.min.js
copy apexcharts apexcharts dist/apexcharts.min.js
copy datatables.net datatables js/jquery.dataTables.min.js
copy datatables.net-bs5 datatables-bs5 css/dataTables.bootstrap5.min.css js/dataTables.bootstrap5.min.js
copy boxicons boxicons css/boxicons.min.css fonts
copy @fortawesome/fontawesome-free fontawesome css/all.min.css webfonts
copy @mdi/font mdi css/materialdesignicons.min.css fonts

copy leaflet leaflet dist/leaflet.css dist/leaflet.js dist/images
copy sortablejs sortablejs Sortable.min.js
copy chart.js chartjs dist/chart.umd.js

echo "Done: $OUT"
