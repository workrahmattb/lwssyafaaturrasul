---
title: LWS — Peta Project
tags: [lws, architecture]
updated: 2026-11-16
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

- Form wakaf: isi data → rekening/upload bukti → sukses/pending → verifikasi admin.
- Progress Campaign dihitung dari donasi approved melalui accessor; approve/reject manager hanya mengubah status, tidak increment/decrement `raised_amount`/`donor_count`.
- Penyaluran: `description`, `amount`, `type`, `disbursed_at`; tanggal wajib di form namun nullable untuk data lama. Urut tanggal terbaru, null terakhir, ID sebagai pengurut tanggal sama. Nomor berlanjut antarhalaman.
- Pencarian penyaluran berdasarkan deskripsi; unit usaha berdasarkan nama/catatan. Pencarian mengembalikan pagination ke halaman pertama.
- Section tabel publik hanya `penyaluran`, `unit-usaha`, `donasi-umum`; lihat aturan privasi di [[LWS - Keputusan Project]].

## Tampilan dashboard

Urutan laporan: **Unit Usaha di atas Penyaluran**. Grafik donat penyaluran dihapus; grafik batang tahunan tiga kategori tetap ada. Grafik komposisi donasi dan unit usaha tetap ada.


## Checkout Wakaf terpisah (16 November)

- `wakaf.payment`: `/wakaf/pembayaran/{draft}`; `wakaf.edit`: `/wakaf/ubah/{draft}`. Keduanya memakai DonationFlow yang sama, layout `components.layouts.wakaf`.
- Draft disimpan di `wakaf.drafts.{UUID}` dalam sesi, berisi isian + trx_id, lalu donation_id setelah submit. Route UUID tidak cukup untuk mengakses draft tanpa sesi pemiliknya.
- `wakaf.session`: GET `/wakaf/sesi`, controller `WakafSessionController`; digunakan pemulihan token frontend di `resources/js/wakaf-session.js`.
- Home layout donation kini menampilkan `$slot`. Step pembayaran/sukses tetap memakai bagian view donation-flow yang sama pada layout terpisah.
