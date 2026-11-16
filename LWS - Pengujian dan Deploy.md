---
title: LWS — Pengujian dan Deploy
tags: [lws, testing, deployment]
updated: 2026-11-16
---
# Pengujian dan Deploy

[[LWS - Mulai di Sini]] · [[LWS - Status Terkini]] · [[LWS - Peta Project]]

## Memilih pengujian

| Perubahan | Test relevan |
|---|---|
| Dashboard/angka tahunan/saldo | `tests/Feature/AdminDashboardYearlyDonationsTest.php` |
| Laporan publik/privasi/pencarian nama | `tests/Feature/PublicReportsTest.php` |
| CRUD/search/export/urutan penyaluran | `tests/Feature/DisbursementManagerTest.php` |
| Pencarian unit usaha | `tests/Feature/UnitUsahaReportSearchTest.php` |
| Format nominal homepage | `tests/Feature/DonationAmountFormattingTest.php`, `tests/Unit/RupiahInput.test.mjs` |
| Interaksi form lama | `tests/Feature/DonationFormNoBlurSyncTest.php` |
| Pemuatan tunggal Livewire | `tests/Feature/LivewireSingleLoadTest.php` |

```bash
php artisan test --compact tests/Feature/PublicReportsTest.php
node --test tests/Unit/RupiahInput.test.mjs
vendor/bin/pint --dirty --format agent
npm run build
```

Jalankan test yang relevan, bukan semua tanpa kebutuhan. Jangan mengklaim test lulus hanya berdasarkan catatan lama. Pure copy/posisi tidak memerlukan test baru.

`phpunit.xml` memakai SQLite in-memory; beberapa test lama memakai DatabaseTransactions dan mengasumsikan schema tersedia. Test baru tertentu menjalankan migration secara eksplisit, melewati migration enum MySQL historis. Periksa koneksi efektif sebelum mengubah setup test; jangan memakai RefreshDatabase pada database nyata.

## Deploy hosting pengguna

- Hosting pengguna memiliki terminal; bukan Laravel Cloud yang telah dikonfirmasi. Jangan menganggap ada SSH/credential yang tersedia untuk agent.
- Backup database dan storage upload; pertahankan `.env`, APP_KEY dan data server.
- Deploy source dan hasil build `public/build`, termasuk manifest. `public/hot` stale dapat membuat browser mengarah ke dev server yang mati.
- Periksa `php artisan migrate:status` sebelum migrate; pending migration lain harus ditinjau.
- Dua migration Penyaluran membuat tabel dan menambah tanggal nullable; status di server harus dicek, jangan disimpulkan dari lokal.
- Jangan menjalankan fresh/refresh/reset/wipe pada production. Jangan menjalankan seeder contoh tanpa permintaan.
- Setelah kode/dependency yang sesuai terpasang: migration yang ditinjau, optimize, restart worker jika dikelola process manager, lalu keluar maintenance.
- `queue:restart` meminta worker berhenti setelah pekerjaan aktif selesai; Supervisor/pengelola proses harus menyalakannya lagi.
- Masalah Page Expired tetap terbuka: [[LWS - Status Terkini]].

Tidak ada deploy atau pengujian aplikasi baru yang dilakukan dalam pekerjaan penataan Obsidian ini.


## Pengujian checkout SPA

- `php artisan test --compact tests/Feature/WakafCheckoutTest.php tests/Feature/DonationAmountFormattingTest.php tests/Feature/LivewireSingleLoadTest.php tests/Feature/PublicReportsTest.php`
- `node --test tests/Unit/WakafSession.test.mjs tests/Unit/RupiahInput.test.mjs`
- Pengujian mencakup draft per sesi, navigasi SPA, refresh, edit kembali, bukti wajib, canonical amount, submit idempotent, token GET no-store, log 419 tanpa data pribadi, serta pemulihan token yang dibatasi satu percobaan.
- Deploy checkout terbaru tidak memerlukan migration; hasil build harus ikut karena recovery JavaScript baru.
