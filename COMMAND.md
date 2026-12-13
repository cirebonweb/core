# 📦 Ringkasan Perintah Publish

Dokumen ini merangkum perintah `php spark cirebonweb:publish` yang tersedia untuk mem-publish sumber daya utama Cirebonweb CI4+ Admin Dashboard.

Setiap perintah mem-publish sumber daya bootstrap yang dipilih—seperti file konfigurasi,
aset frontend, template view, dan data writable—ke struktur proyek Anda.
Migrasi database CORE tetap berada di paket dan dijalankan langsung oleh CodeIgniter;
migrasi tidak disalin ke APP. Sumber daya hasil publish dirancang agar
dapat disesuaikan dan mudah di-override.

Lihat bagian-bagian di bawah untuk rincian setiap opsi publish, termasuk struktur file hasil publish dan kegunaannya.

## Opsi publish

Perhatikan bahwa menjalankan perintah berikut:
```bash
php spark cirebonweb:publish --all
```

akan menjalankan semua grup publish di bawah ini.
```bash
php spark cirebonweb:publish --config
php spark cirebonweb:publish --controllers
php spark cirebonweb:publish --views
php spark cirebonweb:publish --public
php spark cirebonweb:publish --writable
```

> Perilaku publish **tanpa `--force`**: file yang isinya sudah berbeda **tidak**
> ditimpa (ditandai `!`, dihitung "dilewati"). Detail anti-timpa:
> `ARSITEKTUR.md` §4.

> Flag `--force` dan `--dry-run` adalah modifier (bisa digabung dengan grup
> mana pun): `--force` menimpa file yang sudah diedit app, `--dry-run` hanya
> menampilkan rencana tanpa menulis file.

> **Awas perintah mirip bawaan CI4:** nama perintah core adalah
> `cirebonweb:publish` (tanpa `s`), bukan `publish` bawaan framework.
> Salah ketik `php spark publish --all` akan menjalankan publisher bawaan CI4,
> bukan perintah core ini.

> **Awas flag mirip:** grup core bernama `--views` (jamak), bukan `--view`.
> Database CORE tidak dipublish; migrasi ditemukan langsung dari paket.

> `--all` menjalankan semua grup dan menyalin seluruh isi masing-masing sumber,
> termasuk aset `plugin/`, `vendor/`, dan `upload/` dari `src/Publish/Public`.

> Copy/merge manual merupakan pilihan untuk pembaruan selektif atau menjaga kode
> custom APP, bukan pengecualian aset dari publisher. `--force` menimpa file
> tujuan yang berbeda dan tidak menggabungkan kode.

### Instalasi APP baru

Untuk instalasi APP yang baru dibuat dan belum memiliki kustomisasi, jalankan
publisher sekali dengan kedua opsi berikut:

```bash
php spark cirebonweb:publish --all --force
```

`--all` memilih semua grup publish, sedangkan `--force` memastikan file
bootstrap bawaan CI4—terutama `app/Config/Routes.php`,
`app/Controllers/Home.php`, dan `app/Controllers/BaseController.php`—diganti
dengan versi CORE. Tanpa `--force`, publisher dapat melewati file yang
dianggap sudah berbeda dari sumber; perintah tetap selesai, tetapi file penting
mungkin tidak terpasang dan APP dapat mengalami error saat dijalankan.

Gunakan `--force` hanya pada instalasi baru atau ketika memang ingin
menimpa perubahan APP. Untuk APP yang sudah berjalan dan memiliki kustomisasi,
jangan jalankan `--all --force` tanpa meninjau dampaknya; publish grup yang
diperlukan tanpa `--force`, lalu gabungkan perubahan yang dilewati secara
manual. Tidak perlu menjalankan `--all`, `--force`, dan `--all --force`
sebagai tiga perintah terpisah.

## Memperbarui APP yang menggunakan CORE

Periksa bagian **File Publish yang diperbarui** pada deskripsi rilis CORE. Pada penerbitan rilis, daftar tersebut berasal dari diff tag sebelumnya ke tag final dan mencantumkan path sumber, tujuan APP, serta tindakan merge/publish; nyatakan jika tidak ada perubahan Publish. Tidak perlu menyalin riwayat pekerjaan ke dokumen fitur. File di `src/Publish/Config`, `Controllers` dan `Views` dipetakan ke `app/`, sedangkan `Public` dan `Writable` dipetakan ke direktori APP terkait. Pembaruan Composer tidak menimpa salinan tersebut secara otomatis.

Setiap pembaruan paket APP diikuti sinkronisasi Publish dalam pekerjaan yang sama: tinjau `php spark cirebonweb:publish --all --dry-run`, salin aset CORE yang tidak dikustomisasi dan gabungkan perubahan yang diperlukan pada override APP. Periksa kesesuaian file tujuan terhadap sumber versi terpasang, termasuk aset JS/CSS dan konfigurasi, serta validasi minimum fungsi terdampak. Dry-run saja tidak menyinkronkan file. Pertahankan konfigurasi dan override APP yang sah. Gunakan `--force` hanya pada sumber daya yang memang boleh ditimpa.

`CrbCache` dan `CrbCrud` adalah konfigurasi vendor, bukan file Publish. APP tidak perlu menyalinnya. Untuk override opsional dan kompatibilitas `Config\Crb` lama, lihat [kontrak utilitas](src/Dokumen/modul-utilitas.md).

Ikuti [kontrak autentikasi](src/Dokumen/modul-autentikasi.md) ketika menggabungkan Routes dan pengaturan Registrasi/Login Tanpa Sandi.

## 🚀 Publish Konfigurasi
```bash
php spark cirebonweb:publish --config
```

### 📁 File Konfigurasi yang Dipublish

> Perintah ini mem-publish konfigurasi bootstrap dari `src/Publish/Config`,
> termasuk konfigurasi vendor `CrbAkses.php` dan `CrbMenu.php`, serta contoh
> `Routes.php` untuk APP. Filter route memakai policy APP pada konfigurasi
> `CrbAkses.php`.

```ruby
app/
└── Config/
    ├── App.php
    ├── Auth.php
    ├── Autoload.php
    ├── CrbAkses.php
    ├── CrbMenu.php
    ├── Filters.php
    ├── Pager.php
    ├── Routes.php
    └── Session.php
```

### Konfigurasi setelah publish

`php spark cirebonweb:publish --all` menyalin konfigurasi awal CORE, termasuk
route contoh ke `app/Config/Routes.php`. Tinjau filter pada route tersebut dan
sesuaikan dengan policy APP. Publisher mengganti `Routes.php` bawaan CI4 yang
masih berupa route default dan `Home.php` bawaan yang masih menampilkan halaman
sambutan. File yang telah dikustomisasi tidak ditimpa tanpa `--force`.

Nilai `.env` seperti URL, koneksi database, dan kunci enkripsi tetap khusus
lingkungan APP dan tidak dipublish. Pastikan konfigurasi database valid sebelum
menjalankan migrasi. Alias `session` dan `group` disediakan pada konfigurasi
filter hasil publish. Template mengaktifkan filter CSRF secara global.
Sebelum request HTTP pertama, set `Config\Security::$csrfProtection = 'session'`
pada `app/Config/Security.php` (atau override `.env` `security.csrfProtection = session`).
Ini prasyarat native Shield Session Authenticator; `Security.php` tidak dipublish
CORE. Periksa nilai efektif, pertahankan filter CSRF dan uji token form/AJAX
termasuk regenerasi; jangan menonaktifkan filter untuk menghindari error.
Pada APP existing, gabungkan pengaturan tanpa menimpa kustomisasi.

CORE tidak menyediakan template `AuthGroups.php`. APP mengelola daftar group
dan default registrasi melalui `app/Config/AuthGroups.php` standar Shield.
Pastikan group yang dirujuk policy, fitur, atau seeder terdaftar sebelum digunakan;
publisher CORE tidak membuat daftar group tersebut.

Template baru menggunakan v2; APP existing tidak berubah otomatis. Selaraskan policy, route, menu, delegasi, dan permission Shield menurut [konfigurasi dan sinkronisasi hak akses](src/Dokumen/publish-hak-akses.md).

## 🚀 Publish Controller
```bash
 php spark cirebonweb:publish --controllers
```

> Grup `controllers` menyalin seluruh isi `src/Publish/Controllers`, termasuk
> `BaseController.php` yang menjadi kontrak controller CORE, serta contoh
> `Home.php` dan `Profil.php`.
>
> | File | Status |
> |---|---|
> | `BaseController.php` | ✅ dipublish sebagai base controller APP untuk CORE |
> | `Home.php` | ✅ dipublish sebagai contoh halaman awal APP |
> | `Profil.php` | ✅ dipublish sebagai contoh override profil CORE |

### 📁 File Controller yang Dipublish
```ruby
app/
└── Controllers/
    ├── BaseController.php
    ├── Profil.php
    └── Home.php
```

`BaseController.php` merupakan fondasi bagi controller CORE yang menggunakan
`CrudTrait`. Pertahankan kontrak properti dan method yang didokumentasikan di
dalam file tersebut. `Home.php` dan `Profil.php` adalah contoh yang dapat
disesuaikan APP.

Class `App\Controllers\Profil` tidak otomatis dipakai setelah publish karena
route bawaan menunjuk namespace CORE. Untuk mengaktifkannya, **ganti**
pendaftaran grup profil, jangan mendaftarkan grup duplikat:

```php
$crb->profil()->routesV2($routes, [
    'namespace' => 'App\\Controllers',
]);
```

Isi hook `profilData()`, `profilView()`, atau `infoValidationRules()` sesuai
kebutuhan APP dan pertahankan pemeriksaan akses CORE. Panduan lengkap:
[`modul-profil.md`](src/Dokumen/modul-profil.md).

## Database CORE

Migrasi CORE berada di `src/Database/Migrations` dan ditemukan melalui namespace
Composer. Gunakan database kosong atau skema development yang terverifikasi aman untuk dibangun ulang, termasuk ledger migrasinya. Untuk data penting, gunakan prosedur migrasi yang menjaga data dan memiliki mekanisme pemulihan.

Setelah mengatur koneksi APP, jalankan sesuai urutan:

```bash
php spark migrate -n 'CodeIgniter\Settings'
php spark migrate -n 'CodeIgniter\Shield'
php spark migrate -n Cirebonweb
php spark migrate:status
```

Cocokkan tabel, kolom, dan status migrasi setiap namespace sebelum seeding; jangan mengandalkan exit code saja.

Seeder CORE berada di `src/Database/Seeds/`, tidak ikut dipublish, dan tidak
berjalan otomatis bersama migrasi. Jalankan seeder yang diperlukan secara
eksplisit menggunakan nama kelas penuh, misalnya:

```bash
php spark db:seed 'Cirebonweb\Database\Seeds\SettingsSeeder'
```

`SettingsSeeder` menulis nilai contoh Settings; jangan menjalankannya ulang pada APP berisi konfigurasi yang harus dipertahankan. `UserSeeder` membuat empat akun contoh dan profil, hanya CLI development/testing; atur `seed.userPassword` lokal minimal 8 karakter dan pastikan group terdaftar. Akun existing yang group/profilnya sesuai dilewati; konflik ditolak. Lihat [panduan instalasi](README.md). Jangan gunakan seeder akun contoh untuk provisioning Production.

## 🚀 Publish Aset Publik
```bash
php spark cirebonweb:publish --public
```

### 📁 File Aset yang Dipublish

> Grup `public` menyalin seluruh isi `src/Publish/Public`, termasuk `.htaccess`,
> `plugin/`, `upload/`, dan `vendor/`. Copy/merge manual dapat dipilih untuk
> mengambil pembaruan tertentu atau mempertahankan kustomisasi APP.

```ruby
public/
├── .htaccess
├── plugin/      # Bootstrap, DataTables, jQuery, Pica, Select2, SweetAlert
├── upload/      # logo dan gambar profil default
└── vendor/
    ├── css/     # AdminLTE dan stylesheet CORE
    └── js/      # AdminLTE dan helper CORE
```

Pada implementasi saat ini, aset-aset tersebut ikut disalin otomatis. Jika file tujuan
sudah ada dan isinya berbeda, publisher melewatinya kecuali `--force` digunakan.
Gunakan `--force` hanya jika memang ingin mengganti salinan APP yang sudah
disesuaikan.

Periksa rencana tanpa menulis file sebelum menyalurkan pembaruan aset:

```bash
php spark cirebonweb:publish --public --dry-run
```

## 🚀 Publish View
```bash
php spark cirebonweb:publish --views
```

> Grup `views` menyalin seluruh isi `src/Publish/Views`; tidak ada daftar file
> yang dikecualikan.

### 📁 File View yang Dipublish
```ruby
app/
└── Views/
    ├── home.php
    ├── profil.php
    ├── layout/
    │   ├── navbar_menu.php
    │   ├── sidebar_menu.php
    │   └── template.php
    └── plugin/
        ├── css_tabel.php
        └── js_tabel_form.php
```

`navbar_menu.php` dan `sidebar_menu.php` adalah titik penyesuaian navigasi APP.

## 🚀 Publish Writable
```bash
php spark cirebonweb:publish --writable
```

### 📁 File Writable yang Dipublish
```ruby
writable/
└── json/
    └── crb_cache.json   # durasi cache runtime (cache_device, statistik_*)
```
