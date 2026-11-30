# Attendance Management

Aplikasi absensi karyawan berbasis Laravel untuk mencatat check-in/check-out, mengelola kehadiran, dan membuat rekap bulanan. Aplikasi memiliki dua peran: **Admin** dan **Karyawan**.

## Fitur

### Admin

- Dashboard ringkasan kehadiran hari ini.
- CRUD karyawan, reset kata sandi, dan soft delete.
- Melihat, memfilter, menambah, mengoreksi, dan menghapus kehadiran.
- Input izin, sakit, atau cuti untuk satu hari maupun rentang hari kerja.
- Rekap bulanan seluruh karyawan dengan total halaman.
- Export CSV rekap bulanan.

### Karyawan

- Dashboard check-in dan check-out harian.
- Deteksi keterlambatan otomatis setelah pukul 08:00.
- Riwayat absensi bulanan.
- Rekap hadir, terlambat, izin, sakit, cuti, alfa, dan total jam kerja.
- Pengelolaan profil dan kata sandi.

### Aturan Utama

- Satu karyawan hanya memiliki satu catatan absensi per tanggal.
- Check-out hanya dapat dilakukan setelah check-in.
- Check-in pada hari yang sudah berstatus izin, sakit, atau cuti ditolak.
- Zona waktu aplikasi: `Asia/Jakarta`.
- Tidak ada registrasi publik; akun karyawan dibuat oleh admin.

## Teknologi

- Laravel 13
- PHP 8.3
- MySQL 8.4
- Blade + Bootstrap 5.3.3 (CDN)
- Laravel Breeze (Blade)
- PHPUnit 12
- Laravel Pint

Aplikasi tidak memakai Vite/npm. Aset tampilan dimuat melalui CDN.

## Instalasi Lokal

Prasyarat: PHP 8.3+, Composer, MySQL 8+, dan Laragon (opsional).

1. Masuk ke folder proyek.

   ```bash
   cd "D:\Proyek Aplikasi\Attendance Management"
   ```

2. Pasang dependensi PHP.

   ```bash
   composer install
   ```

3. Salin environment.

   ```powershell
   Copy-Item .env.example .env
   ```

4. Buat application key.

   ```bash
   php artisan key:generate
   ```

5. Pastikan MySQL berjalan, lalu buat database bernama `attendance_management`.

   ```sql
   CREATE DATABASE attendance_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

   Jika memakai Laragon, klik **Start All** agar MySQL aktif sebelum menjalankan migrasi.

6. Sesuaikan koneksi database di `.env`.

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=attendance_management
   DB_USERNAME=root
   DB_PASSWORD=
   ```

7. Jalankan migrasi dan seeder.

   ```bash
   php artisan migrate --seed
   ```

   Pada lingkungan `local` atau `demo`, seeder membuat admin, 10 karyawan contoh, dan absensi beberapa bulan. Pada lingkungan lain, hanya akun admin yang dibuat.

8. Jalankan aplikasi.

   ```bash
   php artisan serve
   ```

   Buka `http://127.0.0.1:8000`.

Jika memakai Laragon, arahkan document root ke folder `public` atau gunakan virtual host Laragon.

## Akun Demo

| Peran | Email | Kata sandi |
| --- | --- | --- |
| Admin | `admin@example.com` | `password` |
| Karyawan | `budi@example.com` | `password` |
| Karyawan | `siti@example.com` | `password` |

`DemoSeeder` juga membuat delapan karyawan contoh lain dengan domain `@example.com`.

> Ganti kata sandi admin default sebelum aplikasi dipakai di produksi.

## Seeder

```bash
# Reset database lokal lalu jalankan seeder (jangan di produksi)
php artisan migrate:fresh --seed

# Khusus data demo (hanya lokal/demo)
php artisan db:seed --class=DemoSeeder
```

`DemoSeeder` bersifat idempotent: akun diperbarui, sedangkan absensi pada rentang demo dibuat ulang agar tidak menggandakan data. Seeder ini menolak berjalan di luar lingkungan `local` atau `demo`.

## Pengujian

```bash
php artisan test
php artisan test --stop-on-failure
php vendor/bin/pint --test
```

Pengujian memakai **SQLite in-memory** melalui `phpunit.xml` (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`). Pilihan ini dipakai karena seluruh fitur aplikasi kompatibel dengan SQLite dan test tidak menyentuh database MySQL pengembangan. Setiap test memakai `RefreshDatabase`, sehingga data test selalu bersih.

Panduan UAT manual tersedia di [`docs/UAT.md`](docs/UAT.md).

## Struktur Folder Penting

```text
app/
  Enums/                 Role dan AttendanceStatus
  Http/Controllers/      Controller admin, karyawan, auth, profil
  Http/Middleware/       Middleware role
  Http/Requests/         Form Request validasi
  Models/                User dan Attendance
  Policies/              Policy kepemilikan absensi
  Services/              Logika absensi, rekap, laporan, dan CSV
database/
  factories/             Factory User dan Attendance
  migrations/            Skema database
  seeders/               AdminSeeder, EmployeeSeeder, DemoSeeder
docs/
  PLAN.md                Rencana dan status pengembangan
  UAT.md                 Checklist pengujian manual
resources/views/
  admin/                 Halaman admin
  employee/              Halaman karyawan
  auth/                  Halaman autentikasi
  components/            Komponen Blade
routes/web.php           Route aplikasi
tests/Feature/           Test fitur
```

## Deployment

1. Set environment produksi di `.env`:

   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://absensi.example.com
   APP_TIMEZONE=Asia/Jakarta
   ```

2. Ganti kata sandi admin default sebelum aplikasi dapat diakses publik.
3. Backup database terlebih dahulu, lalu jalankan migrasi:

   ```bash
   php artisan migrate --force
   ```

4. Jangan jalankan `DemoSeeder` atau `php artisan migrate:fresh` di produksi.
5. Cache konfigurasi, route, dan view:

   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

6. Backup database secara berkala. Contoh backup manual:

   ```bash
   mysqldump -u root -p attendance_management > backup-attendance-YYYYMMDD.sql
   ```

   Simpan backup di lokasi terpisah dari server aplikasi, lindungi aksesnya, dan uji proses restore secara berkala.

7. Zona waktu aplikasi harus tetap `Asia/Jakarta`. Perubahan zona waktu dapat menggeser tanggal dan jam absensi, sehingga lakukan migrasi data secara hati-hati jika benar-benar diperlukan.

8. Pastikan `.env` tidak masuk repository dan kredensial database produksi tidak memakai akun default pengembangan.

## Keamanan

- Route admin dilindungi `auth` + `role:admin`.
- Route karyawan dilindungi `auth` + `role:karyawan`.
- Form POST/PUT/PATCH/DELETE memakai CSRF token.
- Input divalidasi melalui Form Request.
- Data karyawan selalu diambil dari user yang sedang login, bukan dari `user_id` request.
- Export CSV melindungi sel dari formula injection.
- `.env` diabaikan oleh Git.

## Lisensi

Aplikasi ini menggunakan Laravel yang dirilis dengan lisensi MIT.
