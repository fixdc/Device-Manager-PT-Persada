<div align="center">
  <img src="https://img.shields.io/badge/P--TAMS-Asset_%26_Ticketing_System-10254a?style=for-the-badge&logo=laravel&logoColor=white" alt="P-TAMS Banner">
  <h1>P-TAMS — Persada Technology Asset Management System</h1>
  <p><strong>Sistem Manajemen Aset Perangkat IT & Pelaporan Tiket Kerusakan Berbasis QR Code</strong></p>

  <p>
    <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel"></a>
    <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP"></a>
    <a href="https://tailwindcss.com"><img src="https://img.shields.io/badge/Tailwind_CSS-3.x-38B2AC?style=flat-square&logo=tailwind-css&logoColor=white" alt="Tailwind CSS"></a>
    <a href="https://alpinejs.dev"><img src="https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=flat-square&logo=alpinedotjs&logoColor=white" alt="Alpine.js"></a>
    <a href="https://www.mysql.com"><img src="https://img.shields.io/badge/MySQL-Database-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL"></a>
    <img src="https://img.shields.io/badge/License-MIT-emerald?style=flat-square" alt="License">
  </p>
</div>

---

## Deskripsi Proyek

**P-TAMS (Persada Technology Asset Management System)** adalah aplikasi web terintegrasi yang dibangun untuk mencatat, melacak, dan mengelola siklus hidup perangkat IT perusahaan serta menangani laporan kerusakan (*ticketing*) secara cepat menggunakan pemindaian **QR Code**.

Setiap perangkat terdaftar memiliki identitas unik dan label QR Code yang dapat dipindai langsung dari perangkat seluler maupun scanner internal aplikasi untuk menampilkan spesifikasi teknis, kondisi terkini, riwayat perbaikan, serta membuat laporan tiket kerusakan secara instan.

---

## Fitur Utama

### 1. QR Code Asset Tracking & Halaman Publik
- **Scan QR Langsung**: Setiap perangkat memiliki URL publik (`/device/{kode_device}`) yang menampilkan detail perangkat, status penggunaan, dan riwayat tiket perbaikan tanpa perlu login terlebih dahulu.
- **Built-in QR Scanner**: Pemindai QR Code terintegrasi langsung di sidebar untuk role Admin dan User menggunakan kamera perangkat.
- **Smart Create Ticket Redirect**: Tombol *Buat Laporan / Ticket Kerusakan* otomatis mendeteksi status autentikasi dan role pengguna (User diarahkan ke form pelaporan user, Admin ke form admin, dan tamu diarahkan ke halaman login terlebih dahulu sebelum kembali ke form pelaporan).

### 2. Dashboard Analitik Real-Time (Admin)
- **Ringkasan Statistik**: Total perangkat terdaftar, total user aktif, total tiket masuk, tiket menunggu penanganan, dan tiket dalam proses perbaikan.
- **Visualisasi Grafik**: Diagram donat kondisi perangkat (*Baik*, *Perbaikan*, *Rusak*) serta grafik batang statistik tiket bulanan (tiket masuk vs tiket selesai).
- **Global Search & Notifikasi**: Pencarian cepat perangkat, kode tiket, atau user dari navbar, dilengkapi notifikasi tiket dan aktivitas terbaru (3 hari terakhir).

### 3. Manajemen Tiket & Riwayat Perbaikan
- **Alur Status Terstruktur**: `Open` → `Confirmed` → `Process` → `Completed` / `Failed` / `Canceled`.
- **Manajemen Staff/User**: Pengguna dapat memantau daftar perangkat yang ditugaskan serta melacak progres tiket laporan kerusakan miliknya secara mandiri.
- **Arsip Riwayat Kerusakan**: Pencatatan lengkap riwayat perbaikan, teknisi penanggung jawab, serta daftar tiket yang dibatalkan.

### 4. Master Data & Pengaturan Akun
- Pengelolaan data **Perangkat (Device)**, **Kategori**, **Lokasi**, **Departemen**, dan **User** (CRUD lengkap).
- Pengaturan mandiri akun pengguna untuk pembaruan **Email** dan **Kata Sandi**.

---

## Tech Stack

| Komponen | Teknologi |
| :--- | :--- |
| **Backend Framework** | Laravel (PHP 8.2+) |
| **Frontend & Styling** | Blade Template, Tailwind CSS, Alpine.js |
| **Build Tool** | Vite |
| **Database** | MySQL / MariaDB |
| **QR Code Integration** | QR Code API & HTML5 Camera Scanner |

---

## Struktur Proyek

```text
device-manager-pt-persada/
├── app/
│   ├── Http/Controllers/
│   │   ├── AccountSettingsController.php # Pembaruan email & password akun
│   │   ├── AdminController.php           # Statistik & grafik dashboard admin
│   │   ├── AdminTicketController.php     # Manajemen tiket & riwayat sisi admin
│   │   ├── AuthController.php            # Autentikasi & role-based redirect
│   │   ├── CategoryController.php        # Master data kategori perangkat
│   │   ├── DeviceController.php          # CRUD perangkat & tampilan publik QR
│   │   ├── GlobalSearchController.php    # Pencarian cepat navbar admin
│   │   ├── LocationController.php        # Master data lokasi & departemen
│   │   ├── TicketController.php          # Pelaporan tiket sisi user
│   │   └── UserManagementController.php  # Manajemen pengguna (CRUD)
│   └── Models/                           # Model Device, Ticket, User, Department, dll.
├── resources/views/
│   ├── admins/                           # Dashboard, kelola tiket, device, user, riwayat
│   ├── users/                            # Dashboard user, perangkat saya, tiket saya
│   ├── components/                       # Navbar, Sidebar, Modal pengaturan akun & QR
│   ├── device-details.blade.php          # Halaman publik hasil scan QR Code
│   └── login.blade.php                   # Halaman autentikasi pengguna
└── routes/
    └── web.php                           # Definisi rute publik, user, dan admin
```

---

## Panduan Instalasi & Menjalankan Lokal

### Prasyarat Sistem
- **PHP** >= 8.2 & **Composer**
- **Node.js** & **NPM**
- **MySQL** / **MariaDB** (Laragon / XAMPP / Docker)

### Langkah Instalasi

1. **Clone repositori & masuk ke direktori proyek**
   ```bash
   git clone [https://github.com/username/device-manager-pt-persada.git](https://github.com/username/device-manager-pt-persada.git)
   cd device-manager-pt-persada
   ```

2. **Install dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

3. **Salin dan konfigurasi file environment (`.env`)**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan pengaturan koneksi database pada file `.env`:
   ```env
   APP_NAME="P-TAMS"
   APP_URL=[http://127.0.0.1:8000](http://127.0.0.1:8000)

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=persada
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Jalankan migrasi & seeder database**
   ```bash
   php artisan migrate --seed
   ```

5. **Compile asset frontend & jalankan server lokal**
   ```bash
   npm run build
   php artisan serve
   ```
   Aplikasi dapat diakses melalui browser di `http://127.0.0.1:8000`.

---

## Daftar Rute Utama

| Akses | Method | Endpoint | Keterangan |
| :--- | :--- | :--- | :--- |
| **Publik** | `GET` | `/device/{kode_device}` | Halaman informasi perangkat via Scan QR |
| **Guest** | `GET` | `/login` | Halaman masuk sistem |
| **Auth** | `GET` | `/report-device/{kode_device?}` | Pengarah otomatis form buat tiket sesuai role |
| **User** | `GET` | `/dashboard` | Dashboard utama karyawan/staff |
| **User** | `GET` | `/mydevice` | Daftar perangkat yang ditugaskan ke user |
| **User** | `GET` | `/myticket` | Daftar tiket laporan kerusakan milik user |
| **User** | `GET` | `/create-ticket` | Form pelaporan kerusakan perangkat |
| **Admin** | `GET` | `/admin/dashboard` | Dashboard analitik & monitoring admin |
| **Admin** | `GET` | `/admin/ticket` | Manajemen seluruh laporan tiket |
| **Admin** | `GET` | `/admin/ticket/create` | Form pembuatan tiket kerusakan oleh admin |
| **Admin** | `GET` | `/admin/history` | Arsip riwayat perbaikan perangkat |
| **Admin** | `GET` | `/admin/device` | Manajemen inventaris perangkat & QR Code |
| **Admin** | `GET` | `/admin/user` | Manajemen akun pengguna sistem |

---

## Lisensi

Proyek ini dikembangkan untuk kebutuhan internal manajemen aset dan layanan teknis **PT Persada Teknologi Semesta** dan dirilis di bawah [MIT License](https://opensource.org/licenses/MIT).
