#!/usr/bin/env bash
# =====================================================================
#  Deploy otomatis profileku: cek GitHub setiap 2 menit, deploy bila ada commit baru.
#  Dipasang otomatis oleh setup-vps.sh (cron /etc/cron.d/profileku-autodeploy).
#
#     sudo bash deploy/auto-deploy.sh status   # lihat status & log terakhir
#     sudo bash deploy/auto-deploy.sh off      # matikan
#     sudo bash deploy/auto-deploy.sh on       # nyalakan lagi
#     sudo bash deploy/auto-deploy.sh sekarang # cek & deploy sekarang
#     sudo bash deploy/auto-deploy.sh riwayat  # daftar deploy terakhir
#     sudo bash deploy/auto-deploy.sh rollback [commit]  # kembali ke deploy sebelumnya / commit tertentu
#     sudo bash deploy/auto-deploy.sh lanjut   # batalkan rollback, kembali ke versi terbaru GitHub
# =====================================================================
set -uo pipefail

SRC="$(cd "$(dirname "$0")/.." && pwd)"
SIMPAN="/etc/profileku-deploy.conf"
LOG="/var/log/profileku-deploy.log"
KUNCI="/run/profileku-deploy.lock"
CRON="/etc/cron.d/profileku-autodeploy"
CABANG="main"
RIWAYAT="/var/lib/profileku-deploy/riwayat"

[[ $EUID -eq 0 ]] || { echo "Jalankan dengan sudo/root."; exit 1; }
waktu() { date '+%Y-%m-%d %H:%M:%S'; }
PEMILIK="$(stat -c %U "$SRC")"
git_() { sudo -u "$PEMILIK" env GIT_TERMINAL_PROMPT=0 GIT_SSH_COMMAND="ssh -o BatchMode=yes" git -C "$SRC" "$@"; }

# Nilai di file pengaturan (AUTO_DEPLOY, TAHAN)
atur() { sed -i "/^$1=/d" "$SIMPAN" 2>/dev/null; [[ -n "${2:-}" ]] && echo "$1=$2" >> "$SIMPAN"; chmod 600 "$SIMPAN" 2>/dev/null; return 0; }
nilai() { sed -n "s/^$1=//p" "$SIMPAN" 2>/dev/null | tail -1; }

# Jalankan setup-vps.sh untuk kode yang sedang di-checkout (tanpa git pull)
deploy_ini() { PROFILEKU_SUDAH_PULL=1 PROFILEKU_DARI_AUTO=1 PROFILEKU_ROLLBACK="${1:-}" bash "$SRC/deploy/setup-vps.sh"; }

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
    atur AUTO_DEPLOY 1
    pasang; echo "Deploy otomatis AKTIF: GitHub dicek setiap 2 menit. Log: $LOG"; exit 0 ;;
  off)
    atur AUTO_DEPLOY 0
    rm -f "$CRON"; echo "Deploy otomatis DIMATIKAN. Deploy manual tetap bisa: sudo bash deploy/setup-vps.sh"; exit 0 ;;
  pasang)
    pasang; exit 0 ;;
  status)
    if [[ -f "$CRON" ]]; then echo "Deploy otomatis: AKTIF (cek setiap 2 menit)"; else echo "Deploy otomatis: MATI"; fi
    [[ -n "$(nilai TAHAN)" ]] && echo "ROLLBACK aktif : server sengaja memakai versi lama. Deploy otomatis menunggu commit BARU di GitHub (atau: sudo bash deploy/auto-deploy.sh lanjut)."
    echo "Commit di server : $(git_ --no-pager log --oneline -1 2>/dev/null)"
    if git_ fetch -q origin "$CABANG" 2>/dev/null; then echo "Commit di GitHub : $(git_ --no-pager log --oneline -1 "origin/$CABANG")"; else echo "Commit di GitHub : (gagal mengambil dari GitHub, cek akses git)"; fi
    echo; echo "Log terakhir ($LOG):"; tail -n 15 "$LOG" 2>/dev/null || echo "(belum ada)"; exit 0 ;;
  riwayat)
    echo "Deploy terakhir (terbaru di bawah):"; tail -n 15 "$RIWAYAT" 2>/dev/null || echo "(belum ada)"
    echo; echo "Sekarang di server: $(git_ --no-pager log --oneline -1)"; exit 0 ;;
  rollback)
    exec 9>"$KUNCI"; flock -w 900 9 || { echo "Deploy lain masih berjalan."; exit 1; }
    KINI="$(git_ rev-parse HEAD)"
    if [[ -n "${2:-}" ]]; then
      TUJUAN="$(git_ rev-parse --verify -q "${2}^{commit}")" || { echo "Commit '$2' tidak ditemukan. Lihat: sudo bash deploy/auto-deploy.sh riwayat"; exit 1; }
    else
      # Commit berbeda terakhir di riwayat sebelum yang sekarang
      # Deploy normal (bukan rollback) sebelum posisi versi sekarang di riwayat
      TUJUAN="$(grep -v '(rollback)' "$RIWAYAT" 2>/dev/null | awk -v k="${KINI:0:12}" '{s[NR]=$3; if ($3==k) p=NR} END {for (i=(p?p:NR+1)-1; i>0; i--) if (s[i]!=k) {print s[i]; exit}}')"
      [[ -n "$TUJUAN" ]] && TUJUAN="$(git_ rev-parse --verify -q "${TUJUAN}^{commit}")"
      [[ -n "$TUJUAN" ]] || TUJUAN="$(git_ rev-parse --verify -q HEAD~1)" || { echo "Tidak ada versi sebelumnya."; exit 1; }
    fi
    [[ "$TUJUAN" != "$KINI" ]] || { echo "Server sudah di versi itu."; exit 0; }
    echo "Rollback: $(git_ --no-pager log --oneline -1 "$KINI")"
    echo "      ke: $(git_ --no-pager log --oneline -1 "$TUJUAN")"
    git_ fetch -q origin "$CABANG" 2>/dev/null || true
    atur TAHAN "$(git_ rev-parse "origin/$CABANG" 2>/dev/null || echo "$KINI")"
    git_ checkout -q --detach "$TUJUAN" || { atur TAHAN; echo "Checkout gagal (ada perubahan lokal di $SRC?)."; exit 1; }
    echo "[$(waktu)] ROLLBACK ke $(git_ --no-pager log --oneline -1)"  >> "$LOG"
    flock -u 9
    if deploy_ini 1; then
      echo "[$(waktu)] Rollback SELESAI" >> "$LOG"
      echo; echo "Rollback selesai. Deploy otomatis DITAHAN sampai ada commit baru di GitHub."
      echo "Untuk kembali ke versi terbaru: sudo bash deploy/auto-deploy.sh lanjut"
    else
      echo "[$(waktu)] Rollback GAGAL" >> "$LOG"; echo "Rollback gagal, cek pesan di atas."; exit 1
    fi
    exit 0 ;;
  lanjut)
    atur TAHAN
    exec 9>"$KUNCI"; flock -w 900 9 || { echo "Deploy lain masih berjalan."; exit 1; }
    git_ checkout -q "$CABANG" && git_ pull -q --ff-only || { echo "Gagal kembali ke $CABANG / mengambil dari GitHub."; exit 1; }
    echo "[$(waktu)] LANJUT ke versi terbaru: $(git_ --no-pager log --oneline -1)" >> "$LOG"
    flock -u 9
    deploy_ini && echo "Kembali ke versi terbaru: $(git_ --no-pager log --oneline -1). Deploy otomatis jalan lagi."; exit $? ;;
  cek|sekarang) ;;
  *) echo "Pakai: sudo bash deploy/auto-deploy.sh [status|on|off|sekarang|riwayat|rollback [commit]|lanjut]"; exit 1 ;;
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
TAHAN="$(nilai TAHAN)"
if [[ -n "$TAHAN" ]]; then
  # Sedang rollback: tunggu sampai ada commit baru di GitHub setelah rollback
  [[ "$JAUH" == "$TAHAN" ]] && { [[ "${1:-cek}" == "sekarang" ]] && echo "Rollback aktif: menunggu commit baru di GitHub (atau jalankan: sudo bash deploy/auto-deploy.sh lanjut)."; exit 0; }
  echo "[$(waktu)] Ada commit baru setelah rollback: rollback berakhir."
  atur TAHAN
  git_ checkout -q "$CABANG" || { echo "[$(waktu)] Gagal kembali ke $CABANG."; exit 1; }
  LOKAL="$(git_ rev-parse HEAD)"
fi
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
