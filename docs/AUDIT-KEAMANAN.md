# Audit keamanan profileku

Tanggal: 1 Desember 2026 · Cakupan: kode di repositori ini (website publik, dashboard `/admin`, konfigurasi Nginx/PHP, skrip deploy).

Metode: membaca kode, menguji di server lokal dengan serangan nyata (XSS, CSRF, upload file palsu, akses tanpa login), dan memeriksa konfigurasi server.

## Ringkasan

| Area | Status | Catatan |
|---|---|---|
| Login & sesi | ✅ Baik, diperkuat | Hash bcrypt, regenerasi sesi saat login, logout via POST, wajib ganti password awal |
| Tebak password (brute force) | ✅ Diperkuat | Batas per IP (5/menit) + **baru**: per akun (20/jam) + batas Nginx (10/menit) |
| Tebak email terdaftar | ✅ **Diperbaiki** | Waktu respons kini sama untuk email ada/tidak ada |
| Hak akses dashboard | ✅ Baik | Semua rute `/admin` lewat filter login; auto-routing mati (diuji: `index.php/`, `../`, huruf besar) |
| CSRF | ✅ Baik | Token wajib di semua POST (diuji: POST tanpa token → 403) |
| XSS (teks biasa) | ✅ Baik | Semua keluaran memakai `esc()`; data ke JavaScript pakai `JSON_HEX_*` dan `textContent` |
| XSS (isi News / WYSIWYG) | ✅ **Baru, aman** | Pembersih HTML daftar-putih di server, dijalankan saat simpan **dan** saat tampil |
| Upload file | ✅ Baik | Validasi tipe & ukuran, **semua gambar dibuat ulang lewat GD** (kode tersisip ikut hilang, EXIF/lokasi terhapus), nama acak, Nginx menolak skrip di `/uploads` |
| SSRF (unduh foto dari link) | ✅ Baik | Hanya HTTPS, hanya host Unsplash/Pexels di setiap redirect, tanpa port/user, batas 15 MB |
| SQL injection | ✅ Baik | Query Builder dengan parameter; input angka di-cast `(int)` |
| Header keamanan | ✅ **Ditambah** | HSTS, Permissions-Policy, CSP (`frame-ancestors`, `object-src`, `base-uri`, `form-action`) |
| Cookie | ✅ **Diperbaiki** | `cookie.secure = true` otomatis saat HTTPS aktif; HttpOnly & SameSite=Lax |
| PHP | ✅ **Diperkuat** | `disable_functions` untuk fungsi perintah sistem, `expose_php Off`, `allow_url_include Off` |
| Input aneh | ✅ **Ditambah** | Filter `invalidchars` menolak UTF-8 rusak & karakter kontrol |
| Analytics | ✅ Baik | ID GTM divalidasi pola `GTM-XXXX`; pratinjau admin tidak memuat GTM |

## Temuan & perbaikan

### 1. Tebak email lewat waktu respons (sedang) → diperbaiki
Sebelumnya, `password_verify` hanya dijalankan bila email terdaftar, sehingga email yang tidak ada dijawab lebih cepat. Penyerang bisa mengukur waktu untuk menebak email admin. Kini selalu dijalankan terhadap hash pengganti.

### 2. Brute force terdistribusi (sedang) → diperbaiki
Batas lama hanya per IP. Penyerang dengan banyak IP bisa menebak password satu akun tanpa henti. Ditambah batas **20 percobaan per jam per akun**, plus `limit_req` di Nginx untuk `/admin/login`. Setiap login gagal dicatat di `writable/logs` (email + IP) untuk dipantau.

### 3. Cookie sesi tanpa flag Secure (sedang) → diperbaiki
`Config\Cookie::$secure` bernilai `false`. Skrip deploy kini menambahkan `cookie.secure = true` ke `.env` begitu sertifikat HTTPS terpasang.

### 4. Header keamanan belum lengkap (rendah) → diperbaiki
Ditambah: `Strict-Transport-Security`, `Permissions-Policy`, dan `Content-Security-Policy` terbatas. CSP sengaja belum membatasi `script-src` karena halaman memakai skrip inline dan GTM; lihat rekomendasi.

### 5. Konten WYSIWYG (fitur baru) → dirancang aman
`App\Libraries\BersihHtml` memakai daftar putih tag/atribut. Diuji dengan: `<script>`, `onerror`, `javascript:` (termasuk disamarkan `java&#x0A;script:` dan huruf besar), `data:`, `//domain-lain`, `<svg>`/`<math>`, trik `<noscript>`, iframe dari situs lain, `style=`. Semua dibuang. Gambar hanya boleh dari `/uploads/berita/`, video hanya YouTube/Vimeo dengan iframe ber-`sandbox`. Tautan keluar diberi `rel="noopener noreferrer nofollow"`.

### 6. Pengerasan PHP & Nginx (rendah) → ditambah
`disable_functions` (exec, system, shell_exec, dll.) membatasi dampak bila suatu saat ada celah eksekusi kode. Nginx juga menolak akses ke folder aplikasi (`/app`, `/system`, `/writable`, …) sebagai jaring pengaman.

## Rekomendasi (belum dikerjakan)

1. ~~Peran akun~~ → **sudah dibuat** (1 Des 2026): Pemilik / Editor / Penulis + peran kustom. Tim & akun, peran, dan Backup khusus Pemilik; akses diperiksa ulang di setiap permintaan; akun bisa dinonaktifkan dan sesinya langsung putus; selalu ada minimal satu Pemilik aktif.
2. ~~Verifikasi dua langkah (2FA)~~ → **sudah dibuat**: Google Authenticator (TOTP) + 10 kode cadangan, bisa diwajibkan untuk Pemilik atau semua akun (menu Keamanan & 2FA). Kunci 2FA disimpan terenkripsi (`encryption.key` di `.env`). Ditambah reCAPTCHA v2 di halaman login (aktif hanya setelah kunci lolos uji) dan **audit trail** khusus Pemilik: login, login gagal, logout, setiap tombol aksi beserta nilai sebelum/sesudah, IP dan user agent.
   Jalan keluar bila terkunci: `php spark keamanan:darurat --recaptcha-mati` atau `--reset-2fa email@contoh.com`.
3. ~~Backup otomatis~~ → **sudah dibuat**: harian 02.30, 14 terakhir disimpan, unduh dari dashboard, opsional salin ke Google Drive (lihat `docs/BACKUP.md`). Simpan salinan di luar VPS.
4. **CSP penuh** (`script-src` dengan nonce) setelah skrip inline dipindah ke file terpisah.
5. **Cek berkala**: `CI_ENVIRONMENT = production` di `.env` server, update CodeIgniter (saat audit: 4.7.6) dan paket Ubuntu (`unattended-upgrades`).
6. Pantau menu **Audit trail** (filter "Login gagal") untuk percobaan berulang; pertimbangkan **fail2ban** untuk SSH.

## Cara menerapkan di server

```
cd ~/travel && git pull && sudo bash deploy/setup-vps.sh singgi.my.id emailkamu@contoh.com
```

Skrip menyalin konfigurasi Nginx & PHP terbaru, menambahkan `cookie.secure`, lalu me-restart layanan. Setelah itu cek header di https://securityheaders.com.
