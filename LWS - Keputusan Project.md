---
title: LWS — Keputusan Project
tags: [lws, decisions]
updated: 2026-11-24
---
# Keputusan Project

[[LWS - Mulai di Sini]] · [[LWS - Peta Project]] · [[LWS - Status Terkini]]

## Penamaan yang disepakati

- Kampanye menjadi **Donasi** pada teks pengguna. Nama model/tabel/URL Campaign tidak diganti.
- **Donasi Umum** menjadi **Wakaf** hanya pada frontend publik. Admin masih memakai Donasi Umum.
- Tombol dashboard publik: **Lihat Penyaluran**, **Lihat Unit Usaha**, **Lihat Wakaf**; tanpa kata Tabel. Ketiga tombol navigasi ini diletakkan paling bawah dashboard publik setelah seluruh grafik dan laporan (16 Desember 2026).
- Teks “Informasi publik · Hanya untuk dilihat” dan penjelasan approved/anonim sudah dihapus dari UI, tetapi perlindungan datanya tetap berlaku.

## Publik dan privasi

- Dashboard dan tabel publik tanpa login, baca saja. Tidak memiliki aksi CRUD, approve/reject, atau tombol ekspor admin.
- Tabel Wakaf hanya approved. Nama non-anonim ditampilkan; nama anonim disamarkan menjadi **Hamba Allah** langsung di query.
- Pencarian Wakaf berdasarkan nama yang ditampilkan, bukan kategori. Nama asli anonim tidak boleh menghasilkan kecocokan.
- Telepon, kode transaksi, rekening dan bukti transfer tidak ikut query tabel Wakaf publik.
- Admin tetap dilindungi middleware; komponen baru Penyaluran juga memeriksa admin pada boot.

## Livewire dan nominal

- Layout memakai `@livewireScriptConfig`, bukan `@livewireScripts`, sebab app.js sudah mengimpor Livewire ESM.
- Daftarkan helper Alpine/grafik sebelum `Livewire.start()`.
- Input nominal form memakai `wire:model` deferred, bukan blur sync; pernah menyebabkan submit pertama gagal.
- Formatter homepage memakai manipulasi string, input capture dan x-effect; jangan mengembalikan pola fokus yang menghapus titik.

## Cara memperbarui konteks

Catatan bukan otoritas yang mengalahkan kode atau instruksi pengguna. Catat keputusan baru pada bagian relevan, bukan menumpuk versi saling bertentangan. Perbarui [[LWS - Status Terkini]] untuk hasil terakhir dan isu terbuka; [[memory]] menyimpan riwayat.


## Keputusan terbaru alur Wakaf

- Sesuai permintaan 16 November, pembayaran/upload berpindah dari homepage ke halaman tersendiri, tetap navigasi SPA Livewire.
- Data draft berada di server/sesi; URL tidak memuat nama, telepon, atau nominal. Refresh pembayaran didukung selama sesi draft masih tersedia.
- Perbaikan 419 tidak mematikan CSRF atau mengubah APP_KEY/lifetime; hanya memperbarui token dan retry satu kali khusus request form yang ditolak 419.


## Fakta operasional yang dikoreksi saat audit 24 November

- Email sekarang sinkron: kedua Mailable tidak implements ShouldQueue; jangan mengubah kode menjadi antrean hanya agar cocok dengan catatan lama.
- Seeders mengandung data contoh dan seeder admin dapat mengubah credential akun contoh; tidak dijalankan saat update production.
- Struktur database pada notes adalah hasil pembacaan migration, bukan pengakuan bahwa hosting sudah menerapkan semua migration.
- Hasil test dicatat bersama tanggal dan cakupan; pemeriksaan dokumentasi bukan bukti semua test aplikasi lulus hari ini.
