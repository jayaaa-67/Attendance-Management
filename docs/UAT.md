# Panduan UAT Attendance Management

Dokumen ini dipakai untuk pengujian manual akhir sebelum aplikasi diserahkan. Jalankan pengujian pada lingkungan lokal/demo, bukan database produksi.

## Persiapan

1. Siapkan database demo:

   ```bash
   php artisan migrate:fresh --seed
   ```

2. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

3. Buka `http://127.0.0.1:8000`.
4. Gunakan akun berikut:

   | Peran | Email | Kata sandi |
   | --- | --- | --- |
   | Admin | `admin@example.com` | `password` |
   | Karyawan | `budi@example.com` | `password` |
   | Karyawan | `siti@example.com` | `password` |

5. `DemoSeeder` membuat 10 karyawan contoh dan absensi beberapa bulan. Data ini hanya untuk lokal/demo.

## Skenario Admin

| No | Skenario | Langkah | Hasil yang Diharapkan | Status |
| --- | --- | --- | --- | --- |
| A1 | Login admin | Buka `/login`, masukkan akun admin | Diarahkan ke dashboard admin; menu admin tampil | [ ] Lulus [ ] Gagal |
| A2 | Ringkasan dashboard | Buka dashboard admin | Total karyawan aktif, hadir, terlambat, izin/sakit/cuti, dan belum check-in tampil | [ ] Lulus [ ] Gagal |
| A3 | Daftar dashboard | Perhatikan daftar karyawan hari ini | Semua karyawan aktif tampil; yang terlambat/belum check-in mudah dikenali | [ ] Lulus [ ] Gagal |
| A4 | Pencarian karyawan | Buka menu Karyawan, cari nama/NIP/email | Hasil sesuai kata kunci; pagination tetap membawa filter | [ ] Lulus [ ] Gagal |
| A5 | Tambah karyawan | Isi form karyawan valid lalu simpan | Karyawan baru muncul; dapat login dengan kata sandi yang diatur | [ ] Lulus [ ] Gagal |
| A6 | Validasi karyawan | Kirim form kosong, email duplikat, NIP duplikat | Pesan validasi Bahasa Indonesia tampil di bawah input; data tidak tersimpan | [ ] Lulus [ ] Gagal |
| A7 | Edit karyawan | Ubah nama/jabatan/NIP lalu simpan | Perubahan tersimpan dan tampil di daftar | [ ] Lulus [ ] Gagal |
| A8 | Reset kata sandi | Klik reset kata sandi karyawan, isi kata sandi baru | Kata sandi baru dapat dipakai login | [ ] Lulus [ ] Gagal |
| A9 | Hapus karyawan | Hapus karyawan lewat modal konfirmasi | Karyawan hilang dari daftar aktif; data historis tetap aman | [ ] Lulus [ ] Gagal |
| A10 | Filter kehadiran | Buka Kehadiran, filter tanggal/rentang/karyawan/status | Hanya data yang sesuai filter tampil; filter tetap saat pindah halaman | [ ] Lulus [ ] Gagal |
| A11 | Input izin satu hari | Tambah kehadiran status Izin pada satu tanggal | Tercatat satu data izin tanpa jam masuk/keluar | [ ] Lulus [ ] Gagal |
| A12 | Input cuti beberapa hari | Pilih rentang beberapa hari kerja | Hanya hari kerja yang dibuat; Sabtu/Minggu tidak dibuat | [ ] Lulus [ ] Gagal |
| A13 | Konflik rentang | Buat cuti pada tanggal yang sudah punya absensi | Muncul pesan konflik; tidak ada data setengah tersimpan | [ ] Lulus [ ] Gagal |
| A14 | Koreksi kehadiran | Edit absensi, ubah jam masuk melewati 08:00 | Status berubah menjadi Terlambat; jam keluar tetap tervalidasi | [ ] Lulus [ ] Gagal |
| A15 | Hapus kehadiran | Hapus data kehadiran lewat modal | Data terhapus setelah konfirmasi | [ ] Lulus [ ] Gagal |
| A16 | Rekap bulanan | Buka Rekap, pilih bulan/tahun/karyawan | Baris rekap, total halaman, dan tautan detail sesuai filter | [ ] Lulus [ ] Gagal |
| A17 | Konsistensi rekap | Bandingkan rekap admin dengan riwayat karyawan yang sama | Angka hadir, terlambat, izin, sakit, cuti, alfa, dan jam kerja sama | [ ] Lulus [ ] Gagal |
| A18 | Export CSV | Klik Export CSV | File `rekap-absensi-YYYY-MM.csv` terunduh; pemisah titik koma; karakter Indonesia terbaca | [ ] Lulus [ ] Gagal |
| A19 | Keamanan CSV | Buat nama/NIP berawalan `=`, `+`, `-`, atau `@`, lalu export | Nilai diberi awalan `'` agar tidak dieksekusi sebagai formula | [ ] Lulus [ ] Gagal |
| A20 | Akses admin | Login sebagai karyawan lalu buka `/admin/dashboard` | Mendapat halaman 403, bukan data admin | [ ] Lulus [ ] Gagal |
| A21 | Tamu | Buka halaman admin tanpa login | Diarahkan ke halaman login | [ ] Lulus [ ] Gagal |

## Skenario Karyawan

| No | Skenario | Langkah | Hasil yang Diharapkan | Status |
| --- | --- | --- | --- | --- |
| K1 | Login karyawan | Login dengan akun karyawan | Diarahkan ke dashboard karyawan; menu karyawan tampil | [ ] Lulus [ ] Gagal |
| K2 | Check-in tepat waktu | Check-in sebelum atau tepat pukul 08:00 | Status Hadir; jam masuk tercatat; tombol check-in tidak aktif lagi | [ ] Lulus [ ] Gagal |
| K3 | Check-in terlambat | Check-in setelah pukul 08:00 | Status Terlambat; jam masuk tercatat | [ ] Lulus [ ] Gagal |
| K4 | Check-in ganda | Klik check-in lagi pada hari yang sama | Muncul pesan sudah memiliki absensi; tidak ada data ganda | [ ] Lulus [ ] Gagal |
| K5 | Check-out tanpa check-in | Buka akun yang belum check-in, klik check-out | Muncul pesan belum check-in; tidak ada data dibuat | [ ] Lulus [ ] Gagal |
| K6 | Check-out normal | Setelah check-in, klik check-out | Jam keluar dan durasi kerja tampil | [ ] Lulus [ ] Gagal |
| K7 | Check-out ganda | Klik check-out lagi | Muncul pesan sudah check-out; durasi tidak berubah | [ ] Lulus [ ] Gagal |
| K8 | Check-in saat izin | Minta admin membuat status Izin hari ini, lalu check-in | Ditolak dengan pesan status Izin | [ ] Lulus [ ] Gagal |
| K9 | Check-in saat sakit/cuti | Ulangi dengan status Sakit dan Cuti | Ditolak dengan pesan status yang sesuai | [ ] Lulus [ ] Gagal |
| K10 | Check-out saat izin/sakit/cuti | Klik check-out pada hari berstatus izin/sakit/cuti | Ditolak; data tidak berubah | [ ] Lulus [ ] Gagal |
| K11 | Riwayat bulanan | Buka Riwayat, pilih bulan/tahun | Hanya data milik sendiri pada periode itu yang tampil | [ ] Lulus [ ] Gagal |
| K12 | Pagination riwayat | Buat lebih dari 15 data sebulan | Halaman kedua tersedia; filter bulan/tahun tetap terbawa | [ ] Lulus [ ] Gagal |
| K13 | Rekap karyawan | Periksa ringkasan riwayat | Hadir, terlambat, izin, sakit, cuti, alfa, dan total jam kerja benar | [ ] Lulus [ ] Gagal |
| K14 | Alfa | Periksa bulan berjalan | Hari ini dan tanggal sebelum akun dibuat tidak dihitung alfa | [ ] Lulus [ ] Gagal |
| K15 | Kepemilikan data | Coba akses riwayat karyawan lain lewat URL/parameter | Data karyawan lain tidak tampil | [ ] Lulus [ ] Gagal |
| K16 | Profil | Ubah nama/email di halaman profil | Perubahan tersimpan; email baru harus valid dan unik | [ ] Lulus [ ] Gagal |
| K17 | Ubah kata sandi | Isi kata sandi saat ini dan kata sandi baru | Kata sandi baru dapat dipakai login | [ ] Lulus [ ] Gagal |
| K18 | Hapus akun | Hapus akun dengan kata sandi benar | Akun keluar dan tidak dapat login lagi | [ ] Lulus [ ] Gagal |
| K19 | Akses karyawan | Login sebagai admin lalu buka `/employee/dashboard` | Mendapat halaman 403, bukan data karyawan | [ ] Lulus [ ] Gagal |
| K20 | Registrasi tertutup | Buka `/register` | Halaman 404; tidak ada pendaftaran publik | [ ] Lulus [ ] Gagal |
| K21 | Tamu | Buka halaman karyawan tanpa login | Diarahkan ke halaman login | [ ] Lulus [ ] Gagal |

## Pemeriksaan UI dan Aksesibilitas

| No | Pemeriksaan | Hasil yang Diharapkan | Status |
| --- | --- | --- | --- |
| U1 | Lebar 360px | Tidak ada overflow horizontal; tombol dan tabel tetap dapat dipakai | [ ] Lulus [ ] Gagal |
| U2 | Lebar 768px dan desktop | Layout rapi; navigasi dan tabel tidak terpotong | [ ] Lulus [ ] Gagal |
| U3 | Navigasi keyboard | Semua tombol/link utama dapat dicapai dengan Tab; fokus terlihat | [ ] Lulus [ ] Gagal |
| U4 | Label form | Setiap input punya label yang terbaca | [ ] Lulus [ ] Gagal |
| U5 | Pesan alert | Alert sukses/gagal tampil jelas dan dapat ditutup | [ ] Lulus [ ] Gagal |
| U6 | Empty state | Daftar kosong menampilkan penjelasan dan aksi yang relevan | [ ] Lulus [ ] Gagal |
| U7 | Konfirmasi hapus | Semua aksi hapus memakai modal konfirmasi | [ ] Lulus [ ] Gagal |
| U8 | Halaman error | 403, 404, 419, dan 500 tampil rapi dan berbahasa Indonesia | [ ] Lulus [ ] Gagal |
| U9 | Zona waktu | Jam check-in/check-out dan tanggal mengikuti Asia/Jakarta | [ ] Lulus [ ] Gagal |
| U10 | Bahasa | Alur utama konsisten Bahasa Indonesia | [ ] Lulus [ ] Gagal |

## Pemeriksaan Kesiapan Rilis

| No | Pemeriksaan | Hasil yang Diharapkan | Status |
| --- | --- | --- | --- |
| R1 | `php artisan test` | Seluruh test lulus | [ ] Lulus [ ] Gagal |
| R2 | `php vendor/bin/pint --test` | Tidak ada pelanggaran gaya kode | [ ] Lulus [ ] Gagal |
| R3 | `php artisan route:list -v` | Route admin memakai `auth` + `role:admin`; route karyawan memakai `auth` + `role:karyawan` | [ ] Lulus [ ] Gagal |
| R4 | CSRF | Semua form POST/PUT/PATCH/DELETE memakai `@csrf` | [ ] Lulus [ ] Gagal |
| R5 | Validasi | Input form divalidasi melalui Form Request | [ ] Lulus [ ] Gagal |
| R6 | Kepemilikan data | `user_id` tidak dapat ditimpa dari request karyawan | [ ] Lulus [ ] Gagal |
| R7 | Rahasia | `.env` tidak masuk git; `.env.example` tidak berisi kredensial asli | [ ] Lulus [ ] Gagal |
| R8 | Produksi | `APP_DEBUG=false`, `APP_ENV=production`, kata sandi admin default sudah diganti | [ ] Lulus [ ] Gagal |
| R9 | Seeder | `DemoSeeder` hanya berjalan di lokal/demo | [ ] Lulus [ ] Gagal |
| R10 | Backup | Database produksi memiliki prosedur backup sebelum dipakai | [ ] Lulus [ ] Gagal |

## Catatan Pengujian

| Tanggal | Penguji | Peran | Temuan | Tindak Lanjut |
| --- | --- | --- | --- | --- |
|  |  |  |  |  |
|  |  |  |  |  |

## Kesimpulan

- [ ] Semua skenario wajib lulus.
- [ ] Temuan kritis sudah diperbaiki dan diuji ulang.
- [ ] Aplikasi siap diserahkan.
