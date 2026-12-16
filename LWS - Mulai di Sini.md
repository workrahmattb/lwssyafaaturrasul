---
title: LWS — Mulai di Sini
aliases: [LWS Home, Lanjutkan Project LWS]
tags: [lws, project, index]
updated: 2026-12-04
---
# LWS — Mulai di Sini

Pusat konteks project `lwsvidecode`, aplikasi wakaf/donasi Lembaga Wakaf Syafa'aturrasul.

> [!important] Untuk AI yang melanjutkan
> Baca [[AGENTS]], [[LWS - Status Terkini]], lalu bagian relevan di [[LWS - Peta Project]]. Cocokkan dengan kode dan `git status` sebelum bekerja. Jangan menganggap catatan atau hasil test lama sebagai bukti kondisi saat ini.

## Navigasi

- [[LWS - Status Terkini|Pekerjaan terakhir dan hal yang belum selesai]]
- [[LWS - Peta Project|Fitur, route, file, dan sumber perhitungan]]
- [[LWS - Keputusan Project|Penamaan UI, privasi, dan keputusan yang disepakati]]
- [[LWS - Pengujian dan Deploy|Validasi perubahan dan langkah deploy]]
- [[memory|Riwayat lengkap pekerjaan]]

## Urutan membaca untuk AI

1. `AGENTS.md`: batas kerja, skill, Boost, dan peraturan repository.
2. [[LWS - Status Terkini]]: pekerjaan terakhir dan isu terbuka.
3. [[LWS - Peta Project]]: sumber kode, seluruh route, schema/relasi, alur, validasi dan email.
4. [[LWS - Keputusan Project]]: penamaan dan batas privasi yang harus dipertahankan.
5. [[LWS - Pengujian dan Deploy]]: environment, risiko seeder, test yang relevan, dan update server.
6. [[memory]] hanya bila perlu riwayat alasan perubahan. Baca source area terkait sebelum membuat perubahan.

Versi paket persis diperiksa ulang dari Composer/lockfile. Schema catatan berasal dari migration lokal; cek Boost bila memerlukan kondisi database aktif. Tidak perlu membaca vendor/node_modules seluruhnya untuk memahami domain project.

## Cara melanjutkan

Cukup sebutkan fitur atau masalah yang ingin dikerjakan, misalnya “lanjut periksa Page Expired” atau “ubah grafik publik”. Agent yang mengikuti `AGENTS.md` akan diarahkan membaca catatan ini tanpa meminta penjelasan ulang dari awal.

Obsidian menyimpan dan menghubungkan catatan; aplikasi ini tidak otomatis membaca seluruh kode atau mengingat percakapan AI. Kontinuitas bergantung pada agent membaca catatan dan memperbaruinya setelah perubahan berarti.

## Hubungan project

```mermaid
flowchart TD
    A[Mulai di Sini] --> B[Status Terkini]
    A --> C[Peta Project]
    C --> D[Homepage Wakaf dan Donasi]
    C --> E[Dashboard Admin dan Publik]
    C --> F[Penyaluran dan Unit Usaha]
    E --> G[DashboardReportData]
    B --> H[Pengujian dan Deploy]
```


## Peta Graphify

- [[graphify-out/GRAPH_REPORT|Laporan hubungan kode dan dokumentasi]]
- Peta interaktif: `graphify-out/graph.html` (buka sebagai file HTML di browser).
- Data yang bisa ditelusuri AI: `graphify-out/graph.json`; gunakan `graphify query "pertanyaan"` dari root project.
- Baca `graphify-out/GRAPH_HEALTH.txt` untuk batas integritas; peta tidak menggantikan kode aktual dan perlu diperbarui setelah perubahan.
