---
title: LWS — Pengujian dan Deploy
tags: [lws, testing, deployment]
updated: 2026-12-16
---
# Pengujian, konfigurasi, dan deploy

[[LWS - Mulai di Sini]] · [[LWS - Status Terkini]] · [[LWS - Peta Project]]

Dokumen ini dibaca bersama source. Audit dokumentasi 24 November tidak menjalankan test aplikasi, build, migration, atau deploy; hasil pengujian sebelumnya tetap historis.

## Instalasi baru vs update

Instalasi baru menggunakan database MySQL kosong dan `.env` baru. Ikuti README untuk composer install, npm ci, konfigurasi MySQL, key:generate, migrate, storage:link, build. Node untuk Vite terpasang: `^20.19.0 || >=22.12.0`; PHP project 8.4, periksa ekstensi dengan `composer check-platform-reqs`.

`php artisan migrate` tidak membuat rekening maupun admin. Seeder yang tersedia:

| Seeder | Perilaku |
|---|---|
| `DatabaseSeeder` | Memanggil AdminUserSeeder, membuat rekening bank contoh dan delapan transaksi contoh |
| `AdminUserSeeder` | updateOrCreate admin contoh; dapat mengganti password akun yang cocok |
| `DisbursementSeeder` | Membuat lima penyaluran contoh lewat factory; tidak dipanggil DatabaseSeeder |

Seeder untuk development saja kecuali secara khusus ditinjau pengguna. Jangan menyalin data contoh/rekening contoh atau mengulang seeder pada production. Akun admin production harus dikelola dengan credential milik pengguna, bukan password contoh yang ditulis di catatan.

## Konfigurasi tanpa rahasia

Nama variabel di bawah bukan nilai yang harus disalin mentah dari lokal ke server.

| Variabel/area | Arti dan pemeriksaan |
|---|---|
| `APP_ENV`, `APP_DEBUG`, `APP_URL` | Production: environment production, debug false, URL HTTPS domain yang benar |
| `APP_KEY` | Buat sekali pada instalasi baru; pertahankan saat deploy ulang; jangan catat nilainya |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL sesuai hosting; `.env.example` masih default SQLite, perlu penyesuaian lokal |
| `SESSION_DRIVER`, `SESSION_LIFETIME` | Default config database/120 menit; tabel sessions harus tersedia dan persisten |
| `SESSION_COOKIE`, `SESSION_DOMAIN`, `SESSION_PATH`, `SESSION_SECURE_COOKIE`, `SESSION_SAME_SITE` | Kesesuaian cookie/domain/HTTPS; cookie default diturunkan dari APP_NAME bila SESSION_COOKIE tidak diatur |
| `CACHE_STORE` | Default database; membutuhkan cache/cache_locks; lock checkout memerlukan store yang mendukung lock dan dibagi antarproses server |
| `QUEUE_CONNECTION` | Default database pada contoh; tabel jobs dkk tersedia, tetapi email saat ini tetap sinkron |
| `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Transport mengikuti `config/mail.php`; default log tidak mengirim SMTP sungguhan |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `MAIL_TO_ADMIN` | Pengirim dan penerima admin; penerima dipetakan ke `mail.admin_address` |
| Filesystem public | `storage/app/public` → symlink `public/storage`; URL menggunakan APP_URL + /storage |

Periksa nilai efektif melalui `php artisan config:show` pada key yang dibutuhkan. Jangan meminta output config database/mail lengkap yang dapat mengandung password. Setelah environment berubah, bangun ulang config cache sesuai proses deploy.

## Memilih pengujian

| Area | File |
|---|---|
| Dashboard/saldo/tahun | `tests/Feature/AdminDashboardYearlyDonationsTest.php` |
| Laporan publik/privasi/pencarian nama | `tests/Feature/PublicReportsTest.php` |
| CRUD/search/export/urutan penyaluran | `tests/Feature/DisbursementManagerTest.php` |
| Pencarian unit usaha | `tests/Feature/UnitUsahaReportSearchTest.php` |
| Checkout SPA/sesi/bukti/retry/log 419 | `tests/Feature/WakafCheckoutTest.php` |
| Nominal homepage | `tests/Feature/DonationAmountFormattingTest.php`, `tests/Unit/RupiahInput.test.mjs` |
| Pemulihan token frontend | `tests/Unit/WakafSession.test.mjs` |
| Form deferred, regresi lama | `tests/Feature/DonationFormNoBlurSyncTest.php` |
| Pemuatan tunggal Livewire | `tests/Feature/LivewireSingleLoadTest.php` |
| CRUD unit usaha, regresi lama | `tests/Feature/UnitUsahaReportManagerTest.php` |
| Pagination, SPA admin | `tests/Feature/PaginationTest.php`, `tests/Feature/AdminSpaNavigationTest.php` |

```bash
php artisan test --compact tests/Feature/WakafCheckoutTest.php tests/Feature/DonationAmountFormattingTest.php tests/Feature/LivewireSingleLoadTest.php tests/Feature/PublicReportsTest.php
node --test tests/Unit/WakafSession.test.mjs tests/Unit/RupiahInput.test.mjs
```

Untuk area lain pilih file yang relevan. Setelah perubahan PHP:

```bash
vendor/bin/pint --dirty --format agent
```

Untuk perubahan JavaScript/CSS/utility baru:

```bash
npm run build
```

Tidak perlu test baru untuk perubahan copy atau posisi saja. Jangan menjalankan seluruh suite pada database nyata atau mengklaim suite lulus dari hasil kelompok test tertentu.

### Batas setup test yang sudah ada

`phpunit.xml` memilih SQLite `:memory:`, session/cache array, mail array, queue sync. Test baru tertentu membuat schema dengan menjalankan migration eksplisit; migration enum khusus MySQL dilewati, dan WakafCheckoutTest mengubah kolom type pada schema test ke string. Test lama yang memakai DatabaseTransactions tidak otomatis membuat schema SQLite. Karena itu keberhasilan kelompok test baru tidak membuktikan semua test lama akan lulus pada database kosong.

Jangan mengganti DB_DATABASE production atau memakai RefreshDatabase pada database nyata untuk mengatasi kegagalan test. Periksa koneksi efektif dan pilih environment terisolasi. Keterbatasan ini dokumentasi kondisi saat ini, bukan klaim test suite sudah dibenahi.

## Deploy hosting yang sudah berisi data

Hosting pengguna memiliki terminal; tidak ada akses SSH/credential agent yang diasumsikan. Tidak ada bukti deploy terakhir dari catatan lokal saja.

1. Backup database dan storage upload, simpan versi kode sebelumnya. Pastikan backup dapat digunakan.
2. Jalankan `php artisan down` pada versi server yang masih bekerja sebelum mengganti source.
3. Deploy commit/kode dan seluruh `public/build` beserta manifest. Pertahankan `.env`, APP_KEY, `storage`, dan symlink upload server. Jangan menimpa database dengan salinan lokal.
4. Bila memakai Git, periksa git status; gunakan pull fast-forward setelah perubahan lokal ditangani. Jangan memakai reset --hard sebagai solusi otomatis.
5. Jalankan satu per satu dan berhenti bila gagal:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan migrate:status
```

Tinjau seluruh migration pending. Jika sudah ditinjau dan memang diperlukan:

```bash
php artisan migrate --force --no-interaction
```

Pembaruan checkout 16 November dan audit dokumentasi 24 November tidak menambah migration. Dua migration Penyaluran membuat tabel dan menambah tanggal nullable; status penerapannya harus dibaca dari server.

6. Setelah langkah sebelumnya berhasil:

```bash
php artisan optimize
```

Jika ada worker queue:work yang dikelola Supervisor/pengelola proses, jalankan `php artisan queue:restart`; command itu menghentikan worker setelah job aktif, bukan menyalakan proses sendiri. Email sinkron yang ada tidak memerlukan restart worker untuk bisa terkirim.

```bash
php artisan up
```

7. Periksa data lama, file bukti, admin, laporan publik, dan alur Wakaf → pembayaran → edit/upload. Jangan mengirim donasi sungguhan sebagai smoke test tanpa persetujuan. Siapkan pengujian terkontrol bila perlu memeriksa submit.

Jangan memakai fresh/refresh/reset/wipe, menjalankan seeder contoh, key:generate, atau composer setup untuk update server. Jika kode perlu dikembalikan, rollback kode/aset secara terencana; jangan otomatis rollback migration karena down() dapat menghapus data. Pemulihan database dari backup harus memperhitungkan transaksi baru sejak backup.

## Troubleshooting

| Gejala | Pemeriksaan |
|---|---|
| Page Expired/419 | Catat waktu dan request gagal; cari warning `Session/CSRF request rejected (419)`; periksa config session efektif/cookie dan persistensi sessions. Jangan mencatat token/cookie atau mematikan CSRF. Status bukti ada di [[LWS - Status Terkini]] |
| Draft pembayaran hilang | Draft hanya ada di sesi; session baru/hilang tidak dipulihkan hanya dengan UUID. Notice mengarahkan ke form |
| Nominal kehilangan titik | Periksa aset yang dimuat, helper rupiah-input, x-effect/input capture, dan deferred wire:model; jangan kembalikan formatter fokus/blur yang bersaing |
| CSS/JS gagal setelah deploy | Periksa manifest/aset cocok; `public/hot` stale dapat menunjuk dev server yang sudah mati |
| MySQL connection refused | Periksa layanan, host/port, koneksi efektif. Error lokal bukan bukti database hosting bermasalah |
| Email tidak diterima | Periksa transport efektif (log vs SMTP), MAIL_TO_ADMIN, konfigurasi provider dan log gagal send. Jangan langsung menyimpulkan queue worker penyebabnya |
| XLSX tampak kosong | Periksa data/filter status serta endpoint admin. Pencarian UI penyaluran/unit tidak memfilter ekspor |
| Warning bundel >500 KB | Build dapat tetap berhasil. Ini peringatan ukuran; jangan menaikkan batas sebagai klaim optimasi kinerja |


## Panduan push/pull update grafik — 16 Desember 2026

Update grafik ini siap untuk deploy manual: pemeriksaan browser lokal desktop/HP dan build berhasil. Tidak menambah migration, tidak mengubah dependency atau database. Status production belum diverifikasi. Jika hosting tertinggal beberapa commit, tinjau **seluruh selisih** dengan GitHub; jangan menganggap seluruh update tanpa migration hanya karena fitur grafik tidak menambah migration.

### A. Laptop: build, review, commit, push

Dari root project di laptop, jalankan satu per satu; berhenti jika ada error:

```bash
git status --short
git branch --show-current
node --test tests/Unit/ChartValues.test.mjs
npm run build
git diff --check
git diff --stat
```

Branch saat panduan dibuat adalah `main`. `public/build` dilacak Git dan harus ikut commit bersama manifest, aset baru serta penghapusan aset lama. Tidak perlu build lagi di hosting untuk alur ini.

Stage perubahan yang sudah diperiksa:

```bash
git add -A -- .gitignore README.md memory.md 'LWS - Keputusan Project.md' 'LWS - Mulai di Sini.md' 'LWS - Pengujian dan Deploy.md' 'LWS - Peta Project.md' 'LWS - Status Terkini.md' resources/js/app.js resources/js/chart-values.js resources/views/livewire/public-dashboard.blade.php tests/Unit/ChartValues.test.mjs public/build
git diff --cached --stat
git diff --cached --name-only
```

Periksa daftar staged: jangan ada `.env`, credential, dump database, file upload, atau `graphify-out`. Review perubahan lain yang sudah staged sebelumnya; jangan ikutkan yang tidak dimaksudkan. Lalu:

```bash
git commit -m "Show public dashboard chart values and improve mobile layout"
git push origin main
git rev-parse --short HEAD
```

Catat hash commit untuk dicocokkan dengan hosting. Panduan ini tidak menjalankan commit/push untuk pengguna.

### B. Hosting: pemeriksaan dan backup

Buka terminal cPanel/SSH, masuk **folder aplikasi yang berisi artisan**, bukan hanya folder public. Contoh berdasarkan nama folder terminal yang pernah dikirim pengguna:

```bash
cd ~/lwssyafaaturrasul
git status --short
git branch --show-current
git rev-parse HEAD
git fetch origin
git log --oneline HEAD..origin/main
git diff --name-status HEAD..origin/main
git diff HEAD..origin/main -- database/migrations composer.json composer.lock package.json package-lock.json
```

Sesuaikan path jika foldernya berbeda. Harus berada pada `main`, working tree bersih, dan perubahan dari GitHub sesuai harapan. Jika ada perubahan server atau branch berbeda/divergen, berhenti dan tinjau; jangan `reset --hard`, `clean`, atau memaksa overwrite.

Sebelum mengganti source: ekspor database hosting melalui phpMyAdmin/cPanel (SQL, semua tabel), backup `storage/app/public`/upload lain serta `.env` dan kode/aset saat ini ke lokasi privat di luar web root. Simpan hash versi lama dari `git rev-parse HEAD`. Lindungi backup karena dapat berisi data pribadi. Maintenance mode menahan akses biasa, bukan membatalkan request yang sudah berjalan; untuk snapshot konsisten lakukan backup final setelah akses dihentikan dan request aktif selesai.

### C. Hosting: terapkan update

Setelah backup siap dan selisih commit ditinjau:

```bash
php artisan down --no-interaction
```

Selesaikan backup final bila diperlukan, kemudian:

```bash
git pull --ff-only origin main
git rev-parse --short HEAD
```

Cocokkan hash dengan laptop. `--ff-only` menolak merge yang tidak sederhana; jika gagal, berhenti. Perubahan grafik ini tidak membutuhkan composer/npm di hosting karena dependency tidak berubah dan aset build ikut Git. Jika selisih commit ternyata mengubah `composer.lock`, jalankan `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction` dan `composer check-platform-reqs` sesuai kebutuhan versi tersebut, bukan `composer update`.

Periksa migration:

```bash
php artisan migrate:status --no-interaction
```

Untuk **update grafik ini saja**, tidak perlu menjalankan migrate. Jika ada migration pending dari commit lain, baca `up()`/`down()` terlebih dahulu dan pastikan backup tersedia. Setelah ditinjau, barulah:

```bash
php artisan migrate --force --no-interaction
```

Tidak semua migration aman hanya karena memakai `migrate`; migration yang menghapus/mengubah kolom tetap dapat merusak data. Jangan jalankan `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe`, `db:seed`, `key:generate`, atau `composer run setup` pada update hosting ini. Pertahankan `.env`, APP_KEY, database dan upload server.

Setelah semua langkah berhasil:

```bash
php artisan optimize --no-interaction
php artisan up --no-interaction
```

Jika benar-benar menjalankan worker queue yang dikelola process manager, jalankan `php artisan queue:restart --no-interaction` sebelum `up`. Untuk perubahan grafik saja tidak diperlukan. Jika ada error sebelum `up`, hentikan proses deploy dan tangani error; jangan membuka aplikasi yang belum siap.

### D. Setelah aplikasi dibuka

- Buka laporan publik di desktop dan HP; lakukan hard refresh jika perlu. Angka batang harus terlihat tanpa hover dan legenda unit usaha tidak terpotong. Geser grafik bulanan untuk melihat periode terakhir.
- Cocokkan total saldo, Wakaf, unit usaha dan penyaluran dengan nilai sebelum deploy. Periksa admin, tabel laporan dan file upload lama.
- Pastikan tidak ada error 500/404 aset; manifest harus cocok dengan seluruh file `public/build`. Jangan menyalin hanya satu file JS tanpa manifest/CSS.
- Update ini tidak membuktikan isu sesi/419 production terselesaikan.

Jika gagal, simpan pesan error dan gunakan backup kode/aset versi sebelumnya secara terencana; jangan rollback migration atau restore database secara otomatis. Restore database dapat menimpa transaksi baru setelah backup.
