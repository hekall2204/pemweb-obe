# Checklist Definition of Done (DoD) — Proyek `pemweb-obe`

Sebuah fitur atau *release candidate* (`v1.0.0-rc1`) dinyatakan **Selesai (Done)** apabila telah memenuhi seluruh kriteria berikut, bukan sekadar berjalan di perangkat pengembang:

## 1. Fungsionalitas & Integrasi Full-Stack
- [ ] Seluruh alur CRUD dan endpoint utama (`alat.php`, `get_alat.php`, `hapus_alat.php`, `health.php`) berfungsi normal dan terintegrasi penuh antara antarmuka (`index.html`, `js/`), REST API (`api/`), dan database (`config/database.php`).
- [ ] Autentikasi dan manajemen sesi/token (`auth.php`, `login.php`, `logout.php`, `get_token.php`, `me.php`) berjalan sesuai hak akses/role pengguna.
- [ ] Format respons API konsisten (JSON valid beserta HTTP status code yang sesuai melalui `JsonMiddleware.php`).
- [ ] Tidak ada *error* PHP, peringatan *deprecated* pada **PHP 8.4**, maupun *console error* JavaScript pada alur utama maupun kondisi kosong (*empty state*).

## 2. Validasi & Keamanan (Secure Coding)
- [ ] Seluruh input pengguna divalidasi dan disanitasi di sisi klien maupun sisi server sebelum diproses.
- [ ] Seluruh kueri basis data menggunakan *prepared statement* (PDO) untuk mencegah injeksi SQL.
- [ ] Endpoint terproteksi menolak akses tanpa sesi/token yang sah (mengembalikan status `401 Unauthorized` atau `403 Forbidden`).
- [ ] File sensitif (`.env`, kredensial database, *secret key*) tidak ikut ter-commit ke repositori (terlindungi di `.gitignore`), sementara `.env.example` tersedia sebagai templat konfigurasi.
- [ ] Seluruh temuan keamanan dari audit Modul 13–14 telah diperbaiki dan diverifikasi ulang.

## 3. Pengujian & Integrasi Berkelanjutan (Testing & CI)
- [ ] Skrip pengujian otomatis (`tests/smoke_test.php`) berjalan dan lulus seluruhnya tanpa galat.
- [ ] Pipeline CI (`.github/workflows/ci.yml`) berstatus hijau (*passed*) pada *commit* terakhir.
- [ ] Uji regresi manual berdasarkan skenario di `TEST_PLAN.md` telah dijalankan menggunakan data yang realistis.

## 4. Lingkungan Target & Fallback Lokal
- [ ] Aplikasi berjalan stabil pada lingkungan standar praktikum: **Laragon 5** dengan **PHP 8.4** di direktori `C:\laragon\www\pemweb-obe` (`http://localhost/pemweb-obe/`).
- [ ] Perilaku aplikasi pada `localhost` telah dibandingkan dan sinkron dengan lingkungan *staging/production*.
- [ ] Tersedia *export* database *development* yang aman di folder `database/` untuk keperluan *fallback* demo lokal apabila koneksi internet atau layanan eksternal bermasalah saat presentasi.

## 5. Kualitas Kode, Code Review & Git Workflow
- [ ] Kode telah melalui proses *peer review* / *code review* berbasis *checklist* dan seluruh isu prioritas telah diperbaiki.
- [ ] Minimal satu bagian kode yang berulang (*duplikasi*) telah di-refactor tanpa mengubah perilaku aplikasi.
- [ ] Riwayat *commit* rapi, deskriptif, mencerminkan kontribusi individual, serta tertaut ke *issue* atau catatan *review* yang relevan.

## 6. Dokumentasi & Kesiapan Rilis
- [ ] `README.md` telah mencakup 13 komponen minimum (termasuk *screenshot* aplikasi, URL *deployment*, dan panduan *fallback* lokal Laragon 5 + PHP 8.4).
- [ ] Dokumentasi API (*API Docs*) memuat seluruh endpoint aktual beserta *method*, parameter *request*, contoh *response*, dan *status code*.
- [ ] *User Guide*, ERD/skema database, ringkasan bukti pengujian & keamanan (*before–after*), dan `AI_USAGE_LOG.md` telah diperbarui.
- [ ] *Release candidate* telah ditandai dengan tag Git `v1.0.0-rc1` dan siap dipresentasikan dalam *rehearsal demo*.