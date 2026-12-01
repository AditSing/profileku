# Panduan backup profileku

Backup berisi **seluruh database** (konten, akun, pengaturan) dan **semua foto** di `public/uploads`, dalam satu file `.zip`.
File `.env` (password database) sengaja tidak ikut: server baru membuat `.env` sendiri.

## 1. Backup otomatis (sudah jalan sendiri)

Setelah `setup-vps.sh` dijalankan, server membuat backup **setiap hari pukul 02.45** ke:

```
/var/www/profileku/writable/backup/profileku-YYYYMMDD-HHMMSS-otomatis.zip
```

14 backup otomatis terakhir disimpan; yang lebih lama dihapus sendiri. Statusnya terlihat di **Dashboard → Pengaturan → Backup**: bila backup otomatis tidak berjalan lebih dari 36 jam, muncul peringatan kuning.

Cek dari server:

```
ls -lh /var/www/profileku/writable/backup/
tail /var/www/profileku/writable/logs/backup.log
cat /etc/cron.d/profileku-backup
```

## 2. Backup manual

- **Dashboard → Backup → Buat backup sekarang.** Pakai sebelum perubahan besar, misalnya mengganti banyak destinasi atau tema.
- Atau dari server: `cd /var/www/profileku && sudo -u www-data php spark backup:buat`

Backup manual tidak dihapus otomatis; hapus sendiri yang sudah tidak perlu.

## 3. Simpan salinan di luar server (penting)

Backup yang hanya ada di VPS ikut hilang bila VPS rusak atau terhapus. Pilih salah satu:

**A. Unduh manual (paling mudah).** Seminggu sekali buka Dashboard → Backup → **Unduh**, lalu simpan file `.zip` ke laptop atau unggah ke Google Drive.

**B. Otomatis ke Google Drive dengan rclone (sekali atur).** Jalankan di VPS:

```
sudo apt install -y rclone
sudo rclone config
```

Di wizard: `n` (new remote) → nama **`gdrive`** → pilih **Google Drive** → client id & secret kosongkan → scope `1` (full) → lanjutkan default → *Use auto config?* jawab **`n`**. Wizard akan menampilkan perintah `rclone authorize "drive" "..."`: jalankan perintah itu di laptop yang sudah terpasang rclone, login Google, lalu tempel kode hasilnya kembali ke VPS. Setelah selesai:

```
cd ~/profileku && sudo bash deploy/setup-vps.sh
```

Skrip mendeteksi remote `gdrive` dan menambah jadwal salin **setiap 03.15** ke folder `backup-profileku` di Google Drive. Uji sekali: `sudo rclone ls gdrive:backup-profileku`.

## 4. Memulihkan (restore)

Memulihkan **mengganti seluruh database** dengan isi backup. Keadaan sekarang otomatis dibackup dulu (`…-sebelum-pulih.zip`), jadi bisa dibatalkan dengan memulihkan file itu.

**Di server yang sama:**

```
cd /var/www/profileku
sudo -u www-data php spark backup:pulihkan                 # tampilkan daftar backup
sudo -u www-data php spark backup:pulihkan profileku-20261201-023000-otomatis.zip
```

**Dari file yang diunduh (mis. server baru):**

1. Siapkan server baru dengan `setup-vps.sh` seperti biasa.
2. Unggah file backup: `scp profileku-....zip user@IP-VPS:/tmp/`
3. Pulihkan lalu samakan struktur database:

```
cd /var/www/profileku
sudo -u www-data php spark backup:pulihkan /tmp/profileku-....zip
sudo -u www-data php spark migrate
```

Akun, password, konten, dan foto kembali seperti saat backup dibuat.

> **2FA di server baru.** Kunci Google Authenticator tersimpan terenkripsi dengan `encryption.key` dari file `.env` server lama. Salin baris `encryption.key = ...` itu ke `.env` server baru (simpan baris ini di tempat aman, misalnya password manager). Kalau baris itu hilang, 2FA tidak bisa dibaca: reset dengan `sudo -u www-data php spark keamanan:darurat --reset-2fa email@contoh.com`, lalu pasang ulang di Akun saya. Secret reCAPTCHA juga perlu disimpan ulang di menu Keamanan.

## Mematikan backup otomatis

Di menu **Backup** ada saklar *Backup otomatis harian*. Saat dimatikan, jadwal 02.45 tetap berjalan tapi langsung melewati pembuatan backup. Backup manual tetap bisa dibuat kapan saja.

## 5. Keamanan file backup

- File backup berisi data akun (password tersimpan sebagai hash, bukan teks asli). Simpan di tempat aman, jangan dibagikan.
- Di server, folder `writable/backup` tidak bisa dibuka dari internet, hanya oleh akun **Pemilik** lewat dashboard.
- Folder ini diabaikan git (`.gitignore`), jadi backup tidak pernah ikut ter-push ke GitHub.
- Uji pemulihan sesekali (misalnya 3 bulan sekali) di server percobaan, agar yakin backup bisa dipakai.
