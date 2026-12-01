#!/usr/bin/env bash
# =====================================================================
#  Pindahkan Nusantara Trip dari domain utama ke subdomain,
#  supaya domain utama bisa dipakai profileku.
#
#  Sebelum menjalankan: buat A record di DNS, misalnya
#     nusantaratrips  ->  IP VPS ini
#  lalu tunggu beberapa menit.
#
#  Cara pakai (sebagai root):
#     sudo bash deploy/pindah-nusantara.sh nusantaratrips.singgi.my.id email@kamu.com
#
#  Yang diubah: konfigurasi Nginx Nusantara, app.baseURL di .env Nusantara,
#  dan sertifikat HTTPS untuk subdomain. Database & foto Nusantara tidak disentuh.
#  Bila HTTPS gagal, semua perubahan dikembalikan seperti semula.
# =====================================================================
set -euo pipefail

SUB="${1:-}"; EMAIL="${2:-}"
APP="/var/www/nusantara-ci"
CONF="/etc/nginx/sites-available/nusantara"
PHP="8.3"

[[ $EUID -eq 0 ]] || { echo "Jalankan dengan sudo/root."; exit 1; }
[[ -n "$SUB" && -n "$EMAIL" ]] || { echo "Pakai: sudo bash deploy/pindah-nusantara.sh nusantara.namadomain.com email@kamu.com"; exit 1; }
[[ "$SUB" =~ ^[a-z0-9-]+\.[a-z0-9.-]+\.[a-z]{2,}$ ]] || { echo "Subdomain tidak valid: $SUB"; exit 1; }
[[ -f "$APP/.env" && -f "$CONF" ]] || { echo "Nusantara Trip tidak ditemukan ($APP atau $CONF tidak ada)."; exit 1; }
TEMPLATE="$APP/deploy/nginx-nusantara.conf"
[[ -f "$TEMPLATE" ]] || { echo "Template $TEMPLATE tidak ada. Jalankan ulang setup-vps.sh Nusantara versi terbaru dulu."; exit 1; }

echo "==> 1/5 Memeriksa DNS $SUB"
IP_SUB="$(getent ahostsv4 "$SUB" | awk 'NR==1{print $1}')"
if [[ -z "$IP_SUB" ]]; then
  echo "DNS $SUB belum ada. Buat A record '${SUB%%.*}' yang mengarah ke IP VPS ini, tunggu beberapa menit, lalu ulangi."
  exit 1
fi
IP_SINI="$(curl -s --max-time 6 https://api.ipify.org || true)"
if [[ -n "$IP_SINI" && "$IP_SUB" != "$IP_SINI" ]] && ! hostname -I | tr ' ' '\n' | grep -qx "$IP_SUB"; then
  echo "DNS $SUB mengarah ke $IP_SUB, padahal IP VPS ini $IP_SINI. Perbaiki A record dulu, lalu ulangi."
  exit 1
fi
echo "DNS OK: $SUB -> $IP_SUB"

echo "==> 2/5 Menyimpan cadangan konfigurasi lama"
WAKTU="$(date +%Y%m%d-%H%M%S)"
CAD_CONF="/root/nusantara-nginx-$WAKTU.conf"
CAD_ENV="/root/nusantara-env-$WAKTU"
cp -a "$CONF" "$CAD_CONF"
cp -a "$APP/.env" "$CAD_ENV" && chmod 600 "$CAD_ENV"
echo "Cadangan: $CAD_CONF dan $CAD_ENV"

pulihkan() {
  echo "Mengembalikan konfigurasi semula..."
  cp -a "$CAD_CONF" "$CONF"
  cp -a "$CAD_ENV" "$APP/.env"; chown root:www-data "$APP/.env"; chmod 640 "$APP/.env"
  nginx -t && systemctl reload nginx
  echo "Nusantara Trip kembali di alamat lamanya. Tidak ada yang berubah."
}

echo "==> 3/5 Mengarahkan Nginx Nusantara ke $SUB"
sed -e "s/server_name NAMADOMAIN.COM www.NAMADOMAIN.COM;/server_name $SUB;/" \
    -e "s/NAMADOMAIN.COM/$SUB/g" -e "s/php8.3-fpm/php$PHP-fpm/" "$TEMPLATE" > "$CONF"
[[ -f /proc/net/if_inet6 ]] || sed -i '/listen \[::\]/d' "$CONF"
if ! nginx -t; then pulihkan; exit 1; fi
systemctl reload nginx

echo "==> 4/5 Memperbarui alamat website di .env Nusantara"
sed -i "s#^app\.baseURL.*#app.baseURL = 'https://$SUB/'#" "$APP/.env"
grep -n "^app.baseURL" "$APP/.env"

echo "==> 5/5 Memasang HTTPS untuk $SUB"
if ! certbot --nginx -d "$SUB" -m "$EMAIL" --agree-tos -n --redirect; then
  echo "HTTPS untuk $SUB gagal (biasanya DNS belum menyebar)."
  pulihkan
  exit 1
fi
systemctl reload nginx
(cd "$APP" && sudo -u www-data php spark cache:clear >/dev/null 2>&1) || true

echo
echo "Selesai. Nusantara Trip sekarang di https://$SUB (dashboard: https://$SUB/admin)"
echo "Domain utama sudah bebas. Lanjutkan dengan:"
echo "  sudo bash deploy/setup-vps.sh ${SUB#*.} $EMAIL"
echo
echo "Kalau ingin membatalkan pemindahan:"
echo "  sudo cp $CAD_CONF $CONF && sudo cp $CAD_ENV $APP/.env && sudo nginx -t && sudo systemctl reload nginx"
