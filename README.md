## Cirebonweb CI4+ — Admin Dashboard Terpadu

![Lisensi: MIT](https://img.shields.io/badge/Lisensi-MIT-green.svg)
[![Tentang](https://img.shields.io/badge/Tentang-Latar%20Belakang%20Proyek-blue)](ABOUT.md)
[![Kontribusi](https://img.shields.io/badge/Kontribusi-Panduan-orange)](CONTRIBUTING.md)
[![Riwayat Perubahan](https://img.shields.io/badge/Perubahan-Riwayat%20Versi-yellow)](https://github.com/cirebonweb/core/tags)
[![Perintah](https://img.shields.io/badge/Perintah-Opsi%20Publish-purple)](COMMAND.md)

## [Rilis](https://github.com/cirebonweb/core/releases)

Versi CORE: **1.0.6**. APP baru dapat memasang rilis stabil terbaru dengan
`composer require cirebonweb/core`.

Cirebonweb CI4+ adalah paket admin dashboard berbasis CodeIgniter 4. Pasang
paket ini dan publish sumber daya bootstrap-nya dengan `php spark
cirebonweb:publish --all` untuk menambahkan konfigurasi CORE, route awal, dan
contoh halaman beranda ke APP baru.

Setelah publish, atur nilai khusus lingkungan APP seperti koneksi database
dan kunci enkripsi. Perintah `--all` mem-publish konfigurasi bootstrap
dan seluruh aset publik, termasuk `plugin/` dan `vendor/`. Fitur runtime CORE
tetap berada di paket dan dimuat langsung oleh APP. View bootstrap, layout,
halaman profil, serta aset yang disalin menjadi tanggung jawab APP dan perlu
diselaraskan saat menerima pembaruan.

> **Pembaruan APP:** copy/merge manual dapat dipilih untuk mengambil perubahan
> tertentu atau mempertahankan kode custom, misalnya pada `BaseController.php`.
> Jika salinan tujuan boleh diganti, gunakan `--force` pada grup yang diperlukan.
> Flag ini menimpa file yang berbeda, bukan menggabungkan kode. Periksa rencana
> dengan `--dry-run` terlebih dahulu.

### Upgrade development dari 1.0.5 atau 1.0.6 ke 1.0.7

Sebelum upgrade, hentikan penulisan dan siapkan snapshot database, kode APP,
`composer.lock`, konfigurasi serta aset hasil publish yang cocok. Setelah
memasang paket kandidat, jalankan migrasi namespace Settings, Shield, lalu
`Cirebonweb` (`php spark migrate -n Cirebonweb`). Jangan jalankan bersamaan
dengan salinan migrasi CORE di namespace APP. Periksa hasil aktual dan
`php spark migrate:status` sebelum membuka kembali APP; jangan seed ulang.

Migrasi `SelaraskanTimestampLegacy` mengganti nama kolom timestamp lama pada
`user_profil`, `auth_sesi`, dan `log_email` tanpa menghapus baris. Migrasi
melewati pasangan yang sudah memakai nama baru dan menolak pasangan ambigu.
Jika upgrade harus dibatalkan, pulihkan snapshot ke skema bersih bersama kode,
lock, konfigurasi, dan aset versi sebelumnya; jangan gunakan migrasi `down`
untuk menebak nama kolom semula atau mengimpor dump di atas skema yang parsial.

Tinjau `php spark cirebonweb:publish --all --dry-run` dan gabungkan perubahan
konfigurasi, layout, profil, dan aset secara selektif. Pertahankan konfigurasi
CSRF native dan policy APP. Jalur ini untuk development/demo; bukan jaminan
kompatibilitas semua override APP atau kesiapan produksi.

Dirancang untuk maintainer, peserta magang, dan sistem yang scalable, dengan mengutamakan kejelasan, kemudahan audit, serta kendali frontend.
Admin dashboard modular berbasis **CodeIgniter 4+** dan **AdminLTE 3.2**. Fitur yang tersedia:

- Konfigurasi frontend melalui **CI4 Settings**
- Riwayat login dengan **deteksi perangkat** (di-parse dari Shield `auth_logins.user_agent`
  saat pembacaan melalui helper `crb_device` + cache `device_<md5>` — tanpa GeoIP / pelacakan lokasi)
- Pengiriman email dengan **template HTML** + log pengiriman (`log_email`)
- Pengelolaan cache dengan **helper khusus** (`crb_cache.json` sebagai runtime + `Config\\Crb` sebagai default)
- Pelacakan sesi aktif (`auth_sesi`, terinspirasi dari Laravel Jetstream)
- Hak akses modul dan visibilitas menu dari satu kebijakan APP (`CrbAkses::$modules`), dengan dukungan satu atau beberapa group per user
- Menu APP melalui `CrbMenu::$menuApp` dan override label/ikon menu CORE melalui `CrbMenu::$menuCore`

### Status pengujian

Uji manual APP pada 28 November 2026 telah mengonfirmasi halaman vendor dan
fungsi terkait yang dilaporkan pengguna. Pengujian APP bersih, variasi
otorisasi, dan sejumlah uji integrasi masih belum lengkap. Pengujian pengiriman
email/SMTP, reset password, serta magic link ditunda sampai lingkungan
online/hosting. Sesi perangkat masih dalam tahap trial. Lihat
[`daftar-kerja.md`](src/Dokumen/daftar-kerja.md) untuk rincian; dokumentasi ini
tidak menyatakan seluruh skenario production sudah terverifikasi.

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

Paket ini memerlukan dependency utama yang tercantum pada stack sistem di atas (lihat `composer.json`). Ikuti langkah berikut untuk instalasi:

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
php spark cirebonweb:publish --all --force
```

* Untuk kandidat main, selesaikan konfigurasi keamanan native Shield sebelum
  request HTTP pertama: ikuti [konfigurasi setelah publish](COMMAND.md#konfigurasi-setelah-publish),
  termasuk CSRF berbasis sesi. Publish saja tidak menyetel `Security.php`.
* CORE tidak menyediakan template `AuthGroups.php`. Kelola daftar group dan
  default registrasi melalui `app/Config/AuthGroups.php` standar Shield sesuai
  kebutuhan APP. Pastikan group yang digunakan policy, fitur User List, dan
  seeder sudah terdaftar; publish CORE tidak membuat daftar group tersebut.
* Tinjau `app/Config/CrbAkses.php` dan `app/Config/CrbMenu.php`. Nilai kebijakan
  `[]` berarti publik, `'session'` berarti semua user yang login, dan daftar
  group mengizinkan anggota minimal satu group tersebut. `superadmin` tidak
  memperoleh bypass otomatis. Lindungi juga seluruh endpoint APP nonpublik,
  termasuk AJAX/API, dengan filter yang sesuai.

5. Jalankan migrasi database
* Pastikan lingkungan APP sudah memiliki pengaturan database yang valid sebelum migrasi
```bash
php spark migrate --all
```
* Migrasi `HapusTabelUserLogin` disertakan hanya untuk membersihkan sisa tabel `user_login`
  dari versi lama — migrasi ini aman pada instalasi baru

6. Jalankan seeder jika diperlukan
* Seeder merupakan contoh yang disediakan CORE dan tidak dipublish oleh perintah
  publish. Jika diperlukan, jalankan secara eksplisit menggunakan nama kelas lengkapnya:
```bash
php spark db:seed 'Cirebonweb\Database\Seeds\SettingsSeeder'
```
```bash
php spark db:seed 'Cirebonweb\Database\Seeds\UserSeeder'
```
* `UserSeeder` membuat akun contoh. Tinjau seeder dan ubah atau hapus
  kredensial contoh sebelum menggunakannya di production.

7. Jalankan proyek
```bash
php spark serve
```

> **Catatan riwayat login:** riwayat login dibaca langsung dari tabel bawaan Shield
> `auth_logins`. Kolom perangkat / OS / browser diturunkan saat pembacaan dengan
> mem-parse `auth_logins.user_agent` (helper `crb_device`). Tabel `user_login`
> milik core sudah dibuang via migrasi `HapusTabelUserLogin` — tidak ada lagi
> pelacakan lokasi (negara / wilayah / distrik / zona waktu / ISP).

## 📄 Lisensi
Proyek ini menggunakan lisensi MIT.

## 🗂️ Peta Dokumentasi

Dokumentasi main memuat legacy (default) dan kandidat opt-in v2 yang diterima terbatas; kandidat bukan rilis atau izin aktivasi APP existing. Status pengujian historis berlaku pada versi yang diuji.

| Dokumen | Pembaca | Isi |
|---|---|---|
| `README.md` (file ini) | pengguna paket | Fitur, instalasi, penggunaan |
| `ABOUT.md` | siapa saja | Latar belakang proyek dan filosofi desain |
| `COMMAND.md` | pengguna paket | Opsi publish per grup + struktur file hasil publish |
| `ARSITEKTUR.md` | maintainer core | Ringkasan arsitektur berdasarkan konsep internal |
| `src/Dokumen/Konsep.md` | maintainer core | **Acuan konsep utama** dan indeks modul CORE |
| `src/Dokumen/modul-hak-akses.md` | maintainer core | Keputusan dan perilaku modul hak akses |
| `src/Dokumen/modul-profil.md` | maintainer core | Hook profil, sesi dan kontrak kandidat audited |
| [`src/Dokumen/modul-log.md`](src/Dokumen/modul-log.md) | maintainer core | Audit pengguna/profil dan reader kandidat |
| [`src/Dokumen/publish-hak-akses.md`](src/Dokumen/publish-hak-akses.md) | maintainer core | Kompatibilitas dan panduan migrasi template |
| `src/Dokumen/daftar-kerja.md` | maintainer core | Status implementasi dan bukti pengujian |

Dokumentasi root mengikuti konsep pada `src/Dokumen`. Pada legacy/opt-out, penyesuaian profil dapat memakai subclass/hook dan namespace grup route; class APP bernama sama saja tidak mengganti controller CORE. Writer audited v2 hanya memakai controller CORE sesuai [kontrak profil](src/Dokumen/modul-profil.md).

## 🤝 Kontribusi
Dokumentasi di dalam source code (gaya PHPDoc `/** ... */`) dan dokumen repository (`*.md`) ditulis dalam bahasa Indonesia untuk mendukung maintainer lokal dan peserta magang; istilah teknis tetap dipertahankan. Jika Anda tertarik berkontribusi—baik dengan memperbaiki dokumentasi, menerjemahkan, maupun mengembangkan fitur—silakan bergabung dan berkolaborasi.

## 📘 Tentang
Paket ini bermula sebagai alat pribadi untuk menyederhanakan setup proyek CI4. Untuk mengetahui asal-usul, pilihan desain, dan tujuannya, lihat [Tentang Paket](ABOUT.md).