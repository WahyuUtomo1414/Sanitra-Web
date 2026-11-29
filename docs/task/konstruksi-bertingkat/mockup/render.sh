#!/bin/sh
# Render semua mockup HTML menjadi PNG dengan Chrome headless. Tinggi per file diatur di bawah.
cd "$(dirname "$0")"
CHROME="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"
for spec in 02-master-tahap:960 03-planning-tabel:1010 03-planning-modal-sub:720 04-pelaksanaan-centang:720 04-alert-centang:720 04-modal-tandai-selesai:600 05-project-gantt:900 06-planning-grid-seret:820; do
  name=${spec%%:*}; h=${spec##*:}
  "$CHROME" --headless=new --disable-gpu --hide-scrollbars --force-device-scale-factor=1 --window-size=1424,$h --screenshot="$PWD/$name.png" "file://$PWD/$name.html" >/dev/null 2>&1
done
ls -1 *.png
