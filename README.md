## Cirebonweb CI4+ — Admin Dashboard Terpadu

![Lisensi: MIT](https://img.shields.io/badge/Lisensi-MIT-green.svg)
[![Tentang](https://img.shields.io/badge/Tentang-Latar%20Belakang%20Proyek-blue)](ABOUT.md)
[![Kontribusi](https://img.shields.io/badge/Kontribusi-Panduan-orange)](CONTRIBUTING.md)
[![Riwayat Perubahan](https://img.shields.io/badge/Perubahan-Riwayat%20Versi-yellow)](https://github.com/cirebonweb/core/tags)
[![Perintah](https://img.shields.io/badge/Perintah-Opsi%20Publish-purple)](COMMAND.md)

Cirebonweb CORE menyediakan dashboard admin, administrasi pengguna, profil, pengaturan situs, serta komponen untuk aplikasi CodeIgniter 4 (APP). Autentikasi menggunakan Shield dan pengaturan dinamis menggunakan Settings. Pilih versi paket dari [daftar rilis](https://github.com/cirebonweb/core/releases).

## ✨ Fitur

### 🖥️ Halaman Frontend

- 📸 Upload foto profil dengan kompresi client-side menggunakan Pica (tabel `user_profil`)
- 🔐 Pelacakan sesi perangkat aktif, terinspirasi dari Laravel Jetstream (tabel `auth_sesi`)
  - Aktivitas dan kedaluwarsa sesi menggunakan `timestamp` database; `dibuat` digunakan untuk tampilan dalam timezone APP.
  - Sesi kedaluwarsa setelah 2 jam. `regenerateDestroy = false` dipertahankan untuk uji coba di production.
- 📊 Statistik data (AJAX `vendor/statistik/*`, menggunakan cache):
  - Daftar user (`statistik_user_list`)
  - Aktivitas login (`statistik_user_login`, sumber: Shield `auth_logins`)
  - Log email (`statistik_log_email`)
- ⚙️ Panel pengaturan:
  - Umum (sistem, situs, logo, SMTP, Recaptcha)
  - Cache (durasi, cache datatables, penghapusan file)
  - Optimasi (analisis dan pembersihan database)
- 📄 Halaman yang sudah dikonfigurasi:
  - Auth: login, form magic link, pesan magic link
  - User: profil, daftar user, riwayat login
  - Pengaturan: umum, cache, optimasi

### 🧩 Helper dan Library Backend

- 🧪 Minifikasi HTML (aktif otomatis di production)
- 📧 Library email dengan dukungan template HTML dan pencatatan pengiriman
- 🗂️ Helper cache untuk mengatur durasi dan mengelola file
- 🛡️ Autentikasi Shield dengan pelacakan kesalahan login
- ⚙️ Modul CI4 Settings untuk konfigurasi dinamis

### 🛠️ Stack Sistem

- ✅ CodeIgniter Framework `^4.7`
- ✅ CodeIgniter Shield `^1.4`
- ✅ CodeIgniter Settings `^2.2`
- 🎨 Template dashboard AdminLTE 3.2
- 🐘 PHP `^8.2`

## 🚀 Panduan Instalasi Awal

Gunakan skema kosong atau skema development yang telah dipastikan aman untuk dibangun ulang, termasuk ledger migrasi. Jangan gunakan langkah instalasi ini untuk upgrade database berisi data penting; lihat [panduan database](COMMAND.md#database-core).

1. Buat APP CodeIgniter
```bash
composer create-project codeigniter4/appstarter project-root
```

2. Pasang CORE beserta dependency Composer-nya
```bash
cd project-root
```
```bash
composer require cirebonweb/core
```

3. Inisialisasi Shield
```bash
php spark shield:setup
```

4. Publish sumber daya CORE
* Baca [opsi publish](COMMAND.md) sebelum menjalankan perintah ini. Gunakan `--force` hanya untuk APP baru yang belum dikustomisasi atau jika memang ingin menimpa perubahan APP.
```bash
php spark cirebonweb:publish --all --dry-run
php spark cirebonweb:publish --all --force
```

* Gunakan `--force` hanya pada APP baru tanpa kustomisasi; pada APP yang sudah disesuaikan, gabungkan perubahan secara selektif.
* Setelah publish, selesaikan konfigurasi keamanan native Shield sebelum
  request HTTP pertama: ikuti [konfigurasi setelah publish](COMMAND.md#konfigurasi-setelah-publish),
  termasuk CSRF berbasis sesi. Publish saja tidak menyetel `Security.php`.
* CORE tidak menyediakan template `AuthGroups.php`. Kelola daftar group dan
  default registrasi melalui `app/Config/AuthGroups.php` standar Shield sesuai
  kebutuhan APP. Pastikan group yang digunakan policy, fitur User List, dan
  seeder sudah terdaftar; publish CORE tidak membuat daftar group tersebut.
* Tinjau `app/Config/CrbAkses.php` dan `app/Config/CrbMenu.php`. Nilai kebijakan
  template APP baru memakai v2: `'public'`, `'session'`, `'deny'`, daftar group Kelola atau map Lihat/Kelola. Owner (`superadmin`) mendapat Lihat global selain `vendor.*`; akses teknis Owner/Programmer diatur eksplisit per modul. APP dapat mengubah kebijakan ini. APP existing tetap memakai konfigurasi dan route sendiri. Lindungi endpoint nonpublik dengan filter berlevel eksplisit.

5. Jalankan migrasi database
* Pastikan lingkungan APP sudah memiliki pengaturan database yang valid sebelum migrasi
```bash
php spark migrate -n 'CodeIgniter\Settings'
php spark migrate -n 'CodeIgniter\Shield'
php spark migrate -n Cirebonweb
php spark migrate:status
```
* Jangan jalankan salinan migrasi CORE dalam namespace APP. Periksa hasil dan ledger
  sebelum seeding; jangan seed ulang skema berisi data.

6. Jalankan seeder jika diperlukan
* Seeder merupakan contoh yang disediakan CORE dan tidak dipublish oleh perintah
  publish. Jika diperlukan, jalankan secara eksplisit menggunakan nama kelas lengkapnya:
```bash
php spark db:seed 'Cirebonweb\Database\Seeds\SettingsSeeder'
```
```bash
php spark db:seed 'Cirebonweb\Database\Seeds\UserSeeder'
```
* Sebelum menjalankan `UserSeeder`, set `seed.userPassword` pada `.env` lokal (jangan commit). Seeder membuat empat akun contoh sesuai group `superadmin`, `admin`, `developer`, dan `user` dengan email `<group>@mail.com`. Hanya CLI development/testing; tidak mengubah password atau group akun existing. Jangan gunakan akun/kredensial contoh pada sistem operasional.

7. Jalankan proyek
```bash
php spark serve
```

Riwayat login dibaca dari `auth_logins` bawaan Shield. Perangkat, sistem operasi, dan browser diturunkan dari `user_agent` saat data dibaca.

## 📄 Lisensi
Proyek ini menggunakan lisensi MIT.

## 🗂️ Peta Dokumentasi

- [Perintah publish dan database](COMMAND.md)
- [Arsitektur](ARSITEKTUR.md) dan [indeks modul](src/Dokumen/Konsep.md)
- [Hak akses default dan v2](src/Dokumen/modul-hak-akses.md), [profil dan sesi](src/Dokumen/modul-profil.md), [audit](src/Dokumen/modul-log.md)
- [Konfigurasi dan sinkronisasi hak akses](src/Dokumen/publish-hak-akses.md)
- [Panduan kontribusi](CONTRIBUTING.md)

## 🤝 Kontribusi
Dokumentasi di dalam source code (gaya PHPDoc `/** ... */`) dan dokumen repository (`*.md`) ditulis dalam bahasa Indonesia untuk mendukung maintainer lokal dan peserta magang; istilah teknis tetap dipertahankan. Jika Anda tertarik berkontribusi—baik dengan memperbaiki dokumentasi, menerjemahkan, maupun mengembangkan fitur—silakan bergabung dan berkolaborasi.

## 📘 Tentang
Paket ini bermula sebagai alat pribadi untuk menyederhanakan setup proyek CI4. Untuk mengetahui asal-usul, pilihan desain, dan tujuannya, lihat [Tentang Paket](ABOUT.md).
