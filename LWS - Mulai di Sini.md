---
title: LWS — Mulai di Sini
aliases: [LWS Home, Lanjutkan Project LWS]
tags: [lws, project, index]
updated: 2026-11-08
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
