# NOC IPAM

**NOC IPAM** adalah aplikasi berbasis Laravel untuk mengelola inventaris alamat IP, subnet/VLAN, perangkat jaringan, node POP, dan pengguna NOC dalam satu dashboard operasional.

Proyek ini memiliki kalkulator IPv4 dan pembagian VLSM, status alokasi IP, manajemen hak akses granular, serta fitur import/export data.

## Fitur Utama

- Inventaris subnet dan CIDR berdasarkan VLAN, kategori, dan node POP.
- Manajemen IP host beserta perangkat, interface, status, dan catatan.
- Status IP: `Active`, `Reserved`, dan `Free`, termasuk perubahan status cepat.
- Kalkulator subnet IPv4, network/broadcast address, wildcard mask, dan host usable.
- Pembagian VLSM menjadi blok-blok dengan prefix yang ditentukan.
- Kirim hasil kalkulator langsung ke formulir tambah subnet IPAM.
- Pencarian dan filter inventory berdasarkan VLAN, CIDR, kategori, node, perangkat, atau IP.
- Login menggunakan username atau email.
- Dua peran pengguna:
  - **Admin**: akses penuh, termasuk manajemen pengguna.
  - **NOC/User**: akses berdasarkan izin granular yang ditentukan admin.
- Kelola akun NOC, role, status aktif/nonaktif, dan hak akses.
- Export data ke JSON dan CSV.
- Import backup JSON.
- Reset database ke topologi awal ISP.
- Interface responsif dengan Tailwind CSS dan Alpine.js.

## Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 13 |
| Bahasa backend | PHP 8.3 |
| Database | SQLite atau MySQL |
| Frontend | Blade, Alpine.js |
| CSS | Tailwind CSS 3 |
| Asset bundler | Vite 5 |
| HTTP client | Axios dan Fetch API |
| Pengujian | PHPUnit 12 |

## Persyaratan

- Windows dengan Laragon atau web server setara.
- PHP **8.3** atau lebih baru.
- Composer.
- Node.js dan npm.
- Ekstensi PHP yang diperlukan Laravel, misalnya `pdo_sqlite` atau `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, dan `ctype`.

Pada Laragon, pastikan PHP dan Node.js tersedia melalui PATH atau terminal Laragon agar perintah di bawah dapat dijalankan.

## Instalasi Cepat

Masuk ke direktori proyek:

```powershell
cd C:\laragon\www\noc-ipam\ipam
```

### 1. Instal dependency

```powershell
composer install
npm install
```

### 2. Buat file konfigurasi

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Jika SQLite digunakan, buat file database bila belum tersedia:

```powershell
New-Item -ItemType File -Force database\database.sqlite
```

Konfigurasi SQLite pada `.env`:

```dotenv
DB_CONNECTION=sqlite
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Jika menggunakan MySQL, contoh konfigurasi:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=noc_ipam
DB_USERNAME=root
DB_PASSWORD=
```

Buat database `noc_ipam` terlebih dahulu melalui phpMyAdmin atau MySQL CLI.

### 3. Jalankan migrasi dan seeder

```powershell
php artisan migrate
php artisan db:seed
```

Seeder membuat akun default serta topologi awal ISP.

### 4. Bangun asset frontend

Untuk sekali build:

```powershell
npm run build
```

Untuk development dengan hot reload:

```powershell
composer run dev
```

Perintah `composer run dev` menjalankan server Laravel, queue listener, log viewer, dan Vite secara bersamaan.

Alternatif manual:

```powershell
php artisan serve
npm run dev
```

Buka aplikasi melalui URL yang ditampilkan Artisan, umumnya:

```text
http://127.0.0.1:8000
```

Untuk Laragon Virtual Host, arahkan document root ke folder:

```text
C:\laragon\www\noc-ipam\ipam\public
```

## Akun Default

| Peran | Username | Password | Deskripsi |
|---|---|---|---|
| Admin | `admin` | `admin123` | Akses penuh, termasuk Kelola User |
| NOC | `noc` | `noc123` | User operator dengan izin bawaan |

> **Penting:** ganti password akun bawaan sebelum aplikasi dipasang di lingkungan produksi.

## Hak Akses

Admin selalu memiliki seluruh hak akses.

| Izin | Keterangan |
|---|---|
| `manage_subnets` | Tambah, ubah, dan hapus subnet/VLAN |
| `manage_hosts` | Tambah, ubah, hapus, dan ubah status host IP |
| `use_calculator` | Mengakses kalkulator subnet dan VLSM |
| `import_export` | Import JSON serta export JSON/CSV |
| `reset_default` | Mengembalikan data ke topologi awal |
| `manage_users` | Mengelola akun pengguna; khusus Admin |

Hak izin bawaan untuk akun NOC adalah:

- `manage_subnets`
- `manage_hosts`
- `use_calculator`
- `import_export`

Akun NOC dapat dibuat atau diubah dari menu **Kelola User**.

## Penggunaan

### IPAM Inventory

1. Login ke dashboard.
2. Gunakan pencarian dan filter untuk menemukan subnet atau node.
3. Pilih subnet untuk membuka drawer detail host.
4. Tambah atau ubah subnet melalui tombol **Tambah Subnet**.
5. Tambah atau ubah host IP beserta interface dan statusnya.
6. Klik status host untuk mengubah urutan:

```text
Active -> Reserved -> Free -> Active
```

### Subnet Calculator

Masukkan alamat jaringan dan prefix CIDR, lalu sistem menampilkan:

- Network address
- Broadcast address
- First usable address
- Last usable address
- Jumlah IP total
- Jumlah host usable
- Wildcard mask
- Hasil pembagian VLSM

Jika pengguna memiliki izin `manage_subnets`, hasil perhitungan dapat dikirim ke formulir tambah subnet.

### Backup dan Restore

Menu **Data & Backup** menyediakan:

- **Export Backup JSON** untuk menyimpan seluruh subnet beserta host.
- **Import Backup JSON** untuk mengganti seluruh data IPAM.
- **Export Laporan CSV** untuk laporan tabular.
- **Reset Topologi Default** untuk memulihkan data awal.

Contoh struktur JSON import/export:

```json
[
  {
    "vlan": "VLAN 115",
    "cidr": "172.24.26.0/30",
    "category": "PTP Transport",
    "node": "POP Timur",
    "description": "Link point-to-point",
    "hosts": [
      {
        "ip": "172.24.26.1",
        "device": "RO CORE",
        "iface": "vlan115",
        "status": "Active",
        "note": "Gateway"
      }
    ]
  }
]
```

Kategori subnet yang valid:

- `Management`
- `PTP Transport`
- `PPPoE`
- `Local/Lab`

## Struktur Proyek

```text
app/
  Http/Controllers/       Controller autentikasi, IPAM, dan user
  Models/                 Model User, Subnet, dan IpHost
  Support/                Topologi awal ISP
database/
  migrations/             Skema pengguna, subnet, dan host IP
  seeders/                Akun default dan topologi awal
resources/
  js/ipamApp.js           State dan interaksi dashboard dengan Alpine.js
  views/dashboard.blade.php
  views/partials/         Komponen tab, tabel, dan modal
routes/web.php            Rute halaman dan API internal
tests/Feature/            Pengujian login, IPAM, dan manajemen user
public/build/             Asset hasil build Vite
```

## Endpoint Utama

Seluruh endpoint IPAM dan pengguna memerlukan login aktif.

| Metode | Endpoint | Izin | Fungsi |
|---|---|---|---|
| POST | `/login` | Guest | Login |
| POST | `/logout` | Auth | Logout |
| PUT | `/api/profile/password` | Auth | Ubah password sendiri |
| GET | `/api/ipam/state` | Auth | Ambil state terbaru |
| POST | `/api/subnets` | `manage_subnets` | Tambah subnet |
| PUT | `/api/subnets/{subnet}` | `manage_subnets` | Ubah subnet |
| DELETE | `/api/subnets/{subnet}` | `manage_subnets` | Hapus subnet |
| POST | `/api/subnets/{subnet}/hosts` | `manage_hosts` | Tambah host |
| PUT | `/api/hosts/{host}` | `manage_hosts` | Ubah host |
| DELETE | `/api/hosts/{host}` | `manage_hosts` | Hapus host |
| PATCH | `/api/hosts/{host}/cycle-status` | `manage_hosts` | Siklus status host |
| POST | `/api/ipam/import` | `import_export` | Import JSON |
| POST | `/api/ipam/reset-default` | `reset_default` | Reset topologi |
| GET | `/api/users` | Admin | Daftar pengguna |
| POST | `/api/users` | Admin | Tambah pengguna |
| PUT | `/api/users/{user}` | Admin | Ubah pengguna |
| DELETE | `/api/users/{user}` | Admin | Hapus pengguna |

## Pengujian

Pastikan database MySQL untuk pengujian telah tersedia, misalnya `noc_ipam_test`.

Konfigurasi pengujian default pada `phpunit.xml`:

```text
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=noc_ipam_test
DB_USERNAME=root
DB_PASSWORD=
```

Buat database dan jalankan:

```powershell
php artisan test
```

Untuk membuat ulang cache konfigurasi:

```powershell
php artisan optimize:clear
```

## Perintah Umum

```powershell
# Migrasi database
php artisan migrate

# Kembalikan dan migrasi ulang database
php artisan migrate:fresh

# Migrasi ulang sekaligus seed data
php artisan migrate:fresh --seed

# Jalankan server Laravel
php artisan serve

# Jalankan Vite
npm run dev

# Build aset untuk production
npm run build

# Jalankan pengujian
php artisan test

# Format kode dengan Laravel Pint
./vendor/bin/pint
```

## Deployment Ringkas

1. Konfigurasi `.env` untuk lingkungan production dan database yang digunakan.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, serta `APP_URL` yang sesuai.
3. Generate application key.
4. Jalankan dependency production:

```powershell
composer install --optimize-autoloader --no-dev
npm install
npm run build
php artisan migrate --force
php artisan optimize
```

5. Berikan hak tulis untuk folder `storage` dan `bootstrap/cache`.
6. Pastikan document root web server mengarah ke folder `public`.
7. Ganti seluruh password akun bawaan.

## Troubleshooting

### Error database SQLite

Pastikan file database tersedia dan ekstensi PDO SQLite aktif:

```powershell
New-Item -ItemType File -Force database\database.sqlite
php -m | Select-String sqlite
php artisan migrate
```

### Error MySQL connection refused

- Pastikan MySQL di Laragon sudah berjalan.
- Periksa `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
- Jalankan `php artisan config:clear`.

### Asset frontend tidak berubah

```powershell
npm run build
php artisan optimize:clear
```

### Permission atau sesi bermasalah

```powershell
php artisan cache:clear
php artisan view:clear
php artisan config:clear
```
