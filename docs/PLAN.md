# Rencana Pengembangan Attendance Management

Dokumen ini mencatat status pengembangan aplikasi absensi karyawan berbasis Laravel dan MySQL.

## Ringkasan Stack

- Laravel 13 + PHP 8.3
- MySQL 8.4
- Blade + Bootstrap 5.3.3 (CDN)
- Autentikasi Laravel Breeze (Blade)
- Zona waktu aplikasi: Asia/Jakarta

## Status Tahap

| Tahap | Fokus | Status |
| --- | --- | --- |
| 0 | Audit dan persiapan lingkungan | Selesai |
| 1 | Fondasi aplikasi, role, autentikasi, dan navigasi | Selesai |
| 2 | Manajemen karyawan oleh admin | Selesai |
| 3 | Absensi karyawan (check-in/check-out) | Selesai |
| 4 | Riwayat dan rekap absensi karyawan | Selesai |
| 5 | Manajemen kehadiran oleh admin | Selesai |
| 6 | Dashboard admin | Selesai |
| 7 | Rekap bulanan dan ekspor CSV | Selesai |
| 8 | Audit UI, responsif, validasi, dan konsistensi Bahasa Indonesia | Selesai |
| 9 | Pengujian akhir, dokumentasi, dan serah terima | Selesai |

## Catatan Tahap 0-8

- Tahap 0-2: setup Laravel, Bootstrap, role admin/karyawan, soft delete, middleware, CRUD karyawan, reset password, navbar, dan error page dasar.
- Tahap 3: model dan migrasi absensi, aturan satu absensi per hari, check-in/check-out, deteksi keterlambatan, dashboard karyawan.
- Tahap 4: rekap karyawan, riwayat per bulan, perhitungan alfa dan durasi kerja, policy kepemilikan data.
- Tahap 5: CRUD kehadiran admin, filter tanggal/rentang/karyawan/status, input izin/sakit/cuti satu hari atau rentang hari kerja, koreksi absensi, modal hapus.
- Tahap 6: dashboard admin dengan ringkasan hari ini, daftar semua karyawan aktif, sorting terlambat/belum check-in, pagination, dan refresh otomatis.
- Tahap 7: rekap bulanan seluruh karyawan, filter bulan/tahun/karyawan, total halaman, tautan ke detail kehadiran, ekspor CSV dengan delimiter titik koma dan UTF-8 BOM.
- Verifikasi terakhir Tahap 7: 99 test lulus, 502 assertion, Laravel Pint lulus, route rekap tersedia, dan view cache berhasil.
- Verifikasi Tahap 8: 99 test lulus, 502 assertion, Laravel Pint lulus, route list valid, dan view cache berhasil; tes manual Tahap 8 dinyatakan lolos.

## Fokus Tahap 8

- Audit seluruh halaman: login, dashboard, karyawan, kehadiran, riwayat, rekap, profil, dan error page.
- Konsistensi Bahasa Indonesia pada label, tombol, judul, pesan validasi, dan empty state.
- Komponen alert Bootstrap yang konsisten dan dapat ditutup.
- Tombol submit nonaktif saat diproses untuk mencegah klik ganda.
- Validasi inline, nilai lama form, badge status, modal konfirmasi hapus, dan empty state dengan aksi yang relevan.
- Responsif hingga lebar 360px, aksesibilitas dasar, dan judul halaman.
- Halaman error 403, 404, 419, dan 500.
- Tidak menambah fitur baru dan tidak mengubah logika bisnis.

## Progres Tahap 8

- Menambahkan `lang/id/validation.php`, `auth.php`, `passwords.php`, dan `pagination.php`.
- Menambahkan komponen `x-alert` dan `x-empty-state`.
- Menambahkan judul halaman pada layout aplikasi dan tamu.
- Menambahkan pengunci tombol submit global untuk mencegah klik ganda.
- Menyeragamkan label Peran dan Kata Sandi pada halaman karyawan.
- Menambahkan aksi pada empty state karyawan, kehadiran, rekap, dashboard admin, dan riwayat.
- Menambahkan halaman error 419 dan 500.
- Menambahkan `aria-current`, `aria-label`, `aria-live`, dan `role="alert"` pada elemen terkait.
- Verifikasi sementara: 99 test lulus, 502 assertion, Laravel Pint lulus, route list valid, dan view cache berhasil.

## Kriteria Selesai Tahap 8

- Semua halaman dapat digunakan pada layar kecil tanpa overflow yang merusak.
- Tidak ada teks Inggris yang tersisa pada alur utama.
- Semua form menampilkan error validasi di bawah input terkait.
- Semua aksi destruktif memakai modal konfirmasi.
- Semua test Tahap 1-7 tetap lulus.

## Fokus Tahap 9

- Menjalankan automated test dan QA akhir untuk seluruh alur admin dan karyawan.
- Memakai database test terpisah dari data pengembangan; SQLite in-memory dipakai karena seluruh fitur kompatibel dan tidak menyentuh database MySQL lokal.
- Menutup celah pengujian pada batas waktu check-in, status izin/sakit/cuti, kepemilikan data, dan konsistensi rekap admin-karyawan.
- Memastikan factory memiliki state admin dan karyawan yang jelas.
- Menyediakan `DemoSeeder` lokal berisi 8-10 karyawan dan absensi beberapa bulan dengan variasi status.
- Membuat panduan UAT manual, audit keamanan/kesiapan rilis, dan README instalasi.
- Tidak menambah fitur baru; bug diperbaiki dengan perubahan minimal dan dicatat.

## Progres Tahap 9

- Status Tahap 0-8 ditandai selesai setelah Tahap 8 lolos tes manual.
- Test memakai SQLite in-memory melalui `phpunit.xml`; seluruh test memakai `RefreshDatabase` dan tidak menyentuh database MySQL pengembangan.
- `UserFactory` memiliki state `admin()` dan `karyawan()`.
- Menambahkan Form Request untuk reset kata sandi, ubah kata sandi, dan hapus akun.
- Menambahkan test batas check-in `07:59:59`, penolakan check-in untuk izin/sakit/cuti, penolakan `user_id` dari request, kepemilikan riwayat, dan konsistensi rekap admin-karyawan.
- Menambahkan `DemoSeeder` berisi 10 karyawan dan absensi empat bulan dengan variasi status; seeder hanya berjalan di `local`/`demo` dan idempotent.
- `DatabaseSeeder` menjalankan `AdminSeeder` dan `DemoSeeder` hanya untuk lokal/demo; data karyawan demo tidak dibuat di produksi.
- Menambahkan `docs/UAT.md` dengan skenario admin, karyawan, UI, aksesibilitas, keamanan, dan kesiapan rilis.
- Menulis ulang `README.md`, menambahkan panduan Deployment dan backup database, serta membersihkan `.env.example` dari konfigurasi Vite yang tidak dipakai.
- Menghapus route, controller, view, dan test konfirmasi kata sandi yang tidak dipakai.
- Audit keamanan: route admin/karyawan memakai middleware role, form memakai CSRF, input memakai Form Request, `.env` diabaikan Git, dan tidak ada `user_id` dari request pada fitur karyawan.
- Uji instalasi dari nol pada salinan sementara dan database terpisah berhasil: `composer install`, `key:generate`, `migrate --seed`, dan server lokal menghasilkan halaman login HTTP 200.
- Verifikasi akhir Tahap 9: 103 test lulus, 530 assertion, Laravel Pint lulus, dan view cache berhasil.
- Tidak ada bug kritis yang ditemukan pada pengujian akhir.

## Kriteria Selesai Tahap 9

- Seluruh automated test lulus.
- Panduan UAT dan README tersedia.
- Seeder demo terisolasi dari produksi.
- Audit keamanan dan kesiapan rilis selesai.
- Aplikasi siap diserahkan.

## Ringkasan Akhir

### Fitur yang Ada

- Autentikasi login/logout, reset kata sandi, profil, dan pembatasan akses berdasarkan peran Admin/Karyawan.
- Admin: dashboard ringkasan hari ini, CRUD karyawan, reset kata sandi, soft delete, CRUD kehadiran, filter kehadiran, input izin/sakit/cuti satu hari atau rentang hari kerja, rekap bulanan, dan export CSV.
- Karyawan: check-in/check-out, deteksi keterlambatan, riwayat absensi bulanan, rekap status dan jam kerja, serta pengelolaan profil.
- Tampilan Blade + Bootstrap responsif, teks Bahasa Indonesia, empty state, alert, modal konfirmasi, dan halaman error 403/404/419/500.
- Automated test, panduan UAT, README instalasi, dan panduan deployment.

### Keputusan Teknis

- Laravel 13, PHP 8.3, MySQL 8.4, Blade, dan Bootstrap 5.3.3 melalui CDN; tidak memakai Vite/npm.
- Peran disimpan sebagai enum dan dijaga middleware `role`; kepemilikan data dijaga policy.
- Logika absensi, rekap, laporan, dan CSV dipisahkan ke service agar konsisten antara tampilan admin dan karyawan.
- Validasi input memakai Form Request; form mutasi memakai CSRF.
- Satu absensi per karyawan per tanggal dijaga kombinasi validasi aplikasi dan unique index database.
- Zona waktu aplikasi `Asia/Jakarta`; perhitungan durasi memakai jam masuk/keluar pada tanggal yang sama.
- CSV memakai delimiter titik koma, UTF-8 BOM, dan sanitasi formula untuk kompatibilitas Excel Indonesia.
- Test memakai SQLite in-memory dan `RefreshDatabase`, terpisah dari database pengembangan.
- Data demo hanya dibuat oleh `DemoSeeder` pada lingkungan `local`/`demo`; produksi hanya menyiapkan akun admin.

### Hal yang Sengaja Belum Ada

- **Hari libur nasional dan kalender libur:** saat ini alfa dihitung pada hari kerja Senin-Jumat, tanpa pengecualian tanggal libur. Penambahan fitur ini memerlukan tabel hari libur dan penyesuaian rekap.
- Shift kerja, lembur, jam fleksibel, dan banyak sesi check-in/check-out per hari.
- Saldo cuti, pengajuan izin/cuti oleh karyawan, dan alur persetujuan berjenjang.
- Absensi berbasis lokasi/geofence, wajah, fingerprint, atau integrasi mesin absensi.
- Notifikasi email/WhatsApp, API mobile, aplikasi mobile, dan integrasi payroll.
- Import Excel, audit log perubahan data, multi-tenant, dan backup otomatis terjadwal.
