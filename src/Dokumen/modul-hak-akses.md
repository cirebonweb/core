# Modul Hak Akses — cirebonweb-core

Kontrak hak akses, navigasi, dan administrasi pengguna yang tersedia pada source CORE. Penerapan APP mengikuti konfigurasi efektif dan versi paket terpasang.

Template APP baru memakai `accessVersion = 2` dan Lihat global Owner di luar `vendor.*`. APP existing dengan versi 1 atau properti absen tetap legacy; lihat [mode v2](#mode-v2).

## 1. Prinsip dan tanggung jawab

```text
CORE = menyediakan fitur/capability
APP  = menentukan policy + security
```

CORE menyediakan fitur, route, menu bawaan, integrasi group Shield, dan mekanisme umum.
APP memegang kendali atas kebijakan proyek dan keamanan route melalui
konfigurasi vendor `app/Config/CrbAkses.php` dan `app/Config/CrbMenu.php`.

APP menentukan aturan akses setiap modul dalam `app/Config/CrbAkses.php`.
Pendaftaran route dan visibilitas menu memakai key modul dan kebijakan yang
sama. **Khusus mode v1 (legacy)**:

- `[]`: publik, tidak perlu login.
- `'session'`: semua user yang sudah login, tanpa pembatasan group.
- `['admin', 'developer']`: user harus termasuk salah satu group tersebut.

Saat kebijakan `'session'` menolak pengunjung anonim, filter `crbAkses`
mengarahkan user ke halaman login Shield.

## 2. Group dan user

CodeIgniter Shield menjadi fondasi authentication dan group. Satu user dapat
memiliki satu atau beberapa group terdaftar melalui relasi Shield
`auth_groups_users`. User tetap memiliki satu identitas/ID. Hak akses modul
bersifat aditif: user dapat membuka modul jika menjadi anggota minimal satu
group yang diizinkan pada modul tersebut. APP dapat memperketat kebijakan
sesuai kebutuhan proyek, tetapi CORE tidak membatasi user menjadi satu group.

User List mendukung beberapa group melalui Select2, pembacaan group, dan validasi server sesuai kontrak masing-masing mode. APP dapat membatasi komposisi group, tetapi hook legacy tidak otomatis berlaku pada writer v2.

Daftar group dan default registrasi ditentukan APP melalui konfigurasi standar
Shield `app/Config/AuthGroups.php`. CORE tidak menyediakan atau mem-publish
template `AuthGroups.php`; kewenangan pengaturannya sepenuhnya milik APP.
Nama `superadmin`, `admin`, `user`, dan `developer` dipakai oleh aturan internal
User List; contoh konfigurasi proyek juga dapat memakai `beta`. Nama-nama ini
bukan daftar group yang otomatis dibuat publisher CORE. APP memastikan group
yang dirujuk policy, fitur, atau seeder terdaftar pada konfigurasi Shield dan
menetapkan default registrasi sesuai kebutuhan. Custom group merupakan
kebutuhan APP dan tidak menjadikan CORE bergantung pada domain bisnis.

`src/Publish/Config/Auth.php` juga memperluas konfigurasi Shield. CORE
mempertahankannya karena pemetaan `$views` mengarahkan halaman autentikasi ke
tampilan milik CORE. Tanpa pemetaan itu, Shield menggunakan tampilan
bawaannya.

### Aturan pemberian group di User List CORE

**Mode v1.** Aturan ini adalah aturan internal fitur pengelolaan user CORE, bukan kebijakan
keamanan route:

- `superadmin` dapat memilih satu atau beberapa group yang terdaftar pada konfigurasi `AuthGroups`.
- `admin` dan `developer` hanya dapat menetapkan group `user`.
- `admin` dan `developer` tidak dapat mengubah group akun yang sudah memiliki
  group istimewa.
- Aturan harus divalidasi di server, tidak cukup hanya membatasi pilihan pada
  form.

APP menentukan group atau kebijakan session yang dapat membuka User List CORE
beserta endpoint terkait melalui `CrbAkses::$modules`.

## 3. Menu APP dan menu CORE

- Menu bisnis APP didefinisikan pada properti `$menuApp` di
  `app/Config/CrbMenu.php`.
- Menu bawaan CORE (Pengguna, Pengaturan, dan Log) disimpan pada konfigurasi
  internal CORE dan digunakan otomatis sebagai fallback.
- APP dapat menambahkan menu melalui `CrbMenu::$menuApp` atau mengganti label
  dan ikon menu CORE melalui `CrbMenu::$menuCore`. Key dan URL menu CORE tidak
  dapat diganti oleh APP.
- `sidebar_menu.php` merender menu APP dan `sidebar_vendor.php` merender menu
  CORE; dispatcher dapat menggabungkan keduanya dalam satu sidebar.
- Key setiap item menu yang memiliki URL adalah key modul yang dipakai dalam
  `CrbAkses::$modules`. Parent menu hanya mengelompokkan item anak.

Metadata menu memiliki key, label, URL, ikon, dan relasi parent-child. Parent
hanya merupakan container; parent ditampilkan jika memiliki anak yang dapat
diakses.

File `src/Publish/Config/CrbMenu.php` dipublish menjadi
`app/Config/CrbMenu.php`.
Daftar menu APP berada pada `$menuApp`; override label dan ikon menu CORE
berada pada `$menuCore`. Pengaturan akses menu tidak didefinisikan di
`CrbMenu.php`.

### Konfigurasi kebijakan modul

Contoh pada bagian ini berlaku untuk mode v1; untuk default APP baru lihat [Mode v2](#mode-v2).

`src/Publish/Config/CrbAkses.php` dipublish menjadi `app/Config/CrbAkses.php`.
Gunakan key modul sebagai kunci. Nilai dapat berupa daftar group, `[]` untuk
publik, atau string `'session'` untuk semua user yang sudah login:

```php
public array $modules = [
    'home.dashboard'       => ['admin', 'developer'],
    'profil'                  => 'session',
    'dropdown'                => 'session',
    'vendor.user-list'        => ['superadmin'],
    'vendor.user-login'       => ['admin', 'developer'],
    'vendor.statistik'        => ['admin', 'developer'],
    'vendor.setting-umum'     => ['admin'],
    'vendor.setting-cache'    => ['admin'],
    'vendor.setting-optimasi' => ['admin'],
    'vendor.log-email'        => ['admin'],
    'transaksi.nota'          => ['admin', 'user'],
    'transaksi.pembayaran'    => ['admin'],
];
```

Daftar kosong (`[]`) berarti publik, termasuk pengunjung anonim. Nilai
`'session'` mengizinkan seluruh user yang sudah login. Daftar group mengizinkan
user yang menjadi anggota salah satu group; `superadmin` tidak mendapat bypass
otomatis. Setiap key menu dan route harus memiliki entri kebijakan. Key yang
belum dikonfigurasi menyebabkan kesalahan konfigurasi. Saat mengubah daftar
bawaan, pertahankan entri yang masih digunakan route atau menu lain.

Untuk memberikan akses pada Dashboard hanya kepada `admin` dan `developer`,
key menu dan route harus sama dengan key pada konfigurasi:

```php
// app/Config/CrbMenu.php
public array $menuApp = [
    [
        'key'   => 'home.dashboard',
        'label' => 'Dashboard',
        'url'   => '/',
        'icon'  => 'bi bi-speedometer2',
    ],
];

// Pada app/Config/CrbAkses.php, ubah nilai entri yang sudah ada:
public array $modules = [
    'home.dashboard' => ['admin', 'developer'],
    'profil'         => 'session',
];

// app/Config/Routes.php
$routes->get('/', 'Home::index', ['filter' => 'crbAkses:home.dashboard']);
```

Contoh tersebut mengatur satu kebijakan untuk visibilitas menu dan keamanan
route. `visibleGroups` tidak digunakan. Gunakan `'session'` agar semua user
yang sudah login dapat mengakses modul tanpa dibatasi group.

### Contoh override menu CORE

Contoh berikut ditempatkan pada `app/Config/CrbMenu.php`. Kebijakan akses
untuk item tetap diatur dengan key yang sama di `app/Config/CrbAkses.php`:

```php
public array $menuCore = [
    'vendor.user-list' => [
        'label' => 'Manajemen Pengguna',
        'icon'  => 'bi bi-people',
    ],
];
```

Properti `key` dan `url` tidak boleh ditambahkan ke override. Tanpa override
label/ikon, nilai bawaan CORE digunakan.

### Contoh penerapan menu APP

Contoh berikut menambahkan menu APP datar dan bertingkat di
`app/Config/CrbMenu.php`:

```php
<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class CrbMenu extends BaseConfig
{
    public array $menuApp = [
        [
            'key'   => 'home.dashboard',
            'label' => 'Beranda',
            'url'   => '/',
            'icon'  => 'bi bi-house',
        ],
        [
            'key'      => 'transaksi',
            'label'    => 'Transaksi',
            'icon'     => 'bi bi-receipt',
            'children' => [
                [
                    'key'   => 'transaksi.nota',
                    'label' => 'Daftar Nota',
                    'url'   => 'nota',
                    'icon'  => 'bi bi-file-text',
                ],
                [
                    'key'   => 'transaksi.pembayaran',
                    'label' => 'Pembayaran',
                    'url'   => 'pembayaran',
                    'icon'  => 'bi bi-credit-card',
                ],
            ],
        ],
    ];
}
```

Tambahkan key menu tersebut ke daftar `$modules` di `app/Config/CrbAkses.php`.
Contoh policy dan route berikut khusus v1; pertahankan seluruh entri modul lain yang digunakan APP/CORE:

```php
public array $modules = [
    'home.dashboard'       => 'session',
    'transaksi.nota'       => ['admin', 'user'],
    'transaksi.pembayaran' => ['admin'],
    // Pertahankan juga key modul bawaan CORE dari CrbAkses.php.
];
```

Sidebar APP membaca `CrbMenu::$menuApp` dan memeriksa visibilitas item berdasarkan
`key` melalui `aksesMenu()`. Contoh pemanggilan helper untuk memeriksa satu
item dari view APP:

```php
if (aksesMenu('transaksi.nota')) {
    // Tampilkan elemen navigasi untuk Daftar Nota.
}
```

Helper menggunakan kebijakan yang sama dengan filter route. Ia mengatur
visibilitas tautan saja; otorisasi request tetap dilakukan filter. Contoh
pendaftaran route APP:

```php
$routes->get('nota', 'Nota::index', ['filter' => 'crbAkses:transaksi.nota']);
```

`crbAkses` didaftarkan sebagai alias filter pada `app/Config/Filters.php`
hasil publish. Filter memeriksa `CrbAkses::$modules` menggunakan key yang
diberikan. Untuk nilai `'session'`, user anonim diarahkan ke login Shield;
setelah login, semua group lolos kebijakan tersebut.

## 4. Helper `aksesMenu()`

`aksesMenu()` menentukan apakah item menu ditampilkan dengan memeriksa aturan
modul yang sama dengan filter route.

- Pemanggilan default membaca metadata APP dari `CrbMenu::$menuApp`.
- Untuk metadata menu internal CORE, helper dipanggil dengan sumber `core`.
- Key yang tidak ditemukan tidak ditampilkan.
- Kebijakan key modul dibaca dari `CrbAkses::$modules`.
- Mode v1: `[]` publik, `'session'` sesi layak, daftar group sesuai membership.
- Mode v2: visibilitas mengikuti Lihat atau level/gate khusus item CORE (misalnya Optimasi, Log Email, Riwayat Pengguna). Lihat [Mode v2](#mode-v2).
- Key kebijakan yang tidak terdaftar merupakan kesalahan konfigurasi; jangan gunakan untuk menu aktif.

Contoh penggunaan:

```php
aksesMenu('vendor.user-list', 'core'); // mengikuti kebijakan di CrbAkses::$modules
aksesMenu('transaksi.nota');           // menu APP; key harus ada di CrbMenu::$menuApp
```

Gunakan argumen sumber `'core'` untuk memeriksa item dari konfigurasi internal
`CoreMenu`. Kedua contoh memakai aturan masing-masing pada `CrbAkses::$modules`.

`aksesMenu()` hanya mengatur tampilan. URL dilindungi oleh filter
`crbAkses`, yang memakai key dan kebijakan yang sama.

### Judul halaman dan URL endpoint dari CrbMenu

Layout mencari item menu yang URL-nya cocok dengan halaman yang sedang dibuka.
Label item digunakan sebagai judul halaman dan judul tab browser. Controller
tidak perlu mengirim `pageTitle` jika URL halaman tersedia pada `CrbMenu`.
`pageTitle` tetap dapat menjadi fallback untuk halaman yang tidak mempunyai
item menu, seperti profil.

Layout juga menyediakan `CrbMenu.url(key, endpoint)` di JavaScript untuk
mengambil URL item dan menambahkan path endpoint:

```javascript
CirebonwebForm.Fetch(CrbMenu.url("vendor.user-list", "get-id"), data, "POST", {});
```

Key harus menunjuk item dengan URL. Endpoint tetap harus didaftarkan di
`Routes.php` dan memakai filter akses yang sesuai.

## 5. Route dan keamanan

CORE menyediakan route melalui `CrbRoutes`. Filter dan menu membaca key yang sama dari `CrbAkses::$modules`. Template memakai `routesV2()` dengan policy per endpoint pada v2, dan `routes()` pada v1. Contoh v1:

```php
$routes->get('/', 'Home::index', ['filter' => 'crbAkses:home.dashboard']);
$crb->userList()->routes($routes, ['filter' => 'crbAkses:vendor.user-list']);
```

Saat APP mendaftarkan route tambahan, gunakan alias filter dengan key modul sesuai `CrbAkses::$modules`. Pada v2 gunakan level eksplisit, sesuai [Helper, route, UI dan scope](#helper-route-ui-dan-scope). Lindungi semua endpoint nonpublik, termasuk AJAX/API.

## 6. Cakupan hak akses

Hak akses CORE berfokus pada route/module-level. APP mengatur group modul
melalui `CrbAkses::$modules`. CORE tidak menyediakan sistem permission CRUD
atau permission per aksi tambahan; fasilitas group dan permission Shield
tetap tersedia bagi APP.

Akses modul/menu tidak otomatis memberikan wewenang untuk seluruh aktivitas
bisnis, misalnya menambah, mengubah, atau menghapus data. APP menentukan
wewenang umum per group, pembatasan data dan validasi backend. Jika diperlukan,
APP dapat menggunakan permission Shield berdasarkan group atau pengecualian
individual yang terkendali. Tidak perlu menduplikasi fasilitas Shield atau
membuat tabel mapping menu. Bentuk kebijakan bisnis tetap tanggung jawab APP,
bukan kontrak baru CORE.

CORE tidak memaksakan bypass otomatis `superadmin`. Template v2 memberi Owner Lihat global dengan pengecualian `vendor.*`; APP menentukan grant lokal, batas data dan permission khusus. Hak mutasi dan wewenang domain tidak otomatis mengikuti jabatan.

## 7. Data dan sinkronisasi

Tidak ada database atau relasi untuk role → menu maupun permission → menu.
Tidak diperlukan tabel, migration, seeder, proses sinkronisasi menu, atau
tombol sinkronisasi. APP mendefinisikan group per modul pada
`app/Config/CrbAkses.php`; helper menu dan filter route membaca konfigurasi ini.

## Label group dari AuthGroups


- `app/Config/AuthGroups.php` dan `app/Config/CrbAkses.php` adalah konfigurasi
  milik APP dan dikelola manual.
- **Key role adalah identitas fungsi**: dipakai di `auth_groups_users`,
  `CrbAkses::$modules`, filter route, `inGroup()`, dan logika lain. Key tidak
  di-rename.
- **Title adalah label tampilan**: User List menampilkan `title` dari
  `AuthGroups` (mis. key `superadmin` dapat diberi title `Owner`), tetapi value
  yang dikirim/disimpan tetap key role.
- Penambahan/penyesuaian role custom dilakukan manual di `AuthGroups.php` dan,
  bila perlu akses modul, dipetakan manual di `CrbAkses.php`. Karena perubahan
  role jarang, alur manual ini diterima.

## Mode v2

Template baru memakai v2 dengan route bawaan berlevel eksplisit. Owner mendapat Lihat global selain modul teknis vendor.*; grant lokal teknis tetap berlaku. Programmer menggunakan grant teknis eksplisit, bukan bypass global bisnis. APP bebas menyesuaikan konfigurasi publish. APP existing harus memperbarui policy, route, dan helper sebelum memilih v2.

### Default template APP

| Key modul | Policy bawaan |
|---|---|
| home.dashboard, dropdown | session (Lihat) |
| profil | kelola: session |
| vendor.user-list | superadmin, developer (Kelola) |
| vendor.setting-umum | superadmin (Kelola) |
| vendor.user-login, vendor.setting-optimasi | superadmin, admin, developer (Kelola) |
| vendor.statistik, vendor.setting-cache, vendor.log-email | superadmin (Kelola) |

Grant global `lihat: [superadmin]` dengan `globalExcept: [vendor.*]`. `profil.lintas` dan `vendor.log-user` tidak terdaftar secara default; daftarkan secara eksplisit jika diperlukan. Untuk modul sensitif yang baru didaftarkan (misalnya profil.lintas), tinjau globalExcept agar grant global tidak memberikan hak lintas akun tanpa keputusan APP. Audit writer dan reader profil default nonaktif, scope riwayat user null. Delegasi akun biasa dijelaskan pada bagian User List. APP memastikan seluruh group rujukan termasuk group protected terdaftar, serta permission Shield yang dibutuhkan tersedia; default tersebut bukan matriks bisnis atau izin Production.

### Tingkat umum dan permission

- Template APP baru menetapkan integer accessVersion=2; APP existing dengan accessVersion=1 atau properti absen tetap legacy. Legacy [] publik, session dan list group tetap semantik lama (level maksimal Lihat, bukan klasifikasi mutasi); sesi/grup terproteksi kini memeriksa kelayakan aktor. V2 hanya integer 2; nilai lain ditolak.
- V2: Tidak Akses=0, Lihat=1, Kelola=2 (mencakup Lihat); multi-group aditif ambil maksimum, tidak ada deny per group yang mengalahkan grant lain. Modul 'public' memberi Lihat anonim maupun login, 'session' memberi Lihat sesi layak, 'deny' absolut; list group nonkosong shorthand Kelola, map lihat/kelola eksplisit (key boleh absen), kelola lokal 'session' hanya bila eksplisit. Modul [] invalid; global [] tanpa grant.
- global berisi daftar group, bukan session; globalExcept exact key atau prefix bertitik wildcard terminal (vendor.*), menghapus grant global saja, tidak grant lokal. Tidak membuka modul tidak terdaftar, deny atau route tidak terdaftar. Tidak ada bypass otomatis superadmin/developer. Validasi policy efektif seluruhnya sebelum evaluasi, termasuk group/key/level/bentuk/pola invalid, fail closed dengan diagnosis aman. Satu resolver CrbAksesResolver; jangan cache keputusan lintas user/sesi.
- Shield AuthGroups/groups/matrix/permissions adalah registry efektif melalui Settings; User::inGroup()/can() native, jangan bangun matcher baru. APP mengelola source dan melindungi override Settings termasuk context. Title untuk label, key stabil untuk relasi/policy. Permission khusus dari group/direct tidak menaikkan level umum; level + permission + policy aktivitas/scope tetap harus terpenuhi. Kelola tidak berarti semua permission khusus.
- permission individual tanpa expiry (sampai dicabut); review saat transfer/reaktivasi, cabut yang tidak disetujui dengan audit, jangan hidupkan otomatis grant tercabut. Tidak mencabut otomatis hanya karena hilang satu group bila prasyarat aktivitas tetap sah. Eligibility domain ditentukan APP; tambahan eligibility reusable baru dievaluasi jika benar-benar diperlukan. Freshness request setelah commit dan UI reload, tidak wajib login ulang; request in-flight tidak dijamin batal. Mutasi sensitif reauthorize fresh setelah lock.

Contoh sintaks v2 (group sintetis, bukan policy bisnis produksi):

```php
public int $accessVersion = 2;
public array $global = ['lihat' => ['owner'], 'kelola' => []];
public array $globalExcept = ['vendor.*'];
public array $modules = [
    'home.dashboard' => 'session',
    'contoh.modul' => ['lihat' => ['reader'], 'kelola' => ['editor']],
    'contoh.terbuka' => 'public',
    'contoh.tertutup' => 'deny',
];
```

### Helper, route, UI dan scope

`tingkatAkses($module)` memberi level umum; `aksesModul($module, 'lihat'|'kelola')` untuk v2 wajib level eksplisit (satu argumen fail closed, legacy tetap). `crb_access_action($module, $level, $permission)` memeriksa permission native tambahan jika diminta, termasuk legacy; legacy tidak membedakan level mutasi. `aksesMenu()` dan dispatcher memeriksa Lihat atau gate khusus item CORE, CrbMenu hanya metadata. Kontrol aktivitas tanpa hak dinonaktifkan atau tidak ditampilkan sesuai fitur; User List menyembunyikan aksi yang tidak tersedia. Backend wajib menolak request langsung; POST bisa baca, GET tidak otomatis aman. `crb_access_actor()` membutuhkan authenticator Session Shield, loggedIn, active, tidak banned, isActivated; pending tidak lolos. Public read tetap tersedia.

`CrbRoutes::routesV2()` mengklasifikasi handler eksplisit; tidak menerima override filter grup. Filter v2 `crbAkses:modul,lihat|kelola[,session|api[,permission]]`: level eksplisit wajib; tanpa mode untuk baca publik sesuai policy, session/api mewajibkan aktor; permission membutuhkan mode. Invalid fail closed; sesi tidak layak redirect login HTML atau 401 API, aktor sah tanpa akses 403, no-cache untuk respons filter. Legacy routes()/daftarRute() tetap; jangan memakai auto-routing atau mengganti namespace/filter hingga guard dan kompatibilitas teruji.

Scope data, validasi transaksi, kondisi bisnis, HPP/secret tidak otomatis dibuka oleh Lihat. Statistik mengikuti modul sumber, dropdown mengikuti resource yang diizinkan, profil sendiri/lintas dibedakan (lihat [modul-profil](modul-profil.md)). Log Email dan Optimasi pada v2 mensyaratkan Kelola, bukan Lihat atas data sensitif. Identity query hanya email_password untuk email; jangan bocorkan identity/token lain, projection eksplisit dan redaksi. Audit data sensitif, ekspor, override serta kompatibilitas aktual tetap diperlukan. Riwayat Pengguna/Profil punya kontrak terpisah pada [modul-log](modul-log.md).

### User List: delegasi web terbatas

Pada v2, index/tabel Lihat; getId/updateGrup Kelola + users.edit + policy target. UserGroupDelegation membutuhkan protected group eksplisit dan byActorGroup; hanya group biasa yang diizinkan, tanpa grant modul atau Shield; APP juga mengecualikan group yang memberi akses domain di luar CORE. Target bukan diri, eligible, direct permission kosong, seluruh group target dalam opsi delegasi; state awal dan akhir valid, group baru nonkosong/unik. Jangan mengubah akun protected/privileged atau membuka CRUD group. Verifikasi fresh aktor/target dan snapshot setelah lock, native syncGroups, hasil persisten, audit atomik bila opt-in, no-op tanpa event. Snapshot bukan monotonic version; jangan pakai sebagai otorisasi.

Dialog perubahan group (Select2 label AuthGroups, ID dan group_state) tetap terpisah dari administrasi akun. Reset state dialog, abaikan respons target lama; 403/409 tutup dan reload. Legacy dan hook lama dipertahankan sesuai gate; v2 tidak memanggil hook legacy terapkanGrup. Jangan memperluas data, ekspor atau matriks bisnis APP.

### User List: administrasi akun biasa v2

`userAccountAdministration = true` mengaktifkan route tambah, edit akun dan perubahan status hanya saat `UserAudit::allowsUncoveredWriter()` (audit/epoch off). Properti absen atau false tetap menutup fitur; template baru mengaktifkannya untuk delegasi `user` kepada `superadmin` dan `developer`. Tidak ada hak global bisnis atau akses akun protected. Scope target mengikuti `userGroupDelegation`, termasuk pengecualian grant modul/Shield dan group protected; APP harus mengecualikan hak domain eksternal. Kelola `vendor.user-list` + `users.create` untuk tambah, + `users.edit` untuk baca form/edit/status. Target edit aktif atau, khusus status, nonaktif banned; bukan diri, tanpa direct permission dan seluruh group dalam opsi delegasi. Pembuatan memilih group eksplisit, bukan default tersembunyi. Edit tidak mengubah group; perubahan group memakai dialog/command terpisah. Native Shield menyimpan username/email/password; response tidak memuat hash/token. Writer mensyaratkan model native dan koneksi default MySQLi/InnoDB bersama, lock aktor/target berurutan, revalidasi policy/target dan hasil persisten. Target edit/status harus memiliki tepat satu identity email_password; pemeriksaan juga berlaku ketika menampilkan opsi edit dan membaca form akun. Akun beridentity tambahan ditolak. Cabut sesi database dan remember token dalam transaksi yang sama, tanpa klaim fence sesi in-flight atau audit akun lengkap. Fitur tidak membuka delete akun, administrasi privileged, direct permission atau assignment group bisnis di luar scope delegasi. Jika audit diaktifkan, route dan writer akun ditutup; [cakupan audit yang tersedia](modul-log.md#3-writer-yang-tercakup) tidak mencakup lifecycle akun.

### Administrasi grant internal

UserGrantAdministration::replace(actorId,targetId,input) hanya dari konteks tepercaya; actor ID bukan request, input groups/permissions/review/state. Audit opt-in, Kelola vendor.user-list + users.edit, actor dan target fresh eligible, bukan self. UserGrantTransaction memiliki transaksi MySQLi default bersama InnoDB, exact native Shield model/entity/provider, lock user berurutan ID, cek table/koneksi, rollback gagal; tidak mencampur writer lain. Policy userGrantAdministration.byActorGroup membutuhkan satu rule yang mencakup seluruh state lama/baru group dan direct permission; approve callable murni/read-only memeriksa actor, target, old/new, matrix, transfer dan plafon domain/transitif APP. Protected, group delegator, grant administratif users.*/admin.*, privileged efektif dan direct wildcard ditolak. Group bergrant yang sah dapat dikelola internal hanya dalam policy tersebut. Transfer dengan direct grant membutuhkan review=true dari aktor sah dalam command yang sama; boolean bukan otorisasi tersendiri, tidak menambah workflow approval kedua. Stale snapshot 409, denied 403, input invalid 400, no-op 200 tanpa event; sync native, verifikasi persisted sets, satu event atomik. Perubahan Settings/config paralel dan writer eksternal tidak diserialisasi oleh lock; hentikan writer saat perubahan policy. Batas model/driver/override wajib dihormati.

Layanan ini bukan endpoint web. Gunakan hanya dari konteks tepercaya dengan policy dan transaksi yang didokumentasikan.
