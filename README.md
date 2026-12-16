# LWS Videcode

Platform Wakaf dan Donasi untuk Lembaga Wakaf Syafa'aturrasul. Transfer dilakukan manual, bukti pembayaran diunggah, lalu diverifikasi admin. Project juga mencatat pemasukan unit usaha, penyaluran dana, dan laporan publik.

Dokumentasi diselaraskan dengan kode lokal pada **24 November 2026**. Ini bukan konfirmasi versi yang sudah berjalan di hosting.

## Mulai membaca

Untuk AI, baca `AGENTS.md` lalu [Mulai di Sini](<LWS - Mulai di Sini.md>) dan [Status Terkini](<LWS - Status Terkini.md>). Lanjutkan sesuai kebutuhan:

| Dokumen | Isi |
|---|---|
| [Peta Project](<LWS - Peta Project.md>) | Route, file, alur, database, validasi, perhitungan, email |
| [Keputusan Project](<LWS - Keputusan Project.md>) | Penamaan UI, privasi, pola Livewire, batas implementasi |
| [Pengujian dan Deploy](<LWS - Pengujian dan Deploy.md>) | Instalasi, konfigurasi, test, deploy, troubleshooting |
| [memory.md](memory.md) | Riwayat perubahan; bukan acuan tunggal kondisi terkini |
| [GMAIL_SMTP_SETUP.md](GMAIL_SMTP_SETUP.md) | Panduan provider SMTP; cocokkan dengan konfigurasi mail saat ini |

Catatan `LWS - ...` mendukung wikilink Obsidian. Agent tanpa Obsidian dapat membaca file Markdown-nya langsung. Catatan tidak menggantikan pemeriksaan source.

## Fitur yang sudah ada

- **Wakaf di homepage**: isian → halaman pembayaran terpisah via SPA → upload bukti → pending → verifikasi admin. Draft tersimpan dalam sesi, bukan transaksi database sebelum bukti dikonfirmasi.
- **Donasi** (nama internal `Campaign`): daftar, detail, form donasi, progress dari transaksi approved, serta CRUD admin.
- **Penyaluran**: deskripsi, tanggal, kategori, nominal; CRUD, pencarian, nomor urut, pagination dan ekspor XLSX.
- **Unit usaha**: nama laporan/unit, tanggal, nominal, catatan; CRUD, pencarian dan ekspor XLSX.
- **Dashboard admin**: penerimaan approved, pemasukan unit usaha, total penyaluran, SALDO LWS, grafik bulanan/tahunan dan komposisi.
- **Dashboard publik** `/laporan`: grafik dan tabel baca saja. Tabel Wakaf approved menampilkan nama non-anonim, menyamarkan anonim menjadi Hamba Allah, dan tidak memuat telepon/bukti transfer/kode transaksi.
- **Pemulihan token Wakaf**: retry sekali khusus request Livewire Wakaf yang ditolak 419; bukan jaminan semua masalah sesi hosting teratasi.

Di UI publik, `Donation` disebut **Wakaf** dan `Campaign` disebut **Donasi**. Nama model, tabel dan URL `/kampanye` dipertahankan.

## Stack dan persyaratan

- Runtime project: PHP 8.4; constraint Composer PHP `^8.2`.
- Versi PHP package terpasang saat audit: Laravel 12.52.0, Livewire 4.1.4, Boost 2.10.4, PhpSpreadsheet 5.5.0, PHPUnit 11.5.53.
- JS: Tailwind 4, Vite 7, Chart.js 4; versi/rentang sumber di `package.json`, resolusi dependency di lockfile.
- Vite yang terpasang memerlukan Node `^20.19.0 || >=22.12.0`; periksa ulang engines bila dependency berubah.
- Database utama MySQL: migration perubahan enum memakai SQL khusus MySQL. Default SQLite pada `.env.example` tidak membuat seluruh migration kompatibel SQLite.
- Ekstensi PHP mengikuti `composer check-platform-reqs`; diperlukan dukungan database, ZIP dan gambar sesuai dependency.

## Instalasi lokal baru

Baca [panduan lengkap](<LWS - Pengujian dan Deploy.md>) terlebih dahulu, terutama tentang seeder.

```bash
composer install
npm ci
cp .env.example .env
```

Atur koneksi **database MySQL lokal baru**, mail lokal, serta URL lokal di `.env`, lalu:

```bash
php artisan key:generate --no-interaction
php artisan migrate --no-interaction
php artisan storage:link --no-interaction
npm run build
```

`key:generate` dan menyalin `.env` hanya untuk instalasi baru, bukan update production. Database kosong belum memiliki admin/rekening. `DatabaseSeeder` membuat data contoh, sedangkan `AdminUserSeeder` memakai akun/password contoh dan dapat mereset akun tersebut; jangan jalankan keduanya pada database production tanpa peninjauan.

```bash
composer run dev
```

Script dev juga menjalankan queue listener. **Email donasi saat ini dikirim sinkron** melalui `Mail::send()`; kedua Mailable tidak mengimplementasikan `ShouldQueue`. Listener tersebut bukan syarat untuk pengiriman email yang ada sekarang.

## Titik akses

| Halaman | Path |
|---|---|
| Homepage Wakaf | `/` |
| Pembayaran Wakaf per draft/sesi | `/wakaf/pembayaran/{draft}` |
| Edit draft Wakaf | `/wakaf/ubah/{draft}` |
| Daftar Donasi | `/kampanye` |
| Dashboard publik | `/laporan` |
| Tabel publik | `/laporan/data/{penyaluran,unit-usaha,donasi-umum}` |
| Login admin | `/admin/login` |
| Dashboard admin | `/admin/donations` |
| Penyaluran admin | `/admin/penyaluran` |
| Unit usaha admin | `/admin/unit-usaha` |

Notasi tiga section tabel publik di atas adalah pilihan nilai parameter, bukan satu URL literal. Route lengkap dan perlindungannya ada di [Peta Project](<LWS - Peta Project.md>) dan `routes/web.php`.

## Pemeriksaan sebelum perubahan

```bash
git status --short
composer show --direct
php artisan route:list --except-vendor
```

Jalankan test yang relevan dan `vendor/bin/pint --dirty --format agent` setelah perubahan PHP. Lakukan `npm run build` untuk perubahan aset frontend. Batas dan setup test SQLite dijelaskan di [Pengujian dan Deploy](<LWS - Pengujian dan Deploy.md>).

## Production

Backup database dan file upload sebelum deploy. Pertahankan `.env`, `APP_KEY`, `storage`, dan tautan storage server. Jangan mengimpor database lokal, menjalankan seeder contoh, atau memakai `migrate:fresh`/`refresh`/`reset`/`db:wipe` sebagai cara update. Ikuti [langkah deploy](<LWS - Pengujian dan Deploy.md>).

Masalah Page Expired hosting masih memerlukan konfirmasi setelah deploy; baca bukti dan langkah investigasi di [Status Terkini](<LWS - Status Terkini.md>).
