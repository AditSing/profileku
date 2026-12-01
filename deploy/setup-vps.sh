#!/usr/bin/env bash
# =====================================================================
#  Setup otomatis profileku di VPS Ubuntu 22.04 / 24.04
#
#  Satu perintah untuk pasang pertama kali MAUPUN update (dari folder hasil git clone):
#     sudo bash deploy/setup-vps.sh singgi.my.id email@kamu.com
#  Email dipakai untuk login dashboard pertama dan sertifikat HTTPS (Let's Encrypt).
#
#  Yang dilakukan: ambil kode terbaru dari GitHub, backup (bila sudah terpasang),
#  lalu pasang/perbarui. Database, .env, dan foto yang sudah di-upload tidak ditimpa.
#
#  Bisa berdampingan dengan Nusantara Trip di VPS yang sama (folder, database,
#  konfigurasi Nginx, dan jadwal backup terpisah).
# =====================================================================
set -euo pipefail

APP_DIR="/var/www/profileku"
DB_NAME="profileku"
DB_USER="profileku"
PHP="8.3"
SIMPAN="/etc/profileku-deploy.conf"

[[ $EUID -eq 0 ]] || { echo "Jalankan dengan sudo/root."; exit 1; }
DOMAIN="${1:-}"; EMAIL="${2:-}"
if [[ -z "$DOMAIN" && -f "$SIMPAN" ]]; then
  # shellcheck disable=SC1090
  source "$SIMPAN"
  echo "Memakai pengaturan tersimpan: $DOMAIN ${EMAIL:+($EMAIL)}"
fi
[[ -n "$DOMAIN" ]] || { echo "Pakai: sudo bash deploy/setup-vps.sh namadomain.com email@kamu.com"; exit 1; }
[[ "$DOMAIN" =~ ^[a-z0-9.-]+\.[a-z]{2,}$ ]] || { echo "Domain tidak valid: $DOMAIN"; exit 1; }
SRC="$(cd "$(dirname "$0")/.." && pwd)"
[[ -f "$SRC/spark" && -f "$SRC/deploy/nginx-profileku.conf" ]] || { echo "Jalankan dari dalam folder proyek profileku."; exit 1; }

langkah() { echo; echo "==> $*"; }

# Satu deploy dalam satu waktu (manual & otomatis)
exec 9>/run/profileku-deploy.lock
flock -w 900 9 || { echo "Deploy lain masih berjalan. Coba lagi nanti."; exit 1; }

# ---------------------------------------------------------------------
# Ambil kode terbaru dari GitHub, lalu jalankan ulang skrip versi terbaru
if [[ -d "$SRC/.git" && -z "${PROFILEKU_SUDAH_PULL:-}" ]] && command -v git >/dev/null; then
  langkah "Mengambil kode terbaru dari GitHub"
  PEMILIK="$(stat -c %U "$SRC")"
  if sudo -u "$PEMILIK" git -C "$SRC" pull --ff-only; then
    sudo -u "$PEMILIK" git -C "$SRC" --no-pager log --oneline -1
  else
    echo "PERINGATAN: git pull gagal (ada perubahan lokal?). Lanjut dengan kode yang ada."
  fi
  export PROFILEKU_SUDAH_PULL=1
  exec bash "$SRC/deploy/setup-vps.sh" "$DOMAIN" "$EMAIL"
fi

# VPS tanpa IPv6: baris "listen [::]" membuat Nginx gagal start
IPV6=1; [[ -f /proc/net/if_inet6 ]] || IPV6=0
tanpa_ipv6() { [[ $IPV6 == 1 ]] || sed -i '/listen \[::\]/d' "$@" 2>/dev/null || true; }

# ---------------------------------------------------------------------
langkah "0/8 Memeriksa domain $DOMAIN di Nginx"
BENTROK=""
for f in /etc/nginx/sites-enabled/*; do
  [[ -e "$f" ]] || continue
  [[ "$(basename "$f")" == "profileku" ]] && continue
  if grep -qE "server_name[^;]*[[:space:]](www\.)?${DOMAIN//./\\.}[[:space:];]" "$f"; then BENTROK="$f"; fi
done
if [[ -n "$BENTROK" ]]; then
  echo "Domain $DOMAIN masih dipakai oleh konfigurasi Nginx lain: $BENTROK"
  echo "Ubah dulu domain situs itu (server_name di file tersebut dan app.baseURL di .env-nya),"
  echo "lalu jalankan lagi skrip ini."
  exit 1
fi
echo "Aman: tidak ada situs lain yang memakai $DOMAIN."

# ---------------------------------------------------------------------
langkah "1/8 Memasang Nginx, PHP $PHP, MariaDB, Certbot"
export DEBIAN_FRONTEND=noninteractive
tanpa_ipv6 /etc/nginx/sites-available/default
dpkg --configure -a || true
PAKET=(nginx mariadb-server unzip certbot python3-certbot-nginx
  "php$PHP-fpm" "php$PHP-intl" "php$PHP-mbstring" "php$PHP-gd" "php$PHP-mysql" "php$PHP-curl" "php$PHP-xml" "php$PHP-zip")
KURANG=()
for p in "${PAKET[@]}"; do dpkg -s "$p" >/dev/null 2>&1 || KURANG+=("$p"); done
if [[ ${#KURANG[@]} -eq 0 ]]; then
  echo "Semua paket sudah terpasang (apt dilewati)."
else
  echo "Paket yang perlu dipasang: ${KURANG[*]}"
  apt-get update -q || echo "PERINGATAN: sebagian daftar paket gagal diperbarui, lanjut dengan daftar lama."
  if ! apt-cache show "php$PHP-fpm" >/dev/null 2>&1; then
    apt-get install -y -q software-properties-common
    add-apt-repository -y ppa:ondrej/php || true
    apt-get update -q || true
  fi
  if ! apt-get install -y -q "${KURANG[@]}"; then
    echo "PERINGATAN: gagal memasang: ${KURANG[*]}. Setup tetap dilanjutkan; jalankan ulang skrip ini nanti."
    dpkg -s "php$PHP-fpm" >/dev/null 2>&1 || { echo "PHP $PHP belum terpasang, setup tidak bisa lanjut."; exit 1; }
  fi
fi
php -r 'exit(function_exists("imagewebp") ? 0 : 1);' || echo "CATATAN: GD tanpa WebP, unggah ilustrasi 3D tidak akan berfungsi."

# ---------------------------------------------------------------------
if [[ -f "$APP_DIR/spark" && -f "$APP_DIR/.env" ]]; then
  langkah "Backup sebelum update"
  (cd "$APP_DIR" && sudo -u www-data php spark backup:buat) || echo "PERINGATAN: backup gagal, update tetap dilanjutkan."
fi

langkah "2/8 Menyalin proyek ke $APP_DIR"
mkdir -p "$APP_DIR"
if [[ "$SRC" != "$APP_DIR" ]]; then
  # .env, foto yang sudah di-upload, dan isi writable di server tidak ditimpa
  tar -C "$SRC" \
    --exclude=./.git --exclude=./.env --exclude=./resources/3d/node_modules \
    --exclude='./public/uploads/*/*' --exclude='./writable/*/*' \
    -cf - . | tar -C "$APP_DIR" -xf -
fi
mkdir -p "$APP_DIR"/public/uploads/{berita,proyek,profil,logo} "$APP_DIR"/writable/{cache,logs,session,uploads,backup,debugbar}

# ---------------------------------------------------------------------
langkah "3/8 Menyiapkan database"
systemctl enable --now mariadb
if [[ -f "$APP_DIR/.env" ]]; then
  echo "File .env sudah ada, database dianggap sudah siap (dilewati)."
else
  DB_PASS="$(openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | head -c 24)"
  mariadb -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
              CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
              ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
              GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost'; FLUSH PRIVILEGES;"

  langkah "4/8 Membuat file .env"
  cat > "$APP_DIR/.env" <<EOF
CI_ENVIRONMENT = production
app.baseURL = 'https://$DOMAIN/'
database.default.hostname = localhost
database.default.database = $DB_NAME
database.default.username = $DB_USER
database.default.password = $DB_PASS
database.default.DBDriver = MySQLi
database.default.charset = utf8mb4
database.default.DBCollat = utf8mb4_unicode_ci
EOF
fi
# Kunci enkripsi untuk kunci 2FA & secret reCAPTCHA (dibuat sekali, JANGAN diganti/hilang)
if ! grep -q "^encryption.key" "$APP_DIR/.env"; then
  echo "encryption.key = hex2bin:$(openssl rand -hex 32)" >> "$APP_DIR/.env"
  echo "Kunci enkripsi dibuat di .env."
fi

# ---------------------------------------------------------------------
langkah "5/8 Izin folder, struktur database, dan akun pertama"
chown -R root:root "$APP_DIR"
chown -R www-data:www-data "$APP_DIR/writable" "$APP_DIR/public/uploads"
chown root:www-data "$APP_DIR/.env" && chmod 640 "$APP_DIR/.env"
find "$APP_DIR" -type d -exec chmod 755 {} + && find "$APP_DIR" -type f ! -name .env -exec chmod 644 {} +

(cd "$APP_DIR" && sudo -u www-data php spark migrate --all) || { echo "Migrasi database gagal, cek pesan di atas."; exit 1; }

AKUN_FILE="/root/profileku-akun-awal.txt"
JUMLAH_AKUN="$(mariadb -N -e "SELECT COUNT(*) FROM \`$DB_NAME\`.users" 2>/dev/null || echo 0)"
if [[ "$JUMLAH_AKUN" == "0" ]]; then
  ADMIN_EMAIL="${EMAIL:-admin@$DOMAIN}"
  ADMIN_PASSWORD="$(openssl rand -base64 18 | tr -dc 'A-Za-z0-9' | head -c 16)"
  (cd "$APP_DIR" && sudo -u www-data env ADMIN_EMAIL="$ADMIN_EMAIL" ADMIN_PASSWORD="$ADMIN_PASSWORD" php spark db:seed DataAwal)
  umask 077
  printf 'Dashboard : https://%s/admin\nEmail     : %s\nPassword  : %s\n(Wajib diganti saat login pertama. Hapus file ini setelah login.)\n' "$DOMAIN" "$ADMIN_EMAIL" "$ADMIN_PASSWORD" > "$AKUN_FILE"
  echo "Akun pertama dibuat. Detail login disimpan di $AKUN_FILE"
else
  echo "Akun sudah ada ($JUMLAH_AKUN), data awal tidak diisi ulang."
fi

# ---------------------------------------------------------------------
langkah "6/8 Mengatur PHP dan Nginx"
cp "$APP_DIR/deploy/php-profileku.ini" "/etc/php/$PHP/fpm/conf.d/99-profileku.ini"
# Konfigurasi selalu dibuat ulang dari template agar perbaikan terbaru ikut terpasang;
# sertifikat HTTPS dipasang kembali oleh Certbot di langkah 8.
sed -e "s/NAMADOMAIN.COM/$DOMAIN/g" -e "s/php8.3-fpm/php$PHP-fpm/" "$APP_DIR/deploy/nginx-profileku.conf" > /etc/nginx/sites-available/profileku
tanpa_ipv6 /etc/nginx/sites-available/profileku
ln -sf /etc/nginx/sites-available/profileku /etc/nginx/sites-enabled/profileku
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl enable --now "php$PHP-fpm" nginx
systemctl restart "php$PHP-fpm" && systemctl reload nginx

# Backup otomatis setiap malam 02.45 (selisih 15 menit dari backup Nusantara Trip)
chmod 750 "$APP_DIR/writable/backup"
cat > /etc/cron.d/profileku-backup <<CRON
# Dibuat oleh setup-vps.sh: backup harian profileku
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
45 2 * * * www-data cd $APP_DIR && php spark backup:buat --otomatis >> $APP_DIR/writable/logs/backup.log 2>&1
CRON
if command -v rclone >/dev/null && rclone listremotes 2>/dev/null | grep -qx "gdrive:"; then
  echo "15 3 * * * root rclone copy $APP_DIR/writable/backup gdrive:backup-profileku --include '*.zip' --max-age 3d >> /var/log/profileku-rclone.log 2>&1" >> /etc/cron.d/profileku-backup
  echo "Backup juga disalin ke Google Drive (gdrive:backup-profileku) setiap 03.15."
fi
chmod 644 /etc/cron.d/profileku-backup
echo "Backup otomatis terpasang: setiap hari 02.45."

# ---------------------------------------------------------------------
langkah "7/8 Firewall"
if command -v ufw >/dev/null; then
  ufw allow OpenSSH >/dev/null; ufw allow 'Nginx Full' >/dev/null
  ufw --force enable >/dev/null && echo "UFW aktif: SSH, HTTP, HTTPS dibuka."
fi

# ---------------------------------------------------------------------
langkah "8/8 HTTPS (Let's Encrypt)"
if [[ -n "$EMAIL" || -f "/etc/letsencrypt/renewal/$DOMAIN.conf" ]]; then
  # Konfigurasi Nginx di atas ditulis ulang dari template setiap deploy (tanpa bagian HTTPS),
  # jadi sertifikat yang sudah ada selalu dipasang lagi. Sertifikat baru hanya diminta bila belum ada.
  if [[ -f "/etc/letsencrypt/renewal/$DOMAIN.conf" ]]; then
    echo "Sertifikat $DOMAIN sudah ada: dipasang ulang ke Nginx."
    certbot install --nginx --cert-name "$DOMAIN" -n --redirect && OK_HTTPS=1 || OK_HTTPS=0
  else
    # www.<domain> hanya diikutkan kalau DNS-nya mengarah ke server ini (subdomain biasanya tanpa www)
    NAMA=(-d "$DOMAIN")
    IP_WWW=$(getent ahostsv4 "www.$DOMAIN" 2>/dev/null | awk '{print $1}' | sort -u | tr '\n' ' ')
    if [[ -n "$IP_WWW" && "$IP_WWW" == "$(getent ahostsv4 "$DOMAIN" 2>/dev/null | awk '{print $1}' | sort -u | tr '\n' ' ')" ]]; then
      NAMA+=(-d "www.$DOMAIN")
    else
      echo "www.$DOMAIN tidak mengarah ke server ini: sertifikat hanya untuk $DOMAIN."
    fi
    certbot --nginx --cert-name "$DOMAIN" "${NAMA[@]}" -m "$EMAIL" --agree-tos -n --redirect && OK_HTTPS=1 || OK_HTTPS=0
  fi
  if [[ $OK_HTTPS == 1 ]]; then
    grep -q "forceGlobalSecureRequests" "$APP_DIR/.env" || echo "app.forceGlobalSecureRequests = true" >> "$APP_DIR/.env"
    grep -q "^cookie.secure" "$APP_DIR/.env" || echo "cookie.secure = true" >> "$APP_DIR/.env"
    systemctl reload nginx
  else
    echo "HTTPS gagal. Pastikan DNS domain (A record) sudah mengarah ke IP VPS ini, lalu jalankan ulang skrip."
  fi
else
  echo "Email tidak diisi: HTTPS dilewati. Jalankan ulang dengan email untuk mengaktifkannya."
fi

# Ingat domain & email: berikutnya cukup "sudo bash deploy/setup-vps.sh" tanpa argumen
# Riwayat deploy (dipakai "auto-deploy.sh riwayat / rollback")
if [[ -d "$SRC/.git" ]]; then
  mkdir -p /var/lib/profileku-deploy
  echo "$(date '+%F %T') $(sudo -u "$(stat -c %U "$SRC")" git -C "$SRC" rev-parse --short=12 HEAD 2>/dev/null) $(sudo -u "$(stat -c %U "$SRC")" git -C "$SRC" --no-pager log -1 --format=%s 2>/dev/null | cut -c1-80)${PROFILEKU_ROLLBACK:+ (rollback)}" >> /var/lib/profileku-deploy/riwayat
  tail -n 200 /var/lib/profileku-deploy/riwayat > /var/lib/profileku-deploy/riwayat.tmp && mv /var/lib/profileku-deploy/riwayat.tmp /var/lib/profileku-deploy/riwayat
fi

# ---------------------------------------------------------------------
# Simpan domain & email (dipakai deploy otomatis), lalu pasang deploy otomatis
AUTO="$(sed -n 's/^AUTO_DEPLOY=//p' "$SIMPAN" 2>/dev/null | tail -1)"
printf 'DOMAIN=%q\nEMAIL=%q\nAUTO_DEPLOY=%s\n' "$DOMAIN" "$EMAIL" "${AUTO:-1}" > "$SIMPAN" && chmod 600 "$SIMPAN"
if [[ "${AUTO:-1}" != "0" && -d "$SRC/.git" ]]; then
  bash "$SRC/deploy/auto-deploy.sh" pasang
  echo "Deploy otomatis aktif: setiap ada commit baru di GitHub (main), server deploy sendiri dalam ±2 menit."
  echo "  Status: sudo bash deploy/auto-deploy.sh status   ·   Matikan: sudo bash deploy/auto-deploy.sh off"
  if ! sudo -u "$(stat -c %U "$SRC")" env GIT_TERMINAL_PROMPT=0 GIT_SSH_COMMAND="ssh -o BatchMode=yes" git -C "$SRC" ls-remote -q origin HEAD >/dev/null 2>&1; then
    echo "  PERINGATAN: server belum bisa mengambil dari GitHub tanpa password. Deploy otomatis baru jalan"
    echo "  setelah 'git pull' di $SRC bisa berjalan tanpa diminta password (SSH deploy key / credential helper)."
  fi
fi


echo
echo "Selesai."
echo "  Website   : https://$DOMAIN"
echo "  Dashboard : https://$DOMAIN/admin"
[[ -f "$AKUN_FILE" ]] && { echo "  Login pertama:"; sed 's/^/    /' "$AKUN_FILE"; }
echo "  Password database tersimpan di $APP_DIR/.env"
