<?php if (! empty($pengaturan['logo'])): ?>
<img src="<?= base_url('uploads/logo/' . rawurlencode($pengaturan['logo'])) ?>" alt="" height="34" style="width:auto;max-width:120px">
<?php else: ?>
<svg width="34" height="34" viewBox="0 0 34 34" aria-hidden="true"><rect width="34" height="34" rx="10" fill="#4A2C1A"/><text x="17" y="23" text-anchor="middle" font-family="Anton,Impact,sans-serif" font-size="17" fill="#EFE6D8"><?= esc(mb_strtoupper(mb_substr((string) ($pengaturan['nama_situs'] ?? 'P'), 0, 1))) ?></text><circle cx="26.5" cy="24" r="2.2" fill="#D9822B"/></svg>
<?php endif ?>
