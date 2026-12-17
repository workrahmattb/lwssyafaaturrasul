---
title: LWS — Status Terkini
tags: [lws, status]
updated: 2026-12-17
---
# Status Terkini

[[LWS - Mulai di Sini]] · [[LWS - Peta Project]] · [[memory]]

## Kondisi terakhir yang diketahui

- Dashboard publik `/laporan`, tabel publik, ekspor penyaluran, pencarian, dan grafik tahunan telah diimplementasikan.
- Input nominal homepage sudah memakai formatter string yang menjaga titik ribuan dan posisi kursor saat Livewire memperbarui form.
- Perhitungan dashboard admin/publik dipusatkan di `app/DashboardReportData.php`.
- Perubahan lokal terbaru (16 November): form Wakaf menuju halaman pembayaran terpisah melalui SPA; pemulihan satu kali saat request Wakaf mendapat 419 dan log diagnostik ditambahkan. Status deploy belum dikonfirmasi pengguna.
- Pada awal audit 24 November, working tree bersih dan catatan LWS/AGENTS/memory terdaftar di Git. Periksa ulang status saat melanjutkan; jangan menganggap perubahan percakapan sebelumnya belum di-commit.
- Status deploy terbaru belum dikonfirmasi pengguna. Pemeriksaan hosting terakhir yang dicatat adalah 16 November; audit 24 November tidak mengakses hosting.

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


## Audit dokumentasi 24 November 2026

- Source lokal dibaca ulang: routes, komponen checkout/publik/admin, model/migration, mail, export, seeders, config dan setup test.
- README dan lima catatan LWS diselaraskan; memory tetap riwayat dengan koreksi eksplisit pada keterangan yang keliru.
- Temuan penting: email saat ini sinkron, seeder admin bisa mereset akun contoh, migration enum hanya MySQL, setup test lama dan baru berbeda, ekspor penyaluran tidak mengikuti urutan/filter tabel.
- Versi direct dependency dikonfirmasi melalui composer show; route aplikasi dikonfirmasi lewat route:list. Tujuh dokumen dan 103 tautan/referensi diperiksa valid; seluruh nama route aplikasi tercakup di Peta Project; git diff --check bersih.
- Tidak menjalankan suite test aplikasi atau build ulang karena perubahan hanya dokumentasi. Tidak ada perubahan kode, schema, data maupun production.
- Pekerjaan berikut: ikuti permintaan fitur pengguna; untuk 419, konfirmasi versi yang dideploy dan bukti request/log saat kejadian. Jangan menyatakan hosting sudah diperbaiki hanya berdasarkan dokumentasi.


## 4 Desember 2026 — Peta Graphify

- Graphify 0.9.125 selesai memetakan 135 file kode dan 9 dokumen (144 file); output `graphify-out/graph.html`, `graph.json`, `GRAPH_REPORT.md`, `GRAPH_HEALTH.txt`.
- Peta berisi 747 node, 1040 hubungan, 125 komunitas (banyak kelompok kecil). Semua 9 dokumen dibaca lengkap. Vendor/node_modules/public/storage/.env/konfigurasi editor dikecualikan.
- Keterbatasan: 42 file kode tidak menghasilkan simbol; 21 file format tidak terklasifikasi. Diagnostik: 4 dangling endpoint, 5 self-loop, 27 hubungan berulang digabung pada graph undirected. Gunakan peta untuk navigasi, lalu verifikasi source.
- Ekstraksi kode lokal tanpa LLM. Semantik memakai satu subagen host; tool tidak memberikan counter token, jadi biaya token persis tidak diketahui. Tidak menggunakan API berbayar eksternal.
- Benchmark bawaan memperkirakan 44.9x pengurangan konteks query (estimasi, bukan jaminan akurasi atau pengukuran tagihan).
- Tidak ada perubahan kode aplikasi/database/deploy. Hasil graph lokal diabaikan Git melalui `/graphify-out/` pada `.gitignore`, sesuai permintaan pengguna. Catatan ini ditulis setelah snapshot graph; bila konteks berubah, lakukan update graph.


## 16 Desember 2026 — Angka grafik dashboard publik

- Seluruh grafik publik memakai penanda `data-show-values`; plugin lokal `resources/js/chart-values.js` didaftarkan sebelum Livewire berjalan. Grafik batang menampilkan nominal nonnol tanpa hover, dalam format ringkas Rp/rb/jt/M, font 9–11 px sesuai kepadatan. Tooltip tetap menyediakan nominal lengkap.
- Grafik donat menampilkan nominal pada legenda agar irisan kecil tetap bisa dibaca. Grafik batang padat memiliki area geser horizontal dan lebar minimum yang bertambah mengikuti jumlah tahun; angka tidak dipadatkan mengikuti lebar layar HP.
- Helper grafik masih dipakai bersama, tetapi penanda hanya ditambahkan pada dashboard publik; perilaku dashboard admin dan perhitungan sumber data tetap.
- Verifikasi: 3 test JavaScript `ChartValues.test.mjs` lulus; `npm run build` berhasil (peringatan bundel >500 kB masih ada); `git diff --check` bersih. Belum diverifikasi secara visual di browser atau dideploy ke hosting. Pencarian Modern Web Guidance via npx terhalang DNS registry npm; API plugin/legenda dicocokkan dengan dokumentasi Chart.js.
- Langkah berikut: periksa tampilan `/laporan` dengan data aktual di desktop/HP, lalu deploy kode beserta seluruh `public/build`. Tidak ada migration atau perubahan database. Peta Graphify masih snapshot 4 Desember dan belum diperbarui untuk perubahan ini.


## 16 Desember 2026 — Pemeriksaan browser desktop dan HP

- Dashboard publik lokal berhasil diakses dengan database lokal yang tersedia; tidak mengubah atau menambahkan data. Semua delapan grafik diperiksa langsung di browser.
- Ukuran viewport: desktop 1280×720 dan 1440×900; simulasi HP 390×844 dan 320×740. Angka batang pada data saat ini terbaca tanpa tumpang tindih; nominal donat terlihat di legenda.
- Ditemukan legenda unit usaha terpotong di HP. Tinggi canvas pada layar kecil sekarang mengikuti jumlah unit (`200 + jumlah unit × 44` px, minimum 288); desktop tetap h-64. Diperiksa ulang di 320 px dan seluruh delapan item legenda tampil.
- Lebar minimum grafik tahunan diperkecil agar lebih banyak grafik muat di HP; wadah tetap bisa digeser jika perlu. Ditambahkan petunjuk geser dan fokus keyboard pada wadah grafik. Geser bulanan diuji sampai Desember; scrollLeft 482 dari lebar konten 720/viewport wadah 238. Halaman HP tidak melebar: documentWidth 320 pada viewport 320 (juga 390 pada viewport 390).
- Browser console tidak mencatat error/warning saat pemeriksaan. Build ulang berhasil; peringatan ukuran bundel >500 kB masih ada. Perubahan ini layout saja, bukan perhitungan data; tiga test label JS lulus kembali dan git diff --check bersih.
- Batas verifikasi: simulasi ukuran layar browser, bukan perangkat HP fisik; belum deploy atau memeriksa hosting production. Layout diuji dengan data lokal yang tersedia, bukan jaminan untuk setiap kemungkinan dataset. Preview server sementara dihentikan setelah pemeriksaan.
- Langkah berikut: deploy kode dan seluruh hasil public/build, lalu periksa halaman laporan di hosting. Isu 419 terpisah tetap belum dinyatakan selesai.


## 16 Desember 2026 — Panduan GitHub ke hosting

- Ditambahkan panduan push/pull konkret pada [[LWS - Pengujian dan Deploy]]: review/stage aset build lengkap, commit/push main, fetch/review seluruh rentang commit di hosting, backup privat, maintenance, pull --ff-only, pemeriksaan migration, optimize/up dan smoke check.
- Pemeriksaan Git lokal memastikan tidak ada perubahan migration/dependency untuk update grafik; aset public/build dilacak, .env dan graphify-out diabaikan. Hosting yang tertinggal dapat menerima migration dari commit lain, sehingga seluruh selisih tetap harus ditinjau.
- Agent tidak menjalankan commit, push, pull hosting atau deploy. Langkah berikut: pengguna mengikuti panduan, berhenti saat error, lalu mengonfirmasi hasil hosting.


## 16 Desember 2026 — Posisi tombol laporan publik

- Sesuai permintaan pengguna, navigasi Lihat Penyaluran / Lihat Unit Usaha / Lihat Wakaf dipindahkan dari header ke paling bawah dashboard publik, setelah seluruh grafik dan ringkasan penyaluran. Label, route, wire:navigate dan urutan tombol tetap. Link kontekstual Lihat Penyaluran pada bagian penyaluran tetap ada.
- Perubahan hanya posisi markup; tidak mengubah perhitungan atau database. Pemeriksaan diff dan kompilasi view berhasil. Belum diverifikasi ulang di browser atau dideploy.
- Langkah berikut: sertakan perubahan Blade dan catatan ini dalam commit/deploy berikutnya.


## 16 Desember 2026 — Judul ringkasan penyaluran

- Ditambahkan teks “Penyaluran Dana Wakaf yang Terkumpul” tepat di atas tiga box kategori penyaluran pada dashboard publik, sesuai permintaan pengguna. Perubahan hanya copy/layout; nilai dan sumber data tetap.
- Kompilasi view dan git diff --check berhasil; belum dideploy. Langkah berikut: sertakan perubahan pada update hosting berikutnya.


## 17 Desember 2026 — Edit Kelola Donasi Umum

- Ditambahkan tombol Edit pada tabel desktop dan kartu HP serta form inline di bawah header. Field: nama donatur, WhatsApp, kategori, nominal, bank dan anonim. Batal membuang perubahan; filter/pencarian/paginasi tetap.
- Nominal menerima titik ribuan/koma desimal, minimum Rp1.000, maksimum sesuai decimal(15,2). WhatsApp boleh kosong untuk mempertahankan dukungan data lama, jika diisi harus 10–15 digit. Bank wajib ada; kategori dibatasi tiga kategori aktif. Status persetujuan, kode transaksi, created_at dan bukti tidak diubah saat edit.
- DonationManager sekarang memeriksa admin di boot pada setiap request; ID edit Locked. Tidak ada migration atau dependency baru.
- Verifikasi: DonationManagerEditTest dan PublicReportsTest lulus (12 test); Pint berhasil, build berhasil dengan warning bundel >500 kB yang sudah ada, git diff --check bersih. Test SQLite mengikuti pola checkout: enum MySQL historis dilewati dan kolom type diubah menjadi string hanya di database test in-memory.
- Belum diverifikasi visual di browser atau dideploy ke hosting. Langkah berikut: review tampilan/flow edit di admin kemudian deploy kode dan hasil build bersama; data production tidak disentuh.


## 17 Desember 2026 — Edit tanggal Donasi Umum

- Sesuai permintaan lanjutan, form edit ditambah Tanggal Donasi. Memperbarui tanggal created_at setelah validasi Y-m-d, mempertahankan jam/menit/detik lama. Koreksi tanggal mengubah urutan tabel serta kelompok bulanan/tahunan laporan sesuai tanggal baru. Ini menggantikan batas edit tanggal pada catatan sebelumnya.
- Verifikasi: 13 test/93 assertion pada DonationManagerEditTest dan PublicReportsTest lulus; mencakup tanggal tidak valid ditolak dan penggantian tahun/tanggal dengan waktu tetap. Pint dan diff check berhasil. Tidak ada migration; belum browser/deploy.


## 17 Desember 2026 — Popup Edit Donasi Umum

- Mengganti form edit inline di atas tabel menjadi dialog modal di tengah layar, sesuai koreksi pengguna. Native dialog dibuka dengan showModal melalui Alpine, latar redup, fokus awal nama donatur, Escape/tombol X/Batal memanggil cancelEdit, scroll halaman dikunci selama modal terbuka dan dipulihkan saat dihapus.
- Lebar maksimal 2xl, form dua kolom pada desktop/satu kolom HP, tinggi dibatasi 90dvh dengan scroll internal. Modal tetap terbuka saat validasi gagal; field dan proses simpan tanggal/nominal/otorisasi tidak berubah.
- Verifikasi: 7 test DonationManagerEditTest lulus, build berhasil dengan warning bundel >500 kB yang sudah ada; diff check bersih. Belum diuji interaksi visual di browser dan belum deploy. Tidak ada migration. Deploy perlu membawa aset public/build terbaru karena utility modal ditambahkan.


## 17 Desember 2026 — Popup Unit Usaha disamakan

- Sesuai permintaan pengguna, popup Tambah dan Edit Laporan Unit Usaha kini memakai pola native dialog yang sama dengan Edit Donasi Umum: panel putih, header emerald lembut, backdrop slate transparan/blur, lebar maksimum 2xl, batas tinggi 90dvh dan scroll internal. Mengganti overlay bg-black/bg-opacity-50 lama.
- Fokus awal pada nama; Escape, tombol X dan Batal memakai action penutupan yang sudah ada. Scroll halaman dikunci selama dialog terbuka lalu dipulihkan. Field, validasi PHP, formatter nominal dan action create/update tetap.
- Verifikasi: UnitUsahaReportSearchTest, kompilasi Blade, build dan diff check berhasil. Belum uji visual/interaksi browser atau deploy. Tidak ada perubahan PHP/schema/migration. Langkah berikut: deploy Blade dan seluruh public/build terbaru, kemudian periksa popup admin di desktop/HP.
