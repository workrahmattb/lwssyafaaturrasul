---
title: LWS — Peta Project
tags: [lws, architecture]
updated: 2026-11-24
---
# Peta Project

[[LWS - Mulai di Sini]] · [[LWS - Keputusan Project]] · [[LWS - Pengujian dan Deploy]]

## Stack

Laravel 12, Livewire 4, Alpine yang dibundel Livewire, Tailwind 4, Vite, MySQL, Chart.js, PhpSpreadsheet. Laravel Boost tersedia. Versi persis harus diperiksa dari Composer/package.json sebelum memakai API.

## Route dan file utama

| Area | Route/path | File utama |
|---|---|---|
| Homepage wakaf | `/`, `donation` | `app/Livewire/DonationFlow.php`, `resources/views/livewire/donation-flow.blade.php`, `resources/views/donation.blade.php` |
| Donasi (nama internal Campaign) | `/kampanye`, `/kampanye/{slug}`, `/kampanye/{slug}/donasi` | `CampaignList`, `CampaignDetail`, `CampaignDonate` di `app/Livewire/` |
| Dashboard admin | `/admin/donations` | `app/Livewire/AdminDashboard.php`, view `livewire/admin/dashboard` |
| Data grafik bersama | Dipakai kedua dashboard | `app/DashboardReportData.php` |
| Dashboard publik | `/laporan`, `reports.dashboard` | `PublicDashboard`, view `livewire/public-dashboard` |
| Tabel publik | `/laporan/data/{section}`, `reports.table` | `PublicReportTable`, view `livewire/public-report-table` |
| Penyaluran admin | `/admin/penyaluran` | `app/Livewire/Admin/DisbursementManager.php`, model `Disbursement` |
| Unit usaha admin | `/admin/unit-usaha` | `app/Livewire/Admin/UnitUsahaReportManager.php`, model `UnitUsahaReport` |
| Wakaf/donasi umum admin | `/admin/manage` | `app/Livewire/Admin/DonationManager.php`, model `Donation` |
| CRUD Donasi | `/admin/campaigns` | `app/Livewire/Admin/CampaignManager.php`, model `Campaign` |
| Verifikasi Donasi | `/admin/campaign-donation` | `CampaignDonationManager`, model `CampaignDonation` |
| Excel | `/admin/export/*` | `app/Http/Controllers/Admin/ExportController.php` |
| Formatter nominal homepage | Dipanggil melalui Alpine | `resources/js/rupiah-input.js`, diimpor `resources/js/app.js` |

File PHP/Blade di atas dibaca dari filesystem saat bekerja; catatan ini bukan salinan kode.

## Sumber angka dashboard

- Total terkumpul = `Donation.amount` approved + `CampaignDonation.amount` approved.
- Unit usaha = seluruh `UnitUsahaReport.jumlah_uang`.
- Penyaluran = seluruh `Disbursement.amount`, termasuk tanggal kosong.
- SALDO LWS = total terkumpul + unit usaha − penyaluran, boleh negatif.
- Grafik tahunan mulai 2024 sampai tahun berjalan, tahun kosong nol.
- Grafik wakaf/donasi menggunakan `created_at`; unit usaha memakai `tanggal`; penyaluran memakai `disbursed_at`.
- Grafik bulanan unit usaha khusus nama **Hasil Keuntungan SR Bakery**. Grafik tahunan unit usaha mencakup semua unit.
- Mode publik pada `DashboardReportData` memfilter komposisi kategori ke approved. Mode admin mempertahankan perilaku kategori yang sudah ada; jangan menyatakan semua angka komposisi kedua dashboard selalu identik.

## Alur dan tabel

- Kelola Donasi Umum (`DonationManager`) memiliki edit pada tabel desktop/kartu HP: nama, WhatsApp opsional (data lama boleh kosong), kategori, nominal minimal Rp1.000 (maksimum 2 desimal), bank, anonim dan tanggal donasi. Form popup modal memakai Livewire, nominal memakai titik ribuan/koma desimal. ID edit Locked dan boot memeriksa admin; status, trx_id dan bukti transfer tidak diubah oleh saveEdit. Tanggal created_at dapat diedit; jam/menit/detik lama tetap dipertahankan. Perubahan nominal/kategori donasi approved tercermin pada laporan/dashboard setelah dimuat ulang.

- Form wakaf: isi data → rekening/upload bukti → sukses/pending → verifikasi admin.
- Progress Campaign dihitung dari donasi approved melalui accessor; approve/reject manager hanya mengubah status, tidak increment/decrement `raised_amount`/`donor_count`.
- Penyaluran: `description`, `amount`, `type`, `disbursed_at`; tanggal wajib di form namun nullable untuk data lama. Urut tanggal terbaru, null terakhir, ID sebagai pengurut tanggal sama. Nomor berlanjut antarhalaman.
- Pencarian penyaluran berdasarkan deskripsi; unit usaha berdasarkan nama/catatan. Pencarian mengembalikan pagination ke halaman pertama.
- Section tabel publik hanya `penyaluran`, `unit-usaha`, `donasi-umum`; lihat aturan privasi di [[LWS - Keputusan Project]].

Popup Tambah/Edit Laporan Unit Usaha menggunakan native dialog dengan tampilan yang sama seperti Edit Donasi Umum; action create/update dan field tidak berubah.

## Tampilan dashboard

Urutan laporan: **Unit Usaha di atas Penyaluran**. Grafik donat penyaluran dihapus; grafik batang tahunan tiga kategori tetap ada. Grafik komposisi donasi dan unit usaha tetap ada.

Dashboard publik menampilkan nominal ringkas langsung pada batang (nol tidak dilabeli), dengan font 9–11 px dan area geser horizontal saat padat. Nominal grafik donat ada pada legenda; tooltip nominal lengkap tetap aktif. Tinggi grafik donat unit usaha mengikuti jumlah item pada HP untuk mencegah legenda terpotong, sedangkan desktop tetap h-64. Wadah grafik batang dapat difokuskan dengan keyboard dan menyertakan petunjuk geser. Implementasi: `resources/js/chart-values.js`, didaftarkan di `app.js`, diaktifkan hanya melalui `data-show-values` pada canvas view publik.


## Checkout Wakaf terpisah (16 November)

- `wakaf.payment`: `/wakaf/pembayaran/{draft}`; `wakaf.edit`: `/wakaf/ubah/{draft}`. Keduanya memakai DonationFlow yang sama, layout `components.layouts.wakaf`.
- Draft disimpan di `wakaf.drafts.{UUID}` dalam sesi, berisi isian + trx_id, lalu donation_id setelah submit. Route UUID tidak cukup untuk mengakses draft tanpa sesi pemiliknya.
- `wakaf.session`: GET `/wakaf/sesi`, controller `WakafSessionController`; digunakan pemulihan token frontend di `resources/js/wakaf-session.js`.
- Home layout donation kini menampilkan `$slot`. Step pembayaran/sukses tetap memakai bagian view donation-flow yang sama pada layout terpisah.

## Referensi route lengkap

Sumber: `routes/web.php` dan `php artisan route:list --except-vendor`. Semua berada dalam middleware web/session/CSRF. HEAD tersedia untuk GET.

| Method | Path | Nama route | Akses |
|---|---|---|---|
| GET | `/` | `donation` | Publik |
| GET | `/kampanye` | `campaigns.index` | Publik |
| GET | `/kampanye/{slug}` | `campaigns.detail` | Publik |
| GET | `/kampanye/{slug}/donasi` | `campaigns.donate` | Publik |
| GET | `/laporan` | `reports.dashboard` | Publik, baca saja |
| GET | `/laporan/data/{section}` | `reports.table` | Publik; tiga section yang diizinkan |
| GET | `/wakaf/sesi` | `wakaf.session` | Publik, throttle 60/menit, no-store |
| GET | `/wakaf/pembayaran/{draft}` | `wakaf.payment` | UUID dan draft milik sesi |
| GET | `/wakaf/ubah/{draft}` | `wakaf.edit` | UUID dan draft milik sesi |
| GET | `/admin/login` | `admin.login` | Publik |
| POST | `/admin/login` | `admin.login.post` | Validasi kredensial/admin |
| POST | `/admin/logout` | `admin.logout` | Web/CSRF; tidak dipasang alias admin pada route |
| GET | `/admin/donations` | `admin.donations` | Admin |
| GET | `/admin/manage` | `admin.manage` | Admin |
| GET | `/admin/campaigns` | `admin.campaigns` | Admin |
| GET | `/admin/campaign-donation` | `admin.campaign-donation` | Admin |
| GET | `/admin/unit-usaha` | `admin.unit-usaha` | Admin |
| GET | `/admin/penyaluran` | `admin.penyaluran` | Admin |
| GET | `/admin/export/donations` | `admin.export.donations` | Admin |
| GET | `/admin/export/campaign-donations` | `admin.export.campaign-donations` | Admin |
| GET | `/admin/export/unit-usaha` | `admin.export.unit-usaha` | Admin |
| GET | `/admin/export/penyaluran` | `admin.export.penyaluran` | Admin |

Health endpoint `/up` dikonfigurasi di `bootstrap/app.php`. Update/upload Livewire adalah route package; jangan hardcode nama endpoint hash, baca konfigurasi runtime Livewire.

## Database: schema logis setelah seluruh migration

Ini referensi dari migration lokal, **bukan dump atau konfirmasi schema hosting**. `id` pada tabel domain adalah bigint unsigned auto increment; `created_at`/`updated_at` adalah timestamp nullable. Nominal memakai decimal(15,2).

| Tabel | Kolom domain dan batas penting |
|---|---|
| `users` | name, email unique, email_verified_at nullable, password, remember_token nullable, is_admin boolean default false, timestamps |
| `payment_methods` | bank_name, account_number, account_name, logo nullable, timestamps |
| `donations` | trx_id unique, type enum tiga kategori, donatur_name default Hamba Allah, phone nullable, amount, payment_method_id FK, proof_of_transfer nullable, status enum default pending, is_anonymous boolean default false, timestamps |
| `campaigns` | title, slug unique, description text, short_description text nullable, target_amount/raised_amount default 0, start_date/end_date date nullable, status enum default draft, image nullable, donor_count default 0, is_featured default false, timestamps |
| `campaign_donations` | trx_id unique, campaign_id FK cascade delete, donatur_name, phone, amount, payment_method_id FK, proof_of_transfer nullable, status enum default pending, is_anonymous default false, timestamps |
| `unit_usaha_reports` | nama, tanggal date, jumlah_uang default 0, catatan text nullable, timestamps |
| `disbursements` | description text, amount, type enum tiga kategori, disbursed_at date nullable, timestamps |

Kategori: `wakaf_pembangunan`, `wakaf_produktif`, `donasi_pendidikan`. Status transaksi: `pending`, `approved`, `rejected`. Status Campaign: `draft`, `active`, `completed`, `cancelled`.

Schema pendukung: `sessions` (payload, last_activity, user_id nullable/index, ip_address/user_agent nullable), `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`. `sessions.user_id` bukan deklarasi FK constrained pada migration saat ini.

```mermaid
erDiagram
    PAYMENT_METHODS ||--o{ DONATIONS : rekening
    PAYMENT_METHODS ||--o{ CAMPAIGN_DONATIONS : rekening
    CAMPAIGNS ||--o{ CAMPAIGN_DONATIONS : memiliki
```

`Disbursement` dan `UnitUsahaReport` berdiri sendiri; tidak memiliki FK transaksi donasi. Penyaluran dicatat sebagai pengeluaran terpisah, bukan mengurangi kolom nominal donasi. User tidak memiliki relasi kepemilikan pada tabel domain tersebut.

### Perilaku model dan penghapusan

- Donation/CampaignDonation menghapus file bukti saat event `deleting` berjalan; delete adalah hard delete, bukan soft delete.
- Campaign menghapus gambar dan file bukti donasinya sebelum cascade database; cascade sendiri tidak menjalankan event model anak.
- Campaign menghitung progress dari donasi approved melalui accessor. `raised_amount`/`donor_count` masih ada secara fisik, tetapi manager tidak lagi increment/decrement saat verifikasi.
- Model casts amount ke decimal:2, flag anonim ke boolean; tanggal laporan/penyaluran ke date. User memakai hashed password cast.

## Alur state dan validasi

### Wakaf homepage dan checkout

1. `DonationFlow::goToStep2` membersihkan nominal; validasi kategori, angka minimal 1000/maksimal 9999999999999, nomor WA 10–15 digit, bank exists, flag anonim boolean. Nama non-anonim wajib 3–255 karakter.
2. Draft sesi `wakaf.drafts.{UUID}` menyimpan isian + trx_id; belum membuat row Donation. Redirect SPA ke `wakaf.payment`.
3. Mount pembayaran memuat draft milik sesi. Bank/draft hilang mengarahkan ke homepage dengan notice. Edit mengarah ke `wakaf.edit`; sesudah konfirmasi kembali ke pembayaran.
4. Submit membutuhkan checkoutPage/draftId terkunci, memuat ulang data canonical dan lock `wakaf-submit:{UUID}`. Bukti wajib JPEG/JPG/PNG/PDF, maksimal 2048 KB.
5. File disimpan pada public disk `proof-of-transfer`; row pending dibuat dan donation_id ditandai dalam draft sebelum mail. Step sukses dapat dibuka ulang selama sesi ada; retry draft selesai tidak membuat transaksi lagi.

UUID draft, trx_id, dan checkoutPage memakai Locked pada komponen. Draft tidak memiliki TTL tersendiri di kode; mengikuti ketersediaan sesi. Pemulihan token tidak dapat mengembalikan draft yang benar-benar hilang dari penyimpanan sesi. Proteksi idempotensi ini berlaku alur draft tersebut, bukan layanan idempotensi global lintas aplikasi.

### Donasi Campaign

CampaignDonate mengambil slug, menolak campaign tidak aktif atau end_date yang sudah lewat. Jangan mengklaim start_date selalu divalidasi di semua entry point; periksa mount/list/detail masing-masing. Flow ini tetap bertahap dalam halaman CampaignDonate dan tidak memakai draft checkout Wakaf baru. Ada validasi nominal, telepon, bank dan bukti; baca aturan tahap pada komponen karena tidak semuanya sama dengan DonationFlow.

### Penyaluran dan unit usaha

- DisbursementManager: deskripsi wajib maksimal 5000, tanggal Y-m-d wajib, amount numeric minimal 0.01 dan maksimal 9999999999999.99, desimal maksimal dua, kategori allowlist. Nominal Indonesia dinormalisasi sebelum validasi. Pagination 15; search deskripsi; date desc/null last/id desc.
- UnitUsahaReportManager: nama wajib maksimal 255, tanggal date wajib, jumlah_uang numeric minimal 0 (berbeda dari penyaluran), catatan nullable string. Nominal dibersihkan menjadi digit. Pagination 15; search nama/catatan; tanggal desc/id desc.
- Perubahan search mereset halaman. Ringkasan dan ekspor kedua area tetap semua data, bukan hasil search tabel.
- DonationManager: search nama, filter status default pending, pagination 10. CampaignDonationManager: search nama, filter status default pending, pagination 15. CampaignManager pagination 10.

## Email dan file ekspor

- `NewDonationMail` dan `CampaignDonationMail` **tidak mengimplementasikan ShouldQueue**; keduanya dipanggil dengan `Mail::to(config('mail.admin_address'))->send(...)` secara sinkron. Trait Queueable atau import ShouldQueue bukan aktivasi antrean.
- Template: `emails.new-donation` dan `emails.campaign-verification`. Subject kedua email memakai label Donasi. Kegagalan email ditangkap/log, tidak membatalkan row donasi yang telah dibuat; tidak ada retry email otomatis di alur ini.
- `MAIL_TO_ADMIN` memetakan penerima melalui config/mail.php. SMTP/default transport mengikuti konfigurasi aktif server. Jangan mencatat isi credential dalam notes.
- ExportController memakai PhpSpreadsheet menghasilkan XLSX, bukan CSV. Ekspor donasi dapat difilter status. Penyaluran seluruh data ID terbaru (berbeda dari urutan tabel tanggal terbaru), deskripsi explicit string, nominal dua desimal. Unit usaha tanggal desc/id desc. Ekspor donasi/unit usaha saat ini mengubah nominal ke integer; jangan mengklaim semua ekspor mempertahankan pecahan.
- File upload permanen ada di public disk, direferensikan melalui `public/storage`. Pemilihan transport email, cache dan session ada pada konfigurasi environment, bukan alasan mengganti source tanpa pemeriksaan.

## Batas akses dan perilaku yang jangan diasumsikan

Tidak ada registrasi publik atau role bertingkat yang didefinisikan pada routes/web.php. AdminMiddleware memeriksa user terautentikasi dengan is_admin; perlindungan action komponen lama tidak semuanya memakai policy/boot check yang sama dengan DisbursementManager. Dokumentasi ini tidak menyatakan semua modul memiliki tingkat hardening identik.

Laporan publik: penyaluran mencari deskripsi, unit usaha mencari nama/catatan, Wakaf mencari nama tampilan donatur. Identitas anonim disamarkan dalam proyeksi dan pencarian query. Batas privasi ini khusus tabel publik; jangan memperluas klaim ke semua view tanpa membaca query dan Blade terkait.


## Batas pemulihan sesi Wakaf

`resources/js/wakaf-session.js` membungkus fetch untuk POST same-origin pada path Livewire ketika marker form Wakaf ada. Recovery hanya berjalan jika seluruh snapshot request bernama donation-flow dan status respons 419. Token GET dibagi antar-request bersamaan, timeout 8 detik; payload/token diperbarui dan dicoba sekali. Request komponen lain, error non-419, request eksternal dan request yang sudah dibatalkan tidak diulang. Ini bukan interceptor umum untuk seluruh XHR upload ataupun mekanisme mengembalikan draft sesi yang sudah hilang.

`bootstrap/app.php` mencatat warning `Session/CSRF request rejected (419)` dengan route, method, driver sesi dan boolean cookie/token present. Tidak mencatat isi token, cookie, request body atau data donatur. Middleware CSRF tetap berlaku.
