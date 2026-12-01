#!/usr/bin/env bash
# =====================================================================
#  Deploy otomatis profileku: cek GitHub setiap 2 menit, deploy bila ada commit baru.
#  Dipasang otomatis oleh setup-vps.sh (cron /etc/cron.d/profileku-autodeploy).
#
#     sudo bash deploy/auto-deploy.sh status   # lihat status & log terakhir
#     sudo bash deploy/auto-deploy.sh off      # matikan
#     sudo bash deploy/auto-deploy.sh on       # nyalakan lagi
#     sudo bash deploy/auto-deploy.sh sekarang # cek & deploy sekarang
# =====================================================================
set -uo pipefail

SRC="$(cd "$(dirname "$0")/.." && pwd)"
SIMPAN="/etc/profileku-deploy.conf"
LOG="/var/log/profileku-deploy.log"
KUNCI="/run/profileku-deploy.lock"
CRON="/etc/cron.d/profileku-autodeploy"
CABANG="main"

[[ $EUID -eq 0 ]] || { echo "Jalankan dengan sudo/root."; exit 1; }
waktu() { date '+%Y-%m-%d %H:%M:%S'; }
PEMILIK="$(stat -c %U "$SRC")"
git_() { sudo -u "$PEMILIK" env GIT_TERMINAL_PROMPT=0 GIT_SSH_COMMAND="ssh -o BatchMode=yes" git -C "$SRC" "$@"; }

pasang() {
  cat > "$CRON" <<CR
# Dibuat oleh setup-vps.sh: deploy otomatis profileku bila ada commit baru di GitHub ($CABANG)
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
*/2 * * * * root bash $SRC/deploy/auto-deploy.sh cek >> $LOG 2>&1
CR
  chmod 644 "$CRON"
}

case "${1:-cek}" in
  on)
    sed -i '/^AUTO_DEPLOY=/d' "$SIMPAN" 2>/dev/null; echo "AUTO_DEPLOY=1" >> "$SIMPAN"; chmod 600 "$SIMPAN"
    pasang; echo "Deploy otomatis AKTIF: GitHub dicek setiap 2 menit. Log: $LOG"; exit 0 ;;
  off)
    sed -i '/^AUTO_DEPLOY=/d' "$SIMPAN" 2>/dev/null; echo "AUTO_DEPLOY=0" >> "$SIMPAN"; chmod 600 "$SIMPAN"
    rm -f "$CRON"; echo "Deploy otomatis DIMATIKAN. Deploy manual tetap bisa: sudo bash deploy/setup-vps.sh"; exit 0 ;;
  pasang)
    pasang; exit 0 ;;
  status)
    if [[ -f "$CRON" ]]; then echo "Deploy otomatis: AKTIF (cek setiap 2 menit)"; else echo "Deploy otomatis: MATI"; fi
    echo "Commit di server : $(git_ --no-pager log --oneline -1 2>/dev/null)"
    if git_ fetch -q origin "$CABANG" 2>/dev/null; then echo "Commit di GitHub : $(git_ --no-pager log --oneline -1 "origin/$CABANG")"; else echo "Commit di GitHub : (gagal mengambil dari GitHub, cek akses git)"; fi
    echo; echo "Log terakhir ($LOG):"; tail -n 15 "$LOG" 2>/dev/null || echo "(belum ada)"; exit 0 ;;
  cek|sekarang) ;;
  *) echo "Pakai: sudo bash deploy/auto-deploy.sh [status|on|off|sekarang]"; exit 1 ;;
esac

# Satu deploy dalam satu waktu (termasuk deploy manual)
exec 9>"$KUNCI"
flock -n 9 || exit 0

if ! git_ fetch -q origin "$CABANG" 2>/tmp/profileku-fetch.err; then
  # Catat sekali per jam saja agar log tidak penuh
  if [[ ! -f /tmp/profileku-fetch.tanda || -n "$(find /tmp/profileku-fetch.tanda -mmin +60 2>/dev/null)" ]]; then
    echo "[$(waktu)] GAGAL mengambil dari GitHub sebagai user $PEMILIK: $(tr '\n' ' ' < /tmp/profileku-fetch.err)"
    echo "[$(waktu)]   Pastikan 'git pull' di $SRC berjalan tanpa diminta password (pakai SSH deploy key / credential helper)."
    touch /tmp/profileku-fetch.tanda
  fi
  exit 1
fi
rm -f /tmp/profileku-fetch.tanda

LOKAL="$(git_ rev-parse HEAD)"
JAUH="$(git_ rev-parse "origin/$CABANG")"
if [[ "$LOKAL" == "$JAUH" ]]; then
  [[ "${1:-cek}" == "sekarang" ]] && echo "Sudah versi terbaru: $(git_ --no-pager log --oneline -1)"
  exit 0
fi

echo "[$(waktu)] Commit baru: $(git_ --no-pager log --oneline -1 "origin/$CABANG") — mulai deploy"
flock -u 9
if PROFILEKU_DARI_AUTO=1 bash "$SRC/deploy/setup-vps.sh"; then
  echo "[$(waktu)] Deploy SELESAI: $(git_ --no-pager log --oneline -1)"
else
  echo "[$(waktu)] Deploy GAGAL (kode $?). Cek pesan di atas. Commit ini tidak dicoba ulang otomatis; perbaiki lalu push lagi, atau jalankan: sudo bash deploy/setup-vps.sh"
fi
