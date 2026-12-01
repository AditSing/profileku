# Deploy profileku ke VPS

Hasil akhirnya di VPS yang sama:

| Alamat | Isi | Folder | Database |
|---|---|---|---|
| `https://singgi.my.id` | profileku (website profil) | `/var/www/profileku` | `profileku` |
| `https://nusantaratrips.singgi.my.id` | Nusantara Trip | `/var/www/nusantara-ci` | `nusantara` |

## Satu perintah untuk semuanya

Dari folder hasil `git clone` (misalnya `/home/yogi/project/profileku`):

```bash
sudo bash deploy/setup-vps.sh singgi.my.id email@kamu.com
```

Perintah yang sama dipakai untuk **pasang pertama kali** dan **update**. Skrip ini:
1. mengambil kode terbaru dari GitHub (`git pull`),
2. membuat backup bila aplikasi sudah terpasang,
3. memasang/memperbarui Nginx, PHP, MariaDB, struktur database, HTTPS, firewall, dan backup harian (02.45).

Database, `.env`, dan foto yang sudah di-upload tidak pernah ditimpa. Setelah dijalankan sekali, domain & email diingat, jadi berikutnya cukup `sudo bash deploy/setup-vps.sh`.

## Login dashboard pertama

Saat pertama kali dipasang, skrip membuat akun dengan email yang kamu tulis dan password acak:

```bash
sudo cat /root/profileku-akun-awal.txt
```

Login di `https://singgi.my.id/admin`, ganti password, lalu hapus file tersebut.

Lupa password? Buat password baru dari VPS:

```bash
HASH=$(php -r 'echo password_hash("PasswordBaruKamu123", PASSWORD_DEFAULT);')
sudo mariadb profileku -e "UPDATE users SET password_hash='$HASH', harus_ganti_pw=1 WHERE email='email@kamu.com';"
```

## Nusantara Trip

Nusantara Trip sudah dipindah ke `nusantaratrips.singgi.my.id`. Bila menjalankan ulang `setup-vps.sh` milik Nusantara, pakai subdomainnya, bukan `singgi.my.id`.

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
| Berhenti di langkah 0 | Domain masih dipakai situs lain di Nginx. |
| Peringatan "connection is not private" | Jalankan ulang skrip dengan email agar HTTPS terpasang. |
| "502 Bad Gateway" | `systemctl restart php8.3-fpm` |
| Halaman error / putih | `/var/www/profileku/writable/logs/` dan `/var/log/nginx/error.log` |
| Unggah gambar gagal | `chown -R www-data:www-data /var/www/profileku/public/uploads` |
