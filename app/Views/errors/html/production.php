<?php
$kode  = (int) http_response_code();
$kode  = $kode >= 400 ? $kode : 500;
$daftar = [
    403 => ['Akses ditolak', 'Sesi Anda mungkin sudah berakhir. Muat ulang halaman lalu coba lagi.'],
    405 => ['Permintaan tidak diizinkan', 'Silakan kembali ke beranda dan coba lagi.'],
    429 => ['Terlalu banyak permintaan', 'Tunggu sebentar, lalu coba lagi.'],
    503 => ['Sedang dalam perawatan', 'Website sedang diperbarui. Silakan kembali beberapa menit lagi.'],
];
[$judul, $pesan] = $daftar[$kode] ?? ['Sedang ada gangguan', 'Maaf, terjadi kesalahan di server kami. Silakan coba lagi dalam beberapa saat.'];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= $judul ?></title>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="icon" href="/favicon.ico" sizes="any">
<style>*{box-sizing:border-box}html,body{height:100%}body{margin:0;font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;background:#0e2a47 radial-gradient(1200px 600px at 80% -10%,#2f6fb2 0,transparent 60%);color:#fff;display:grid;place-items:center;padding:24px}main{max-width:520px;text-align:center}.mark{width:76px;height:76px;margin:0 auto 28px;border-radius:22px;background:#fff;display:grid;place-items:center}.kode{font-size:clamp(72px,18vw,120px);font-weight:800;line-height:1;letter-spacing:-2px;color:#f5a524;margin:0}h1{font-size:26px;margin:12px 0 10px}p{margin:0 0 30px;color:#c4d3e3;line-height:1.6}a{display:inline-flex;align-items:center;gap:8px;padding:14px 26px;border-radius:999px;background:#f5a524;color:#0e2a47;font-weight:700;text-decoration:none}a:hover{background:#ffb83d}a.dua{background:transparent;color:#fff;border:1px solid rgba(255,255,255,.4);margin-left:8px}</style>
</head>
<body>
<main>
  <div class="mark"><svg width="44" height="44" viewBox="0 0 34 34" aria-hidden="true"><path d="M3 22 Q10 6 26 6 Q20 10 19 16 Q26 14 31 18 Q22 20 16 28 Q12 22 3 22Z" fill="#f5a524"/><circle cx="23" cy="10" r="1.6" fill="#0e2a47"/></svg></div>
  <p class="kode"><?= $kode ?></p>
  <h1><?= $judul ?></h1>
  <p><?= $pesan ?></p>
  <a href="/">Kembali ke beranda</a><a class="dua" href="javascript:history.back()">Kembali</a>
</main>
</body>
</html>
