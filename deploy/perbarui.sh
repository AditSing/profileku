#!/usr/bin/env bash
# =====================================================================
#  Perbarui profileku dari GitHub lalu pasang ulang ke server.
#  Cara pakai (dari dalam folder hasil git clone):
#     sudo bash deploy/perbarui.sh
#  Domain & email diambil dari setup pertama (/etc/profileku-deploy.conf).
#  Database, .env, dan foto yang sudah di-upload tidak ditimpa.
# =====================================================================
set -euo pipefail
[[ $EUID -eq 0 ]] || { echo "Jalankan dengan sudo/root."; exit 1; }
SRC="$(cd "$(dirname "$0")/.." && pwd)"
cd "$SRC"
[[ -f /etc/profileku-deploy.conf ]] || { echo "Belum pernah setup. Jalankan dulu: sudo bash deploy/setup-vps.sh namadomain.com email@kamu.com"; exit 1; }

echo "==> Mengambil versi terbaru dari GitHub"
git config --global --add safe.directory "$SRC" 2>/dev/null || true
SEBELUM="$(git rev-parse --short HEAD)"
git pull --ff-only
SESUDAH="$(git rev-parse --short HEAD)"
if [[ "$SEBELUM" == "$SESUDAH" ]]; then echo "Sudah versi terbaru ($SESUDAH). Tetap memasang ulang."; else echo "Diperbarui: $SEBELUM -> $SESUDAH"; git --no-pager log --oneline "$SEBELUM..$SESUDAH" | head -20; fi

# Backup dulu sebelum perubahan (bila aplikasi sudah terpasang)
if [[ -f /var/www/profileku/spark ]]; then
  echo "==> Backup sebelum update"
  (cd /var/www/profileku && sudo -u www-data php spark backup:buat) || echo "PERINGATAN: backup gagal, update tetap dilanjutkan."
fi

bash "$SRC/deploy/setup-vps.sh"
