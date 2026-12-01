# profileku

Website profil pribadi untuk **singgi.my.id**: memperkenalkan diri, menampilkan aplikasi yang sudah dibuat, dan berbagi artikel (berita, tutorial, catatan dev). Semua isi diatur dari dashboard.

Dibangun di atas CodeIgniter 4, memakai ulang fondasi dashboard Nusantara Trip (login + 2FA, peran akses, audit trail, backup).

## Fitur

**Website publik**
- Hero dengan tipografi raksasa yang muncul per huruf, bergeser saat digulir, dan bereaksi saat disentuh kursor.
- Objek 3D (Three.js): kubus kaca dan tuts keyboard yang melayang, mengikuti kursor, berputar saat digulir, dan memantul saat diklik. Bila browser tanpa WebGL, otomatis diganti kubus CSS.
- Ilustrasi 3D yang miring mengikuti kursor, pita keahlian berjalan yang condong mengikuti kecepatan gulir, dan judul kontak yang terisi warna saat digulir.
- Halaman `/proyek`, `/proyek/{slug}`, `/artikel` (filter kategori), `/artikel/{slug}`, `sitemap.xml`.
- Form kontak dengan honeypot dan batas 3 pesan per 10 menit per IP.
- Menghormati pengaturan *kurangi gerakan* di perangkat pengunjung.

**Dashboard `/admin`**
- **Profil**: nama, sapaan & 3 kata besar hero, bio, keahlian, kontak, media sosial, dan unggah ilustrasi 3D (PNG/WebP transparan).
- **Proyek**: screenshot, cerita, fitur, teknologi, link demo/repo, status, warna kartu, unggulan.
- **Artikel**: editor WYSIWYG, kategori, kaitan ke proyek, draf/terbit/terjadwal.
- **Pesan masuk** dari form kontak.
- Akun & peran (Pemilik, Editor, Penulis), Keamanan & 2FA, Audit trail, Backup.

## Deploy ke VPS

Lihat **[deploy/PANDUAN-VPS.md](deploy/PANDUAN-VPS.md)**. Ringkasnya:

```bash
git clone https://github.com/AditSing/profileku.git ~/profileku && cd ~/profileku
sudo bash deploy/pindah-nusantara.sh nusantaratrips.singgi.my.id email@kamu.com   # sekali saja
sudo bash deploy/setup-vps.sh singgi.my.id email@kamu.com
```

Update berikutnya: `cd ~/profileku && sudo bash deploy/perbarui.sh`.

## Mencoba di komputer sendiri

```bash
cp .env.contoh .env          # isi database, CI_ENVIRONMENT = development, app.baseURL = 'http://localhost:8080/'
php spark migrate --all
php spark db:seed DataAwal   # menampilkan email & password admin awal
php spark serve
```

## Mengubah objek 3D

Sumber ada di `resources/3d/hero3d.js` (susunan objek di konstanta `ADEGAN`). Setelah diubah:

```bash
cd resources/3d && npm install && npm run build   # menulis public/assets/hero3d.min.js
```

## Struktur penting

| Bagian | Lokasi |
|---|---|
| Halaman publik | `app/Controllers/Home.php`, `app/Views/situs/` |
| Gaya & animasi | `public/assets/situs.css`, `public/assets/situs.js` |
| Objek 3D | `resources/3d/hero3d.js` → `public/assets/hero3d.min.js` |
| Dashboard | `app/Controllers/Admin/`, `app/Views/admin/` |
| Skema database | `app/Database/Migrations/` |
| Deploy | `deploy/` |

CodeIgniter 4 dan Three.js berlisensi MIT (lihat `LICENSE` dan komentar lisensi di `public/assets/hero3d.min.js`).
