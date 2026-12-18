# Sistem Persetujuan Cuti Karyawan

Dua versi prototipe PHP untuk UAS Implementasi dan Pengujian Sistem. Keduanya memakai aturan keputusan dan data uji yang sama.

| Versi | Alamat lokal | Fungsi |
| --- | --- | --- |
| Portal operasional | [localhost:8000](http://127.0.0.1:8000/) | Alur cuti dengan akun Karyawan, Atasan, dan HRD serta penyimpanan SQLite. |
| Simulator | [localhost:8000/simulasi.php](http://127.0.0.1:8000/simulasi.php) | Pengisian kondisi manual, hasil keputusan, jalur CFG, dan halaman pengujian terbuka. |

## Menjalankan aplikasi

Kebutuhan: PHP 8.0 atau lebih baru dengan ekstensi PDO SQLite, mbstring dan fileinfo. XAMPP PHP menyertakan ekstensi tersebut.

Buka terminal di folder `cuti-app`:

```sh
php -S 127.0.0.1:8000 -t public
```

SQLite dibuat otomatis di `storage/cuti.sqlite` pada kunjungan pertama ke portal. Arahkan document root server web ke folder `public/`. Untuk XAMPP, gunakan virtual host atau lokasi yang mengarah ke `cuti-app/public/`.

## Hosting

`Dockerfile` menjalankan Apache pada port 8080 dengan document root `public/`. Pasang volume pada `/var/lib/cuti` untuk menyimpan SQLite di antara deployment. Setel `CUTI_HTTPS=1` bila hosting menyajikan aplikasi melalui HTTPS.

Image Docker memakai mode demo publik secara bawaan. Akun dan riwayat demo digunakan bersama. Gunakan data fiktif. Alur cuti sakit di demo menyediakan lampiran contoh. Jalankan aplikasi lokal jika ingin menguji unggah PDF, JPG, atau PNG.

## Akun demo

Kata sandi semua akun contoh: `cuti12345`.

| Nama pengguna | Peran | Nama contoh |
| --- | --- | --- |
| `karyawan` | Karyawan | Rina Wulandari |
| `karyawan2` | Karyawan | Dimas Pratama |
| `atasan` | Atasan | Bagus Santoso |
| `hrd` | HRD | Sari Lestari |

## Alur penggunaan

- Karyawan mengisi jenis cuti, tanggal mulai, tanggal selesai, alasan, dan surat dokter untuk cuti sakit. Masa kerja, saldo, identitas, dan jadwal tim dibaca dari database.
- Cuti tahunan yang lolos pemeriksaan awal berstatus menunggu atasan. Atasan memproses pengajuan melalui akunnya sendiri. Saat persetujuan, saldo dan jadwal diperiksa kembali dalam satu transaksi. Saldo berkurang hanya setelah cuti tahunan disetujui.
- Cuti sakit bersurat dokter diputuskan sesuai aturan model tanpa mengurangi saldo tahunan. Lampiran PDF, JPG, atau PNG tersimpan di database dan hanya dapat diunduh pemilik pengajuan atau HRD.
- HRD mengelola tanggal masuk dan saldo karyawan, melihat semua pengajuan, serta melihat aktivitas perubahan data. Halaman pengujian otomatis dapat diakses akun HRD.
- Karyawan dapat membatalkan pengajuan yang masih menunggu.

Durasi dan jarak pengajuan dihitung dengan hari kerja Senin–Jumat. Pengajuan yang sudah disetujui pada tanggal beririsan di tim yang sama digunakan untuk memeriksa bentrok. Prototipe menggunakan data akun contoh, saldo yang dikelola manual oleh HRD dan basis data lokal. Kalender libur nasional, akrual tahunan otomatis, istirahat panjang, cuti bersama, dan penghitungan upah berada di luar model laporan.

## Pengujian

```sh
php tests/run_tests.php
php tests/portal_tests.php
```

Uji model menggunakan 30 test case black-box, 8 jalur white-box, 23 edge CFG, 128 kombinasi decision table, dan enam mutasi logika. Pengujian alur portal memakai SQLite in-memory, sehingga data aplikasi tidak berubah.

## Struktur

- `public/` — portal, simulator, halaman pengujian, unduhan surat, dan CSS.
- `src/portal_service.php` — alur pengajuan, keputusan, bentrok jadwal, dan saldo.
- `src/database.php` — skema dan akun demo SQLite.
- `src/portal_auth.php` — autentikasi sesi, akses peran, token CSRF, validasi unggahan.
- `src/persetujuan_cuti.php` — fungsi keputusan sesuai laporan.
- `src/data_uji.php`, `src/pengujian.php`, `src/mutasi.php` — pengujian model.
- `storage/` — database lokal di luar document root.
