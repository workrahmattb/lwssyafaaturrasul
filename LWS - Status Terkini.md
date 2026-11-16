---
title: LWS — Status Terkini
tags: [lws, status]
updated: 2026-11-16
---
# Status Terkini

[[LWS - Mulai di Sini]] · [[LWS - Peta Project]] · [[memory]]

## Kondisi terakhir yang diketahui

- Dashboard publik `/laporan`, tabel publik, ekspor penyaluran, pencarian, dan grafik tahunan telah diimplementasikan.
- Input nominal homepage sudah memakai formatter string yang menjaga titik ribuan dan posisi kursor saat Livewire memperbarui form.
- Perhitungan dashboard admin/publik dipusatkan di `app/DashboardReportData.php`.
- Perubahan lokal terbaru (16 November): form Wakaf menuju halaman pembayaran terpisah melalui SPA; pemulihan satu kali saat request Wakaf mendapat 419 dan log diagnostik ditambahkan. Belum dideploy.
- Pada pemeriksaan 8 November, `git status` menunjukkan `.obsidian/` belum dilacak. Periksa ulang status saat melanjutkan; jangan menganggap perubahan percakapan sebelumnya belum di-commit.
- Status deploy terbaru belum dikonfirmasi pengguna. Bukti bahwa hosting masih memakai aset lama berasal dari pemeriksaan 6 November, bukan status live hari ini.

## Masalah terbuka: Page Expired / HTTP 419

> [!warning] Belum terselesaikan
> Pengguna melaporkan dialog Livewire “This page has expired. Would you like to refresh the page?” dalam beberapa menit saat mengisi/upload form wakaf. Jangan menyatakan masalah selesai hanya karena format nominal telah diperbaiki.

**Bukti yang sudah ada:**
- Domain pengguna: `lws.ppsyafaaturrasul.com`.
- Hasil terminal hosting yang dikirim pengguna: driver `database`, lifetime `120`, table `sessions`, domain `null`, secure `null`, same_site `lax`, expire_on_close `false`, cookie `lwssyafaaturrasul-session`.
- Hosting memakai MySQL dan `APP_URL=https://lws.ppsyafaaturrasul.com`.
- Pemeriksaan HTTP 6 November: cookie dikirim Secure dengan usia 7200 detik; HTML no-store/private; tiga GET dengan cookie sama menghasilkan token CSRF stabil; satu bundel Livewire/satu scriptConfig.
- Screenshot mengonfirmasi dialog 419 Livewire. Belum ada bukti apakah sesi hilang, token berganti, atau request upload tertentu yang memicu error.

**Langkah berikut yang relevan:**
1. Konfirmasi apakah database/tabel sessions dipakai aplikasi lain; pertanyaan ini belum dijawab.
2. Reproduksi di browser dengan waktu kejadian dan request Network yang gagal (update atau upload), tanpa mengirim donasi sungguhan.
3. Cocokkan dengan log server dan keberadaan sesi saat kejadian. Jangan menyimpan token, cookie, nomor telepon, atau data donatur di catatan.
4. Jangan mengganti APP_KEY, menonaktifkan CSRF, atau sekadar menaikkan lifetime sebagai klaim solusi.

## Verifikasi terakhir yang tercatat

- Formatter: 2 test JavaScript lulus; DonationAmountFormattingTest + PublicReportsTest saat itu 7 test/55 assertion lulus; build berhasil pada 6 November.
- Hasil ini historis; jalankan ulang pengujian relevan jika mengubah kode. Lihat [[LWS - Pengujian dan Deploy]].


## Implementasi lokal 16 November — Checkout SPA dan pemulihan sesi

- Homepage layout sekarang memakai `$slot`, menggantikan pemanggilan ulang `DonationFlow` di layout milik komponen yang sama. Ini perbaikan struktur, bukan bukti penyebab hosting 419.
- Lanjutkan Pembayaran menyimpan draft tervalidasi dalam sesi lalu redirect `navigate: true` ke `/wakaf/pembayaran/{draft UUID}`. Edit data melalui `/wakaf/ubah/{draft UUID}`; informasi pribadi tidak dimasukkan ke URL.
- Draft harus dimiliki sesi browser; halaman pembayaran dapat di-refresh dan hasil sukses dapat dibuka ulang. Draft hilang mengarahkan ke form dengan pesan, bukan membuka data sesi lain.
- Submit memuat ulang data canonical draft dan menggunakan lock; status selesai disimpan di sesi sehingga retry/klik ulang tidak membuat donasi ganda. Bukti transfer tetap wajib dan donasi dibuat pending.
- JavaScript `wakaf-session.js` menangani hanya request Livewire DonationFlow yang menerima 419: GET token sesi terbaru tanpa cache lalu retry sekali dengan payload yang sama. Tidak retry 500, request eksternal atau admin; CSRF tetap aktif. Jika pemulihan gagal, respons awal tetap ditangani Livewire; tidak ada loop atau jaminan error hosting telah hilang.
- Endpoint GET `/wakaf/sesi` tidak meregenerasi token, dibatasi 60 request/menit, no-store/private. Tidak menyimpan informasi donatur di browser storage.
- Log warning 419 menyimpan hanya route/method/driver dan boolean keberadaan cookie/token, bukan isi token atau data pribadi.
- Pemeriksaan hosting 16 November: satu form DonationFlow terlihat dan request Livewire tanpa updates/calls mendapat 200. Gangguan intermiten belum berhasil direproduksi.
- Verifikasi lokal: 16 test PHP/122 assertion dan 6 test JavaScript lulus; pengujian PHP diulang setelah perubahan akhir dan tetap lulus. Build berhasil. Preview browser lokal terhalang MySQL 127.0.0.1:3306 connection refused; server sementara dihentikan.
- Langkah berikut: deploy kode + seluruh public/build, optimize cache, lalu uji homepage → pembayaran → upload pada hosting. Bila 419 bertahan, cocokkan waktu kejadian dengan warning log; cek persistensi sessions/database bersama. Tidak ada migration baru.
