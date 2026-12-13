# Arsitektur — cirebonweb/core

> Tujuan paket core, batas antara **fitur kunci** (diurus core) dan **fitur fleksibel** (boleh diganti app),
> serta kebijakan publish. Peta dokumen:
>
> | Dokumen | Isi |
> |---|---|
> | `ARSITEKTUR.md` (file ini) | Aturan arsitektur dan kontrak integrasi runtime. |
> | `COMMAND.md` | Tabel publish per grup + struktur file hasil publish. |
> | `src/Dokumen/Konsep.md` | **Acuan konsep utama** dan indeks modul CORE. |
> | `src/Dokumen/modul-*.md` | Rincian konsep modul yang sudah dibahas. |
> | `README.md` | Penjelasan fitur dan instalasi paket. |

Lihat [indeks modul](src/Dokumen/Konsep.md) untuk fitur dan [panduan hak akses](src/Dokumen/modul-hak-akses.md) untuk konfigurasi default dan v2.

## 1. Bootstrap dan penggunaan paket

CORE memisahkan dua kebutuhan APP:

| # | Kebutuhan | Frekuensi | Konsekuensi desain |
|---|---|---|---|
| **1** | **Bootstrap proyek baru** — menyediakan konfigurasi, template, aset, dan contoh filter awal. | Saat instalasi | File bootstrap disalin ke APP. Pembaruan berikutnya ditinjau dan digabung manual; salinan yang sudah disesuaikan tidak ditimpa tanpa `--force`. |
| **2** | **Update core terjadwal** — fitur `setting umum`, `optimasi`, `log email`, `user login` dsb. diperbarui berkala dan harus sampai ke semua proyek **tanpa menimpa pekerjaan app**. | Rutin, seumur paket | Fitur core **tidak boleh** hidup di `app/`. Harus dibaca langsung dari paket. |

Prinsipnya **satu implementasi runtime, satu sumber**; salinan bootstrap merupakan milik APP, bukan implementasi runtime kedua.

---

## 2. Prinsip: pisahkan "kunci" dan "fleksibel"

Klasifikasi konten paket, dasar untuk semua keputusan berikutnya:

| Kategori | Definisi | Lokasi | Bisa diubah app? |
|---|---|---|---|
| **Fitur runtime** (core) | Controller, model, route, validasi dasar, helper, library, filter, dan view runtime bersama. | `src/` di luar sumber publish — dimuat dari paket | APP tidak menyalin implementasi. Perilaku diperluas melalui mekanisme override dan hook yang didokumentasikan. |
| **Fleksibel** (app) | Tergantung proyek: dashboard, halaman CRUD produk, konfigurasi `.env`, nama database, daftar menu. | `app/` — milik app | Ya. Ini memang tugas app. |
| **Sambungan** (bootstrap) | Konfigurasi, `BaseController`, contoh `Home`/`Profil`, layout, view profil, aset, dan data writable untuk APP. | `src/Publish/` → `app/`, `public/`, atau `writable/` sesuai grup | Ya. Salinan milik APP; pembaruan tidak otomatis mengganti kustomisasi. |

Pada modul Profil, controller/model/route merupakan milik CORE, sedangkan view,
layout, JS, dan aset hasil penyaluran menjadi milik APP. Lihat
[`modul-profil.md`](src/Dokumen/modul-profil.md) untuk batas dan hook yang tersedia.

### Kenapa `*_vendor` masih dipakai

`*_vendor` membedakan konten bersama CORE dari konten APP. Perlindungan file
hasil publish dilakukan publisher berdasarkan isi file, bukan berdasarkan nama:

- `src/Views/layout/navbar_vendor.php` — konten CORE yang dimuat dispatcher, bukan sumber publish.
- `public/vendor/js/…` — salinan aset bersama CORE di APP; pembaruannya perlu ditinjau agar tidak menimpa kustomisasi APP.

Dispatcher `layout/navbar.php` dan `layout/sidebar.php` menggabungkan keduanya:

```
app/Views/layout/navbar_menu.php     (milik app, opsional)   ← ditulis lebih dulu
src/Views/layout/navbar_vendor.php   (milik core, selalu ada)  ← ditulis setelahnya
```

---

## 3. Aturan namespace view —WAJIB dibaca

Dispatcher CORE menggunakan tiga aturan berikut:

1. **Memanggil view core wajib pakai prefix `Cirebonweb\`.**
   `$this->include('layout/navbar')` → error `Berkas tidak valid: "layout/navbar.php"`.
   Yang benar: `$this->include('Cirebonweb\layout\navbar')`.

2. **`locator->search()` justru TIDAK memakai prefix.**
   Path-nya relatif terhadap tiap namespace, dan namespace `Cirebonweb` dipetakan ke `src/`, jadi path-nya berawalan `Views/`.
   Benar: `$locator->search('Views/layout/navbar_vendor.php')`.
   Salah: `search('layout/navbar_vendor.php')` dan `search('Cirebonweb/Views/…')`.

3. **Di dalam dispatcher, hasil `include()` harus di-`echo`.**
   `$this->include(...)` mengembalikan string; tanpa `echo` output-nya hilang diam-diam.

Dispatcher final:

```php
$locator = service('locator');

$views = [
    'layout/navbar_menu'              => 'Views/layout/navbar_menu.php',
    'Cirebonweb\layout\navbar_vendor' => 'Views/layout/navbar_vendor.php',
];

foreach ($views as $view => $file) {
    if ($locator->search($file) !== []) {
        echo $this->include($view);
    }
}
```

> Konsekuensi penting: **file core di `src/Views/` tidak pernah masuk `app/Views/`.**
> View bootstrap di `src/Publish/Views/` dapat disesuaikan setelah disalin ke APP.
> Untuk mengganti view profil, APP dapat memakai hook `profilView()` pada subclass
> controller dan mengarahkan namespace grup route ke APP. Jangan menganggap file
> APP dengan nama sama otomatis menggantikan pemanggilan view ber-namespace CORE.

---

## 4. Kebijakan publish

Perintah: `php spark cirebonweb:publish [--all|--config|--controllers|--views|--public|--writable] [--force] [--dry-run]`

| Flag | Sumber → tujuan | Kapan dipakai |
|---|---|---|
| `--config` | `src/Publish/Config` → `app/Config` | Sekali, saat setup awal. |
| `--controllers` | `src/Publish/Controllers` → `app/Controllers` | Sekali, termasuk `BaseController` untuk controller CORE serta contoh `Home` dan `Profil`. |
| `--views` | `src/Publish/Views` → `app/Views` | Sekali, untuk view bootstrap dan titik penyesuaian navigasi APP. |
| `--public` | `src/Publish/Public` → `public/` | Seluruh aset statis, termasuk `plugin/`, `vendor/`, dan `upload/`; lihat §4c. |
| `--writable` | `src/Publish/Writable` → `writable/` | Sekali. Runtime `json/crb_cache.json`. |
| `--force` | modifier | Menimpa file yang isinya sudah diedit app. Tanpa ini, file yang berubah **dilewati**. |

Migrasi CORE berada di `src/Database/Migrations` dan dijalankan langsung dari
paket berdasarkan namespace; ikuti [urutan migrasi](COMMAND.md#database-core). Migrasi tidak dipublish ke APP.

> **Khusus `.htaccess`:** `src/Publish/Public/.htaccess` ikut ter-publish lewat `--public`, tapi
> skeleton CodeIgniter sudah membuat `public/.htaccess` sehingga file dari core **dilewati** kalau
> isinya berbeda. Pakai `--force` sekali saat setup. Isinya aturan rewrite CI4 + blok `mod_deflate`
> & `mod_expires` untuk kompresi respons dan cache aset statis.

### Aturan keras

- `app/Config/Routes.php` disediakan sebagai contoh bootstrap APP melalui publish.
  File tersebut menunjukkan pendaftaran route dan contoh filter APP. APP
  bertanggung jawab memasang filter sesuai mode; route tanpa filter tidak memperoleh perlindungan hanya dari menu.
  Routes bawaan skeleton CI4 diganti secara otomatis; route APP yang telah
  dikustomisasi tidak ditimpa tanpa `--force`.
- Publisher menyalin seluruh isi folder sumber secara rekursif. Untuk `--public`, ini mencakup `plugin/`, `vendor/`, `upload/`, dan `.htaccess`. Copy/merge manual adalah pilihan untuk pembaruan selektif atau file custom APP.
- Tanpa `--force`, file tujuan yang berbeda dilewati; `--force` menimpa salinan APP yang telah disesuaikan.
- Publish **tidak** pernah menyalin `src/Views/` (isi `Cirebonweb\`) ke `app/Views/`. Itu batas anti-timpa yang utama.

### Perilaku anti-timpa

Tanpa `--force`, file yang isinya sudah berbeda **tidak** ditimpa; laporan menandai `!` dan menghitungnya "dilewati".
Perbandingan memakai `filesize` + `hash_file('xxh128')`, bukan `filemtime`, sehingga pemeriksaan didasarkan pada isi file, bukan waktu modifikasinya.
Pengecualian saat bootstrap: `Routes.php` dan `Home.php` bawaan skeleton CI4
dikenali lalu diganti dengan contoh CORE. Jika kedua file tersebut sudah
dikustomisasi, aturan anti-timpa biasa tetap berlaku.

---

### Helper dan seeder

#### Helper core wajib ber-namespace penuh

Konfigurasi autoload hasil publish memanggil helper CORE dengan namespace eksplisit. Pertahankan pola tersebut:

```php
// app/Config/Autoload.php
public $helpers = [
    'auth',
    'setting',
    'Cirebonweb\crb_asset',   // bukan 'crb_asset'
    'Cirebonweb\crb_format',
    'Cirebonweb\crb_akses',
    'Cirebonweb\crb_menu',
];
```

Gejalanya kalau lupa: `Call to undefined function versi()` → HTTP 500 di **semua** halaman.

#### Database dan seeder

Migrasi dan seeder runtime tetap di paket. Ikuti [Database CORE](COMMAND.md#database-core) untuk urutan dan batas penggunaannya.

---

## Aset publik

Perintah `--public` dan `--all` menyalin seluruh isi `src/Publish/Public/`,
termasuk `plugin/`, `vendor/`, `upload/`, dan `.htaccess`, sesuai konsep yang
ditetapkan pemilik. Sumber aset dirawat CORE, sedangkan salinannya berada di APP.

Copy/merge manual dapat dipilih untuk pembaruan selektif atau mempertahankan
kode custom APP. Jika salinan tujuan boleh diganti, gunakan `--force` pada grup
yang diperlukan; flag tersebut menimpa file, bukan menggabungkan kode. Gunakan
`--dry-run` untuk memeriksa dampak. Tanpa `--force`, file tujuan yang berbeda dilewati.

### Struktur `public/vendor/`

```
public/vendor/
├── css/
│   ├── adminlte.min.css
│   ├── custom_adminlte.min.css   # Custom milik core
│   ├── custom_sidebar.min.css
│   └── custom_tabel.min.css
├── js/
│   ├── adminlte.min.js           # AdminLte, dari pihak ketiga
│   ├── core.min.js               # Helper JS milik core (Lokasi, Beranda, Sidebar)
│   ├── helper_form.min.js        # Helper JS milik core
│   ├── helper_format.min.js
│   ├── helper_statistik.min.js
│   ├── helper_upload_single.min.js
│   ├── helper_upload_multi.min.js
│   └── page_profil.min.js
└── ... (aset vendor dan helper CORE lainnya)
```

> Semua referensi di template menggunakan `vendor/css/…` dan `vendor/js/…`.

### Struktur `public/plugin/` (hasil akhir)

```
public/plugin/
├── bootstrap/
│   ├── bootstrap.bundle.min.js      # dipakai template & shield/layout
│   ├── bootstrap.min.css            # dipakai template & shield/layout
│   └── icheck-bootstrap.min.css     # dipakai shield/layout (gaya checkbox icheck)
├── datatables/
│   ├── datatables.min.css           # dipakai Views/plugin/css_tabel.php
│   └── datatables.min.js            # tabel server-side: daftar user, riwayat login, log email, cache, optimasi
├── jquery/
│   ├── jquery.min.js                # jQuery 3.7.1 — template & shield/layout
│   ├── jquery.validate.min.js       # validasi form (shield login & magic-link)
│   ├── jquery.validate_id.min.js    # pesan validasi bahasa Indonesia
│   ├── additional-methods.min.js    # aturan validasi tambahan
│   ├── jquery-ui.min.css            # ⚠️ belum dipakai
│   ├── jquery-ui.min.js             # ⚠️ belum dipakai
│   └── images/                      # ⚠️ ikon tema jQuery UI (ikut jQuery UI)
├── pica/pica.min.js                 # resize gambar sebelum upload (profil, setting/umum)
├── select2/
│   ├── select2.min.css
│   ├── select2.min.js
│   └── i18n/{id,en}.js              # ⚠️ belum dipakai — disediakan untuk kebutuhan app
└── sweetalert/
    ├── sweetalert2.min.css
    └── sweetalert2.min.js
```

> Seluruh sumber aset di atas ikut publish. Untuk pembaruan selektif, APP dapat
> menyalin atau menggabungkan file tertentu secara manual.


---

## Riwayat login

Riwayat login menggunakan tabel Shield `auth_logins`. Helper `crb_device` menurunkan informasi perangkat dari `user_agent` saat dibaca.

## 4f. Aset JavaScript

File JavaScript CORE yang bernama `.min.js` dapat berupa kode yang terbaca. Gunakan `node --check <file>` setelah mengubah JavaScript dan periksa integrasi pemanggil yang terdampak.

## 4g. Nama service core tidak boleh bentrok dengan CI4

Service CORE berada pada `Cirebonweb\Config\Services`. Jangan menambahkan
method bernama `cache()` yang berbenturan dengan service cache bawaan CI4;
gunakan nama khusus untuk service CORE agar tidak merusak pemanggil cache framework.

Aturannya: nama method core memakai prefix yang pasti tidak dipakai framework — contoh `cirebonweb()`,
`dropdown()`, `cacheTtl()`.

## 4h. Config dipakai sebagai sumber default, file JSON sebagai runtime

Durasi cache punya dua sumber:

```
CrbCache::$cache['items']     ->  default (bisa di-override tiap project)
writable/json/crb_cache.json  ->  nilai runtime (menang, diisi dari halaman setting)
```

`Libraries\CacheLibrari` menggabungkan keduanya dan hanya menerima key yang sudah dikenal,
sehingga form yang disalin/diubah bebas tidak bisa menyuntik key baru ke file.

## Sesi perangkat

Bootstrap menggunakan CI4 DatabaseHandler. Metadata perangkat disimpan di `auth_sesi` dengan waktu pembuatan `created_at`; `timestamp` adalah kolom bawaan handler. Lihat [kontrak sesi](src/Dokumen/modul-profil.md#sesi-perangkat).

## 5. Prefiks URL: `/vendor/`

Halaman administrasi CORE memakai `/vendor/…`. Profil (`/profil`), dropdown
(`/dropdown/…`), dan route autentikasi merupakan pengecualian; halaman APP
menggunakan URL yang ditetapkan APP.
Path-nya **datar** (tidak bersarang) supaya ringkas dan mudah dibaca:

| Core | App |
|---|---|
| `/vendor/setting-umum` | `/produk`, `/transaksi`, `/laporan` |
| `/vendor/setting-cache` | — |
| `/vendor/setting-optimasi` | — |
| `/vendor/log-email` | — |
| `/vendor/user-list` | — |
| `/vendor/user-login` | — |
| `/vendor/statistik/*` (AJAX) | — |

Endpoint AJAX memakai bentuk `<halaman>/<aksi>`:
`vendor/setting-umum/simpan-situs`, `vendor/user-list/tabel`, `vendor/log-email/hapus`.

Tujuannya: dari URL saja sudah jelas mana core mana project.

### Jangan menulis path core secara hardcode

Di view PHP pakai `url_to()` / `site_url()`. Untuk item menu dan endpoint AJAX
yang memiliki key menu, gunakan peta URL layout `CrbMenu.url(key, endpoint)`:

```js
CirebonwebForm.Fetch(CrbMenu.url('vendor.user-list', 'get-id'), data, 'POST', {});
```

Key harus menunjuk item dengan URL; endpoint tetap didaftarkan dan dilindungi
filter route. Label menu yang cocok dengan URL menjadi judul halaman/tab,
sedangkan `pageTitle` menjadi fallback. Untuk endpoint CORE yang belum memakai
peta menu, gunakan `Lokasi.vendor()` daripada hardcode path:

```php
// template.php menyuntik basis URL ke JS
const urlVendor = '<?= rtrim(site_url('vendor'), '/') ?>/';
```

```js
// core.min.js
vendor: function () { return typeof urlVendor === 'string' ? urlVendor : '/vendor/'; }

// Endpoint CORE tanpa peta menu — gunakan basis URL, bukan path relatif
CirebonwebStat({ endpoint: Lokasi.vendor() + 'statistik/user-list' })
CirebonwebForm.Fetch(Lokasi.vendor() + 'log-email/hapus', { ids: ids }, 'POST', {})
```

> Path relatif seperti `"log-email/hapus"` dapat mengarah ke URL yang salah. Gunakan URL yang dibentuk dari konfigurasi APP.

---

## 6. Config: pola extendable

Konfigurasi runtime CORE `CrbCache` dan `CrbCrud` berada di namespace `Cirebonweb\Config`.
APP dapat memperluasnya melalui konfigurasi proyek, bukan mengedit file vendor:

```php
namespace Config;

use Cirebonweb\Config\CrbCache as BaseCrbCache;

class CrbCache extends BaseCrbCache
{
    // override seperlunya
}
```

`CrbCache` menyediakan `cache` dan `cacheTtl()`; `CrbCrud` menyediakan `crud`
(`length`, `lengthMenu`, `searchDelay`, `defaultOrder`). Lihat [kontrak utilitas](src/Dokumen/modul-utilitas.md)
untuk prioritas override dan migrasi dari `Config\Crb`. Kebijakan akses tetap
dikelola melalui `CrbAkses::$modules`.

### Hak akses dan menu

APP menentukan group/permission Shield, policy modul pada CrbAkses dan metadata navigasi pada CrbMenu. Template baru menggunakan v2; mode v1 tersedia untuk APP existing. Lihat [kontrak hak akses](src/Dokumen/modul-hak-akses.md), bukan mapping role→menu atau duplikasi permission Shield. Menu bukan pengganti filter.

### Override controller CORE

Class APP dengan nama sama tidak otomatis mengganti controller CORE. Contoh v2:

```php
$crb->profil()->routesV2($routes, ['namespace' => 'App\\Controllers']);
```

Subclass memperluas controller dan hook yang didokumentasikan. Jangan menimpa filter grup v2 atau menghubungkan writer di luar cakupan audit. Lihat [modul profil](src/Dokumen/modul-profil.md).

---

## 7. Yang sengaja **tidak** dipublish (dan alasannya)

| File | Alasan |
|---|---|
| `src/Controllers/**` | Sudah dibaca via namespace `Cirebonweb\`. Menyalinnya berarti duplikasi dan versi basi. |
| `src/Views/**` | Sama — termasuk `layout/navbar.php`, `sidebar.php`, `*_vendor.php`. |
| `src/Models/**`, `src/Libraries/**`, `src/Helpers/**` | Semua dipanggil lewat autoload PSR-4 `Cirebonweb\` atau autoload helper. |
| `src/Database/Seeds/*` | Seeder tidak dipublish dan dijalankan secara eksplisit oleh APP. |

> `src/Publish/Controllers/Home.php` adalah contoh bootstrap yang ikut
> dipublish. File di `src/Controllers/` dan `src/Views/` tetap dimuat langsung
> dari paket melalui namespace `Cirebonweb\`.
