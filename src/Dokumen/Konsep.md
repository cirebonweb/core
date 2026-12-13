# Konsep Vendor `cirebonweb-core`

Dokumen ini adalah ringkasan konsep dan indeks modul vendor `CORE`. Gunakan
dokumen ini sebagai sumber rujukan saat memperbarui dokumentasi utama
`ABOUT.md`, `ARSITEKTUR.md`, `COMMAND.md`, dan `README.md`. Rincian khusus suatu
modul ditulis pada dokumen modul yang dirujuk di sini.

Dokumen modul adalah kontrak khusus fitur; konfigurasi dan implementasi pada ref yang sama menjadi acuan perilaku aktual. Dokumentasi ini bukan laporan pekerjaan, riwayat versi, atau pernyataan penerimaan Production.

## Tujuan CORE

- **Instalasi APP baru:** dibuat sesederhana mungkin agar proyek dapat segera
  digunakan tanpa konfigurasi manual berulang.
- **Fitur umum:** menyediakan kemampuan bersama seperti command, konfigurasi,
  controller, database, filter, helper, library, model, dan view.
- **Perawatan:** memusatkan fitur umum agar pembaruan dapat dikelola dari CORE.
- **Statis dan dinamis:** tampilan statis disediakan CORE; tampilan dinamis
  dapat disesuaikan APP dengan mengikuti mekanisme CORE.

Prinsip batas tanggung jawab modul:

```text
CORE = menyediakan fitur/capability
APP  = menentukan kebutuhan dan kebijakan proyek
```

## Indeks Modul CORE

Daftar ini disusun dari fitur yang saat ini tersedia di `src/`, bukan dari
struktur folder semata. Satu modul dapat menggunakan controller, route,
library, model, view, helper, konfigurasi, dan aset sekaligus. Komponen
pendukung lintas fitur dicatat terpisah dari modul fitur.

| Modul/area | Fitur CORE saat ini | Lokasi implementasi utama | Dokumentasi konsep |
| --- | --- | --- | --- |
| Hak akses, user, dan menu | Integrasi Shield, group yang dikonfigurasi APP, pengelolaan group pada User List, route CORE, menu APP/CORE, dan visibilitas menu | `Config/CrbRoutes.php`, `Config/CoreMenu.php`, `Filters/CrbAkses.php`, `Helpers/crb_akses_helper.php`, `Helpers/crb_menu_helper.php`, `Publish/Config/CrbAkses.php`, `Publish/Config/CrbMenu.php` | [`modul-hak-akses.md`](modul-hak-akses.md) |
| Autentikasi dan profil | Halaman magic link, profil akun, perubahan informasi/foto, pengelolaan perangkat dan sesi, serta hook override profil untuk APP | `Controllers/Auth/`, `Controllers/Profil.php`, `Libraries/Auth*Librari.php`, `Models/Auth*Model.php`, `Views/shield/` | [`modul-autentikasi.md`](modul-autentikasi.md), [`modul-profil.md`](modul-profil.md) |
| Administrasi pengguna | Daftar dan perubahan akun, status, group, serta peninjauan riwayat login | `Controllers/User/`, `Controllers/Statistik.php`, `Models/UserModel.php`, `Models/UserProfilModel.php`, `Libraries/UserAccountAdministration.php` | [Hak akses](modul-hak-akses.md) |
| Pengaturan CORE | Pengaturan umum situs dan SMTP, logo, cache, serta optimasi/log database | `Controllers/Setting/`, `Models/SettingModel.php`, `Config/CrbCache.php` | [Komponen aplikasi](modul-utilitas.md) |
| Audit pengguna dan profil | Writer dan reader audit opsional v2 | `Libraries/UserAudit.php`, `Libraries/AuditHistory.php`, `Controllers/Log/History.php` | [Modul Log](modul-log.md) |
| Statistik dan log email | Statistik pengguna, login, dan email; peninjauan serta pengelolaan log email | `Controllers/Statistik.php`, `Controllers/Log/Email.php`, `Models/LogEmailModel.php` | [Komponen aplikasi](modul-utilitas.md) |
| Dropdown dinamis | Endpoint dan library untuk menyediakan pilihan dropdown dari data | `Controllers/Dropdown.php`, `Libraries/DropdownLibrari.php`, `Config/Dropdown.php` | [Komponen aplikasi](modul-utilitas.md) |
| Tabel dan operasi CRUD | Library tabel/data-table, trait CRUD, dan dukungan dropdown pada controller | `Libraries/TabelLibrari.php`, `Controllers/Traits/CrudTrait.php`, `Controllers/Traits/DropdownTrait.php` | [Komponen aplikasi](modul-utilitas.md) |
| Helper dan utilitas | Fungsi bersama untuk aset, perangkat, format, menu, dan nomor telepon; library email/cache | `Helpers/`, `Libraries/CacheLibrari.php`, `Libraries/EmailLibrari.php` | [Komponen aplikasi](modul-utilitas.md) |
| Database CORE | Migrasi untuk profil, sesi, log email, audit pengguna dan audit profil; seeder pengaturan serta user | `Database/Migrations/`, `Database/Seeds/`, `Models/` | Dirangkum pada bagian Publikasi dan Database di bawah |
| Publikasi dan bootstrap APP | Publikasi konfigurasi, controller, view, aset statis, dan berkas writable yang digunakan APP | `Commands/Publish.php`, `Publish/` | Dirangkum pada bagian Publikasi dan Database serta Instalasi di bawah |
| Layout dan tampilan bawaan | Template, navigasi APP/CORE, halaman profil, halaman autentikasi, dan potongan view pendukung | `Publish/Views/`, `Views/` | — |
| Filter dan konfigurasi layanan | Filter minifikasi HTML, konfigurasi CORE, service route, dropdown, dan sumber TTL cache | `Filters/`, `Config/` | — |
| Override controller CORE | Mekanisme APP mengganti atau menambah perilaku controller CORE melalui `namespace` grup route dan hook | `Config/CrbRoutes.php`, `Publish/Config/Routes.php`, `Publish/Controllers/` | [`modul-profil.md`](modul-profil.md) (contoh penerapan) |

Setiap komponen dapat dipakai oleh lebih dari satu modul.

## Publikasi dan Database

Runtime berada di paket Composer; salinan bootstrap berada di APP. Untuk kelompok file, urutan Settings → Shield → CORE dan seeder, lihat [COMMAND.md](../../COMMAND.md#database-core). Lima migration CORE mendefinisikan user_profil, auth_sesi, log_email, log_user dan log_profil. Tidak ada migration auth epoch aktif. APP tidak menyalin migration CORE ke namespace sendiri.

## Override controller CORE oleh APP

Gunakan namespace grup route APP dan subclass/hook yang tersedia. Lihat [arsitektur](../../ARSITEKTUR.md#override-controller-core), [profil](modul-profil.md) dan [komponen aplikasi](modul-utilitas.md) untuk kontrak BaseController/CrudTrait.

## Modul Hak Akses

[Modul Hak Akses](modul-hak-akses.md) adalah rujukan policy v2, legacy, menu, level, delegasi, dan layanan grant. [Panduan publish hak akses](publish-hak-akses.md) menjelaskan integrasi APP. [Modul Log](modul-log.md) menjelaskan audit dan riwayat.

## Instalasi Baru

Ikuti [README](../../README.md) dan [COMMAND](../../COMMAND.md). Konfigurasi lingkungan, AuthGroups, policy dan domain APP tetap ditentukan APP.

## Sinkronisasi APP

Pembaruan Composer memperbarui runtime vendor, bukan salinan publish. Tinjau daftar File Publish yang diperbarui pada rilis dan gabungkan perubahan selektif sesuai [panduan pembaruan](../../COMMAND.md#memperbarui-app-yang-menggunakan-core). Jangan menimpa override APP tanpa peninjauan.

## Pengujian

[Vendor Test](../../tests/README.md) memeriksa kontrak reusable. Pengujian instalasi, publish, HTTP/browser, database engine dan SMTP lokal dilakukan pada APP pengujian terisolasi. Keberadaan fitur dan test tidak sama dengan bukti lulus runtime atau izin penggunaan Production.
