# Deploy profileku ke VPS (berdampingan dengan Nusantara Trip)

Hasil akhirnya di VPS yang sama:

| Alamat | Isi | Folder | Database |
|---|---|---|---|
| `https://singgi.my.id` | profileku (website profil) | `/var/www/profileku` | `profileku` |
| `https://nusantaratrips.singgi.my.id` | Nusantara Trip | `/var/www/nusantara-ci` | `nusantara` (tidak berubah) |

## 1. DNS (di panel domain)

Tambahkan satu **A record**: `nusantaratrips` → IP VPS. Record `@` dan `www` tetap mengarah ke IP VPS yang sama.
Tunggu 5–30 menit, lalu cek dari komputermu: `ping nusantaratrips.singgi.my.id` harus menampilkan IP VPS.

## 2. Ambil kode di VPS

```bash
ssh root@IP_VPS
apt-get install -y git
git clone https://github.com/AditSing/profileku.git ~/profileku
cd ~/profileku
```

## 3. Pindahkan Nusantara Trip ke subdomain (sekali saja)

```bash
sudo bash deploy/pindah-nusantara.sh nusantaratrips.singgi.my.id email@kamu.com
```

Skrip ini:
- memastikan DNS `nusantaratrips.singgi.my.id` sudah mengarah ke VPS ini,
- menyimpan cadangan konfigurasi Nginx & `.env` Nusantara di `/root/`,
- mengganti domain Nusantara ke subdomain, lalu memasang HTTPS untuknya,
- **mengembalikan semuanya seperti semula** bila HTTPS gagal.

Database, foto, dan akun dashboard Nusantara tidak disentuh. Dashboard-nya pindah ke `https://nusantaratrips.singgi.my.id/admin`.

## 4. Pasang profileku

```bash
sudo bash deploy/setup-vps.sh singgi.my.id email@kamu.com
```

Skrip ini memasang database `profileku`, file `.env`, Nginx, HTTPS, backup harian (02.45), dan membuat **akun dashboard pertama** dengan email yang kamu tulis. Password acaknya tampil di akhir dan tersimpan di `/root/profileku-akun-awal.txt`.

Lalu buka `https://singgi.my.id/admin`, login, ganti password, dan:
1. **Profil**: isi bio, email, link GitHub/LinkedIn/Instagram.
2. **Profil → Ilustrasi 3D**: unggah gambar 3D-mu (PNG/WebP berlatar transparan), misalnya versi yang sedang bekerja di depan komputer.
3. **Artikel**: periksa 3 draf yang sudah disiapkan, lalu terbitkan.
4. Hapus file `/root/profileku-akun-awal.txt`.

## Update di kemudian hari

```bash
cd ~/profileku && sudo bash deploy/perbarui.sh
```

Mengambil kode terbaru dari GitHub, membuat backup, lalu memasang ulang. Database, `.env`, dan foto tidak ditimpa; perubahan tabel dijalankan otomatis.

## Penting untuk Nusantara Trip

Bila suatu saat menjalankan ulang `setup-vps.sh` milik Nusantara, pakai subdomainnya:
`sudo bash deploy/setup-vps.sh nusantaratrips.singgi.my.id email@kamu.com`.
Jangan memakai `singgi.my.id` lagi, karena domain itu sekarang milik profileku.

## Lokasi penting

| Apa | Di mana |
|---|---|
| Kode aplikasi | `/var/www/profileku` |
| Konfigurasi + password database | `/var/www/profileku/.env` |
| Foto upload | `/var/www/profileku/public/uploads/` |
| Backup | `/var/www/profileku/writable/backup/` (panduan: `docs/BACKUP.md`) |
| Nginx | `/etc/nginx/sites-available/profileku` |
| PHP | `/etc/php/8.3/fpm/conf.d/99-profileku.ini` |
| Domain & email tersimpan | `/etc/profileku-deploy.conf` |

## Jika ada masalah

| Masalah | Cek |
|---|---|
| `setup-vps.sh` berhenti di langkah 0 | Domain masih dipakai Nusantara: jalankan langkah 3 dulu. |
| `pindah-nusantara.sh`: DNS belum ada | Tunggu A record `nusantaratrips` menyebar, lalu ulangi. |
| "502 Bad Gateway" | `systemctl restart php8.3-fpm` |
| Halaman error / putih | `/var/www/profileku/writable/logs/` dan `/var/log/nginx/error.log` |
| Unggah gambar gagal | `chown -R www-data:www-data /var/www/profileku/public/uploads` |
| Objek 3D tidak tampil | Browser tanpa WebGL: otomatis diganti kubus CSS (bukan error). |
