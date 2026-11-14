<div align="center">
  <h1>P-TAMS</h1>
  <h3>Persada Technology Asset Management System</h3>
  <p>Sistem Manajemen Aset Perangkat IT & Pelaporan Tiket Kerusakan Berbasis QR Code</p>

  <p>
    <img src="https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel">
    <img src="https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP">
    <img src="https://img.shields.io/badge/Tailwind_CSS-3.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white" alt="Tailwind CSS">
    <img src="https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=for-the-badge&logo=alpinedotjs&logoColor=white" alt="Alpine.js">
    <img src="https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
  </p>
</div>

---

## Tentang Aplikasi

**P-TAMS (Persada Technology Asset Management System)** adalah aplikasi web terintegrasi untuk mencatat, melacak, dan mengelola siklus hidup perangkat IT perusahaan serta menangani laporan kerusakan (*ticketing*) secara cepat menggunakan pemindaian **QR Code**.

Setiap perangkat memiliki identitas unik dan label QR Code yang dapat dipindai untuk melihat spesifikasi, status kondisi terkini, riwayat perbaikan, serta membuat tiket laporan kerusakan yang otomatis diarahkan sesuai hak akses pengguna (**Admin** maupun **User/Staff**).

---

## Fitur Utama

### 1. QR Code Asset Tracking & Halaman Publik
- **Scan QR Langsung**: Setiap perangkat memiliki URL publik (`/device/{kode_device}`) yang menampilkan detail perangkat, status penggunaan, dan riwayat tiket perbaikan tanpa perlu login terlebih dahulu.
- **Smart Create Ticket Redirect**: Tombol *Buat Laporan / Ticket Kerusakan* otomatis mendeteksi status login dan role pengguna (User diarahkan ke form pelaporan user, Admin ke form admin, dan tamu diminta login terlebih dahulu sebelum kembali ke form pelaporan).

### 2. Dashboard Analitik Real-Time (Admin)
- **Ringkasan Statistik**: Total perangkat terdaftar, total user aktif, total tiket masuk, tiket menunggu penanganan, dan tiket dalam proses perbaikan.
- **Visualisasi Grafik**: Diagram donat kondisi perangkat (*Baik*, *Perbaikan*, *Rusak*) serta grafik batang statistik tiket bulanan (tiket masuk vs tiket selesai).
- **Global Search & Notifikasi**: Pencarian cepat perangkat, kode tiket, atau user dari navbar, dilengkapi notifikasi tiket/aktivitas terbaru (3 hari terakhir).

### 3. Manajemen Tiket & Riwayat Perbaikan
- **Alur Status Terstruktur**: `Open` $\rightarrow$ `Confirmed` $\rightarrow$ `Process` $\rightarrow$ `Completed` / `Failed` / `Canceled`.
- **Manajemen Staff/User**: Pengguna dapat memantau daftar perangkat yang ditugaskan serta melacak progres tiket laporan kerusakan miliknya secara mandiri.
- **Riwayat Kerusakan**: Arsip lengkap penanganan dan catatan perbaikan setiap perangkat.

### 4. Master Data & Pengaturan Akun
- Pengelolaan data **Perangkat (Device)**, **Kategori**, **Lokasi**, **Departemen**, dan **User** (CRUD lengkap).
- Pengaturan mandiri akun pengguna untuk pembaruan **Email** dan **Kata Sandi**.

---

## Tech Stack

| Komponen | Teknologi |
| :--- | :--- |
| **Backend Framework**
