# Konsep Vendor `cirebonweb-core`

Dokumen ini adalah ringkasan konsep dan indeks modul vendor `CORE`. Gunakan
dokumen ini sebagai sumber rujukan saat memperbarui dokumentasi utama
`ABOUT.md`, `ARSITEKTUR.md`, `COMMAND.md`, dan `README.md`. Rincian khusus suatu
modul ditulis pada dokumen modul yang dirujuk di sini.

Jika dokumen kerja atau rincian modul berbeda dengan keputusan umum pada
dokumen ini, selaraskan dokumen rincian dengan konsep yang telah diputuskan.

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
CORE (D:\xampp\htdocs\cirebonweb-core) = menyediakan fitur/capability
APP (D:\xampp\htdocs\cirebonweb-app)  = menentukan kebutuhan dan kebijakan proyek
```

## Indeks Modul CORE

Daftar ini disusun dari fitur yang saat ini tersedia di `src/`, bukan dari
struktur folder semata. Satu modul dapat menggunakan controller, route,
library, model, view, helper, konfigurasi, dan aset sekaligus. Komponen
pendukung lintas fitur dicatat terpisah dari modul fitur.

| Modul/area | Fitur CORE saat ini | Lokasi implementasi utama | Dokumentasi konsep |
| --- | --- | --- | --- |
| Hak akses, user, dan menu | Integrasi Shield, group yang dikonfigurasi APP, pengelolaan group pada User List, route CORE, menu APP/CORE, dan visibilitas menu | `Config/CrbRoutes.php`, `Config/CoreMenu.php`, `Filters/CrbAkses.php`, `Helpers/crb_akses_helper.php`, `Helpers/crb_menu_helper.php`, `Publish/Config/CrbAkses.php`, `Publish/Config/CrbMenu.php` | [`modul-hak-akses.md`](modul-hak-akses.md) |
| Autentikasi dan profil | Halaman magic link, profil akun, perubahan informasi/foto, pengelolaan perangkat dan sesi, serta hook override profil untuk APP | `Controllers/Auth/`, `Controllers/Profil.php`, `Libraries/Auth*Librari.php`, `Models/Auth*Model.php`, `Views/shield/` | [`modul-profil.md`](modul-profil.md) |
| Administrasi pengguna | Daftar dan perubahan akun, status, group, serta peninjauan riwayat login | `Controllers/User/`, `Controllers/Statistik.php`, `Models/UserModel.php`, `Models/UserProfilModel.php` | — |
| Pengaturan CORE | Pengaturan umum situs dan SMTP, logo, cache, serta optimasi/log database | `Controllers/Setting/`, `Models/SettingModel.php`, `Config/Crb.php` | — |
| Statistik dan log email | Statistik pengguna, login, dan email; peninjauan serta pengelolaan log email | `Controllers/Statistik.php`, `Controllers/Log/Email.php`, `Models/LogEmailModel.php` | — |
| Dropdown dinamis | Endpoint dan library untuk menyediakan pilihan dropdown dari data | `Controllers/Dropdown.php`, `Libraries/DropdownLibrari.php`, `Config/Dropdown.php` | — |
| Tabel dan operasi CRUD | Library tabel/data-table, trait CRUD, dan dukungan dropdown pada controller | `Libraries/TabelLibrari.php`, `Controllers/Traits/CrudTrait.php`, `Controllers/Traits/DropdownTrait.php` | — |
| Helper dan utilitas | Fungsi bersama untuk aset, perangkat, format, menu, dan nomor telepon; library email/cache | `Helpers/`, `Libraries/CacheLibrari.php`, `Libraries/EmailLibrari.php` | — |
| Database CORE | Migrasi untuk profil, sesi, log email, audit pengguna dan audit profil; seeder pengaturan serta user | `Database/Migrations/`, `Database/Seeds/`, `Models/` | Dirangkum pada bagian Publikasi dan Database di bawah |
| Publikasi dan bootstrap APP | Publikasi konfigurasi, controller, view, aset statis, dan berkas writable yang digunakan APP | `Commands/Publish.php`, `Publish/` | Dirangkum pada bagian Publikasi dan Database serta Instalasi di bawah |
| Layout dan tampilan bawaan | Template, navigasi APP/CORE, halaman profil, halaman autentikasi, dan potongan view pendukung | `Publish/Views/`, `Views/` | — |
| Filter dan konfigurasi layanan | Filter minifikasi HTML, konfigurasi CORE, service route, dropdown, dan sumber TTL cache | `Filters/`, `Config/` | — |
| Override controller CORE | Mekanisme APP mengganti atau menambah perilaku controller CORE melalui `namespace` grup route dan hook | `Config/CrbRoutes.php`, `Publish/Config/Routes.php`, `Publish/Controllers/` | [`modul-profil.md`](modul-profil.md) (contoh penerapan) |

Setiap komponen dapat dipakai oleh lebih dari satu modul.

## Publikasi dan Database

Publikasi adalah penyalinan file dari `src/Publish` ke proyek APP. Tujuan
konfigurasi/controller/view berada di `app/`; `public/` dan `writable/`
berada di root proyek, sejajar dengan `app/`.

Migrasi CORE berada di `src/Database/Migrations`, bukan di `src/Publish`.
Migrasi ditemukan melalui namespace Composer `Cirebonweb` dan ikut dijalankan
setelah Settings dan Shield; lihat [urutan perintah](../../COMMAND.md#database-core). Seeder CORE berada di `src/Database/Seeds`
dan dipanggil secara eksplisit dengan nama kelas penuh; seeder tidak berjalan
otomatis bersama migrasi.

`src/Publish` berisi berkas bootstrap yang dapat disalin ke APP melalui perintah
publish CORE. Fitur runtime CORE tetap berada di paket dan dimuat melalui
namespace `Cirebonweb`. Seluruh isi grup sumber disalin secara rekursif;
`--public` dan `--all` mencakup `plugin/`, `vendor/`, `upload/`, serta `.htaccess`
di bawah `src/Publish/Public`.

Penyaluran manual merupakan pilihan untuk mengambil file atau perubahan
tertentu dari `src/Publish`, bukan pengecualian folder dari publisher. Jika
salinan APP memiliki kode custom, gabungkan perubahan yang diperlukan secara
manual, misalnya pembaruan `BaseController.php`. Jika salinan APP tidak memiliki
kustomisasi yang perlu dipertahankan, pengguna dapat memilih `--force` pada
grup yang diperlukan. Flag tersebut menimpa file tujuan yang berbeda; publisher
tidak mengetahui apakah perbedaan berasal dari edit pengguna atau versi CORE
lama. Tinjau seluruh cakupan grup dengan `--dry-run` sebelum menimpa file.

`src/Publish/Controllers/BaseController.php` adalah template untuk
`app/Controllers/BaseController.php`. APP boleh menambahkan kode sendiri dan
menggabungkan pembaruan CORE secara manual. Properti `$modelClass` dan `$model`,
inisialisasi model dalam `initController()`, serta method `crudModel()`,
`crudSearchable()`, `crudOrderable()`, `ajax()`, dan `json()` merupakan kontrak
yang dipakai `CrudTrait`; jangan menghapus atau mengubah nama/signature-nya
tanpa menyesuaikan controller dan trait CORE.

### Override controller CORE oleh APP

Route CORE didaftarkan dengan namespace eksplisit `Cirebonweb\Controllers`
(`CrbRoutes::routes()` menambahkan opsi `namespace`), sehingga class APP dengan
nama yang sama **tidak** otomatis dipakai. APP yang membutuhkan controller
sendiri mengubah namespace grup route tersebut:

```php
$crb->profil()->routes($routes, [
    'namespace' => 'App\\Controllers',
    'filter'    => 'crbAkses:profil',
]);
```

Aturan yang berlaku untuk semua modul CORE:

- Controller CORE menyediakan perilaku baku dan hook yang boleh di-override;
  APP mengisi hook, bukan menyalin seluruh controller.
- Method aksi controller CORE harus tetap `public` karena CI4 menolak method
  non-public sebagai target route.
- Controller contoh untuk override disediakan di `src/Publish/Controllers/`
  dan hanya disalin sekali saat instalasi; setelah itu menjadi milik APP.
- Perubahan pada salinan APP tidak ditimpa `cirebonweb:publish` tanpa `--force`.

Penerapan lengkap pada modul Profil, termasuk daftar hook dan batasan yang
diketahui, ada di [`modul-profil.md`](modul-profil.md).

Seeder bukan bagian dari proses migrasi otomatis dan tidak dijalankan oleh
perintah publish yang tersedia. Jalankan seeder secara eksplisit sesuai
kebutuhan APP. Sebelum memakai seeder contoh pada lingkungan produksi, periksa
data yang dibuat dan ubah atau hapus kredensial contoh.

Periksa status per namespace dan struktur tabel aktual sebelum seeding. Hindari salinan migrasi CORE di namespace APP.

## Modul Hak Akses

Contoh di bawah memakai mode default. [Mode v2](modul-hak-akses.md#mode-v2) memakai level eksplisit. Lihat juga [profil](modul-profil.md), [audit](modul-log.md), dan [konfigurasi akses](publish-hak-akses.md).

CORE menyediakan fitur, route, menu bawaan, integrasi group Shield, dan mekanisme umum;
APP menentukan policy dan security proyek. Menu CORE berasal dari konfigurasi
internal CORE dan otomatis digunakan jika APP tidak memberikan override.
CORE tidak menyediakan template `AuthGroups.php`. Konfigurasi Shield
`app/Config/AuthGroups.php`, termasuk daftar group dan default registrasi,
sepenuhnya dikelola APP; sesuaikan dengan policy dan seeder yang digunakan.
Menu APP dan CORE dapat ditampilkan bersama pada sidebar. APP menentukan
kebijakan group per modul di `app/Config/CrbAkses.php`; definisi menu APP dan
override tampilan menu CORE berada di `app/Config/CrbMenu.php`. `aksesMenu()`
dan filter route membaca kebijakan yang sama menggunakan key modul yang sama.

Kebijakan `[]` berarti publik, `'session'` berarti semua user yang login, dan
daftar group membatasi akses modul serta visibilitas menu. Routes hasil publish
memasang `crbAkses` pada route CORE. Label halaman dan URL endpoint dapat
diambil dari `CrbMenu` berdasarkan key/url menu. APP harus memasang filter yang
sesuai pada route APP dan seluruh endpoint nonpublik, termasuk AJAX/API. CORE
tidak menyimpan mapping role→menu di database, tidak membuat permission CRUD,
dan tidak memaksakan bypass global `superadmin`. Aturan pemberian group pada
User List CORE tetap merupakan aturan internal fitur.

Layout menggunakan label menu yang URL-nya cocok dengan halaman sebagai judul
halaman dan tab browser; `pageTitle` hanya menjadi fallback. Untuk AJAX,
`CrbMenu.url('vendor.user-list', 'get-id')` membentuk URL endpoint dari URL
menu. Contoh konfigurasi dan pemakaian tersedia di
[`modul-hak-akses.md`](modul-hak-akses.md).

Untuk konsep dan panduan penerapan lengkap, lihat
[`modul-hak-akses.md`](modul-hak-akses.md).

## Instalasi Baru

Hanya berlaku untuk proyek baru, misalnya:
`composer create-project codeigniter4/appstarter cirebonweb-app`.

```text
project-root/
├── app/
│   ├── Config/       # App.php, Auth.php, Autoload.php, CrbAkses.php, CrbMenu.php,
│   │                 # Filters.php, Pager.php, Routes.php, Session.php
│   ├── Controllers/
│   │   ├── BaseController.php
│   │   ├── Home.php
│   │   └── Profil.php
│   └── Views/
│       ├── layout/   # navbar_menu.php, sidebar_menu.php, template.php
│       ├── plugin/   # css_tabel.php, js_tabel_form.php
│       ├── home.php
│       └── profil.php
├── public/
│   ├── plugin/       # aset rawatan; lihat kebijakan Publikasi dan Database
│   ├── upload/
│   ├── vendor/       # aset rawatan; lihat kebijakan Publikasi dan Database
│   └── .htaccess
├── writable/
│   └── json/
│       └── crb_cache.json
└── .env              # konfigurasi khusus lingkungan APP
```

### Keterangan struktur

Controller `Profil.php` merupakan contoh override yang disalin ke APP, bukan
pengganti controller CORE secara otomatis. Aktifkan melalui namespace grup
route seperti bagian Override controller CORE oleh APP.

## Sinkronisasi APP

APP yang sudah menggunakan vendor CORE:

```text
project-root/
├── app/
│   └── Views/
│       ├── layout/
│       │   └── template.php
│       └── plugin/
│           ├── css_tabel.php
│           └── js_tabel_form.php
└── public/
    ├── plugin/
    ├── vendor/
    └── .htaccess
```

Konfigurasi, route awal APP, controller Home, view, aset instalasi, dan writable
yang tercantum sebagai sumber publish disiapkan dengan `php spark
cirebonweb:publish --all`. APP tetap mengatur nilai khusus lingkungannya sendiri
seperti URL, koneksi database, dan kunci enkripsi pada `.env`.

`app/Config/Routes.php` hasil publish mendaftarkan filter `crbAkses` untuk
route CORE. Filter route dan `aksesMenu()` membaca kebijakan akses modul yang
sama dari `app/Config/CrbAkses.php` (`[]`, `'session'`, atau daftar group).
Menu APP dan override menu CORE berada di
`app/Config/CrbMenu.php`. Route atau endpoint APP yang perlu dilindungi juga
harus memakai filter dengan key kebijakan yang sesuai. Publisher mengganti
file Routes bawaan CI4 yang masih berupa route default dan controller Home
bawaan. Routes atau Home yang sudah dikustomisasi tidak ditimpa tanpa `--force`.

Dokumen di `src/Dokumen` adalah bahan konsep CORE. Setelah konsep-konsep modul
dan dokumentasi utama selesai diperbarui, dokumen kerja yang sudah tidak
diperlukan dapat diarsipkan atau dihapus sesuai tahap penyelesaian CORE.
